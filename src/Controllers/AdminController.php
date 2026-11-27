<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AuditLogger;
use App\Services\NotificationService;

class AdminController
{
    public function dashboard(): void
    {
        $pdo = Database::getConnection();
        $stats = [
            'patients'        => (int) $pdo->query("SELECT COUNT(*) FROM patients")->fetchColumn(),
            'doctors'         => (int) $pdo->query("SELECT COUNT(*) FROM doctors WHERE verification_status = 'verified'")->fetchColumn(),
            'pending_doctors' => (int) $pdo->query("SELECT COUNT(*) FROM doctors WHERE verification_status = 'pending'")->fetchColumn(),
            'assessments'     => (int) $pdo->query("SELECT COUNT(*) FROM assessments")->fetchColumn(),
            'appointments'    => (int) $pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn(),
        ];

        $categoryChart = $pdo->query(
            "SELECT ct.name, COUNT(a.id) AS total
             FROM cancer_types ct
             LEFT JOIN assessments a ON a.cancer_type_id = ct.id
             GROUP BY ct.id, ct.name"
        )->fetchAll();

        View::render('admin/dashboard', [
            'pageTitle'     => 'Admin Dashboard — CancerCare AI',
            'headerTitle'   => 'System Administration & Analytics',
            'breadcrumb'    => ['Admin Portal', 'Dashboard'],
            'stats'         => $stats,
            'categoryChart' => $categoryChart,
        ], 'portal');
    }

    public function patients(): void
    {
        $pdo = Database::getConnection();
        $patients = $pdo->query(
            "SELECT p.*, u.email, u.first_name, u.last_name, u.phone, u.status, u.id AS uid
             FROM patients p JOIN users u ON p.user_id = u.id ORDER BY u.created_at DESC"
        )->fetchAll();

        $doctors = $pdo->query(
            "SELECT d.id, d.specialization, u.first_name, u.last_name
             FROM doctors d JOIN users u ON d.user_id = u.id
             WHERE d.verification_status = 'verified' AND u.status = 'active'"
        )->fetchAll();

        View::render('admin/patients', [
            'pageTitle'   => 'Manage Patients — CancerCare AI',
            'headerTitle' => 'Patient Accounts & Assignments',
            'breadcrumb'  => ['Admin Portal', 'Manage Patients'],
            'patients'    => $patients,
            'doctors'     => $doctors,
        ], 'portal');
    }

    public function assignPatient(): void
    {
        $admin = Session::user();
        $pid = (int) Request::input('patient_id', 0);
        $did = (int) Request::input('doctor_id', 0);

        if ($pid && $did) {
            $pdo = Database::getConnection();
            $pdo->prepare("INSERT IGNORE INTO doctor_patient (doctor_id, patient_id, assigned_by, status) VALUES (:did, :pid, :aid, 'active')")
                ->execute(['did' => $did, 'pid' => $pid, 'aid' => $admin['id']]);
            AuditLogger::log('admin_assigned_patient', 'doctor_patient', $pid, ['doctor_id' => $did]);
            Session::flash('success', 'Patient assigned to doctor successfully.');
        }
        Response::redirect('/admin/patients');
    }

    public function toggleUserStatus(string $uid): void
    {
        $pdo = Database::getConnection();
        $newStatus = Request::input('status') === 'suspended' ? 'suspended' : 'active';
        $pdo->prepare("UPDATE users SET status = :st WHERE id = :id AND role != 'admin'")
            ->execute(['st' => $newStatus, 'id' => (int) $uid]);
        AuditLogger::log('admin_changed_user_status', 'user', (int) $uid, ['status' => $newStatus]);
        Session::flash('success', "Account status updated to $newStatus.");
        Response::redirect($_SERVER['HTTP_REFERER'] ?? '/admin/dashboard');
    }

    public function doctors(): void
    {
        $pdo = Database::getConnection();
        $filter = Request::input('filter', '');
        $sql = "SELECT d.*, u.email, u.first_name, u.last_name, u.phone, u.status AS user_status, u.id AS uid
                FROM doctors d JOIN users u ON d.user_id = u.id";
        if ($filter === 'pending') {
            $sql .= " WHERE d.verification_status = 'pending'";
        }
        $sql .= " ORDER BY d.created_at DESC";
        $doctors = $pdo->query($sql)->fetchAll();

        View::render('admin/doctors', [
            'pageTitle'   => 'Manage Doctors — CancerCare AI',
            'headerTitle' => 'Doctor Verification & Management',
            'breadcrumb'  => ['Admin Portal', 'Manage Doctors'],
            'doctors'     => $doctors,
            'filter'      => $filter,
        ], 'portal');
    }

    public function verifyDoctor(string $id): void
    {
        $admin = Session::user();
        $action = Request::input('action', 'approve');
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("SELECT id, user_id FROM doctors WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => (int) $id]);
        $doc = $stmt->fetch();
        if (!$doc) {
            Response::error(404, 'Doctor not found.');
        }

        if ($action === 'approve') {
            $pdo->prepare("UPDATE doctors SET verification_status = 'verified', verified_by = :aid, verified_at = NOW() WHERE id = :id")
                ->execute(['aid' => $admin['id'], 'id' => (int) $id]);
            $pdo->prepare("UPDATE users SET status = 'active' WHERE id = :uid")->execute(['uid' => $doc['user_id']]);
            NotificationService::send((int) $doc['user_id'], 'Account Verified', 'Your medical credentials have been verified. You may now sign in.', 'system', '/doctor/dashboard');
            AuditLogger::log('doctor_approved', 'doctor', (int) $id);
            Session::flash('success', 'Doctor approved and activated.');
        } else {
            $pdo->prepare("UPDATE doctors SET verification_status = 'rejected' WHERE id = :id")->execute(['id' => (int) $id]);
            $pdo->prepare("UPDATE users SET status = 'rejected' WHERE id = :uid")->execute(['uid' => $doc['user_id']]);
            AuditLogger::log('doctor_rejected', 'doctor', (int) $id);
            Session::flash('warning', 'Doctor application rejected.');
        }
        Response::redirect('/admin/doctors');
    }

    public function appointments(): void
    {
        $pdo = Database::getConnection();
        $appointments = $pdo->query(
            "SELECT a.*, pu.first_name AS p_first, pu.last_name AS p_last, du.first_name AS d_first, du.last_name AS d_last
             FROM appointments a
             JOIN patients p ON a.patient_id = p.id JOIN users pu ON p.user_id = pu.id
             JOIN doctors d ON a.doctor_id = d.id JOIN users du ON d.user_id = du.id
             ORDER BY a.appointment_date DESC"
        )->fetchAll();

        View::render('admin/appointments', [
            'pageTitle'    => 'All Appointments — CancerCare AI',
            'headerTitle'  => 'System Appointments',
            'breadcrumb'   => ['Admin Portal', 'Appointments'],
            'appointments' => $appointments,
        ], 'portal');
    }

    public function categories(): void
    {
        $pdo = Database::getConnection();
        $categories = $pdo->query("SELECT * FROM cancer_types ORDER BY id ASC")->fetchAll();
        View::render('admin/categories', [
            'pageTitle'   => 'Cancer Categories — CancerCare AI',
            'headerTitle' => 'Supported Cancer Categories',
            'breadcrumb'  => ['Admin Portal', 'Cancer Categories'],
            'categories'  => $categories,
        ], 'portal');
    }

    public function models(): void
    {
        $pdo = Database::getConnection();
        $models = $pdo->query(
            "SELECT am.*, ct.name AS cancer_name, ds.name AS dataset_name
             FROM ai_models am
             JOIN cancer_types ct ON am.cancer_type_id = ct.id
             JOIN datasets ds ON am.dataset_id = ds.id
             ORDER BY am.id ASC"
        )->fetchAll();
        View::render('admin/models', [
            'pageTitle'   => 'AI Model Registry — CancerCare AI',
            'headerTitle' => 'AI Model Management',
            'breadcrumb'  => ['Admin Portal', 'AI Models'],
            'models'      => $models,
        ], 'portal');
    }

    public function toggleModel(string $id): void
    {
        $pdo = Database::getConnection();
        $pdo->prepare("UPDATE ai_models SET is_active = 1 - is_active WHERE id = :id")->execute(['id' => (int) $id]);
        AuditLogger::log('admin_toggled_ai_model', 'ai_model', (int) $id);
        Session::flash('success', 'AI model activation status updated.');
        Response::redirect('/admin/models');
    }

    public function datasets(): void
    {
        $pdo = Database::getConnection();
        $datasets = $pdo->query(
            "SELECT ds.*, ct.name AS cancer_name FROM datasets ds JOIN cancer_types ct ON ds.cancer_type_id = ct.id ORDER BY ds.id ASC"
        )->fetchAll();
        View::render('admin/datasets', [
            'pageTitle'   => 'Dataset Management — CancerCare AI',
            'headerTitle' => 'Research Datasets',
            'breadcrumb'  => ['Admin Portal', 'Datasets'],
            'datasets'    => $datasets,
        ], 'portal');
    }

    public function assessments(): void
    {
        $pdo = Database::getConnection();
        $assessments = $pdo->query(
            "SELECT a.*, ct.name AS cancer_name, pu.first_name AS p_first, pu.last_name AS p_last, ar.predicted_class, ar.confidence_score
             FROM assessments a
             JOIN patients p ON a.patient_id = p.id JOIN users pu ON p.user_id = pu.id
             JOIN cancer_types ct ON a.cancer_type_id = ct.id
             LEFT JOIN assessment_results ar ON a.id = ar.assessment_id
             ORDER BY a.created_at DESC LIMIT 100"
        )->fetchAll();
        View::render('admin/assessments', [
            'pageTitle'   => 'Assessment Records — CancerCare AI',
            'headerTitle' => 'All Assessment Records',
            'breadcrumb'  => ['Admin Portal', 'Assessment Records'],
            'assessments' => $assessments,
        ], 'portal');
    }

    public function audits(): void
    {
        $pdo = Database::getConnection();
        $logs = $pdo->query(
            "SELECT al.*, u.email, u.role
             FROM audit_logs al LEFT JOIN users u ON al.user_id = u.id
             ORDER BY al.created_at DESC LIMIT 150"
        )->fetchAll();
        View::render('admin/audits', [
            'pageTitle'   => 'Audit Logs — CancerCare AI',
            'headerTitle' => 'Security & Compliance Audit Logs',
            'breadcrumb'  => ['Admin Portal', 'Audit Logs'],
            'logs'        => $logs,
        ], 'portal');
    }
}

