<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AIServiceClient;
use App\Services\AuditLogger;
use App\Services\FileStorageService;
use App\Services\NotificationService;

class PatientController
{
    private function getPatient(): array
    {
        $user = Session::user();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT p.*, u.email, u.first_name, u.last_name, u.phone
             FROM patients p JOIN users u ON p.user_id = u.id
             WHERE u.id = :uid LIMIT 1"
        );
        $stmt->execute(['uid' => $user['id']]);
        $patient = $stmt->fetch();
        if (!$patient) {
            Response::error(404, 'Patient profile not found.');
        }
        return $patient;
    }

    public function dashboard(): void
    {
        $patient = $this->getPatient();
        $pid = (int) $patient['id'];
        $pdo = Database::getConnection();

        // Profile completion calculation
        $fields = ['date_of_birth', 'gender', 'blood_group', 'allergies', 'emergency_contact_name', 'address'];
        $filled = 0;
        foreach ($fields as $f) {
            if (!empty($patient[$f])) $filled++;
        }
        $completion = (int) round(($filled / count($fields)) * 100);

        $totalAssessments = (int) $pdo->query("SELECT COUNT(*) FROM assessments WHERE patient_id = $pid")->fetchColumn();
        $pendingReviews   = (int) $pdo->query("SELECT COUNT(*) FROM assessments WHERE patient_id = $pid AND status = 'completed'")->fetchColumn();
        $upcomingAppts    = (int) $pdo->query("SELECT COUNT(*) FROM appointments WHERE patient_id = $pid AND appointment_date >= CURDATE() AND status IN ('requested','approved')")->fetchColumn();

        $latestReports = $pdo->prepare(
            "SELECT mr.*, u.first_name AS doc_first, u.last_name AS doc_last
             FROM medical_reports mr
             LEFT JOIN doctors d ON mr.doctor_id = d.id
             LEFT JOIN users u ON d.user_id = u.id
             WHERE mr.patient_id = :pid ORDER BY mr.created_at DESC LIMIT 5"
        );
        $latestReports->execute(['pid' => $pid]);

        $recentRx = $pdo->prepare(
            "SELECT pr.*, u.first_name AS doc_first, u.last_name AS doc_last
             FROM prescriptions pr
             JOIN doctors d ON pr.doctor_id = d.id
             JOIN users u ON d.user_id = u.id
             WHERE pr.patient_id = :pid ORDER BY pr.created_at DESC LIMIT 5"
        );
        $recentRx->execute(['pid' => $pid]);

        $recentActivity = $pdo->prepare("SELECT * FROM medical_records WHERE patient_id = :pid ORDER BY created_at DESC LIMIT 6");
        $recentActivity->execute(['pid' => $pid]);

        View::render('patient/dashboard', [
            'pageTitle'        => 'Patient Dashboard — CancerCare AI',
            'headerTitle'      => 'Welcome, ' . $patient['first_name'],
            'breadcrumb'       => ['Patient Portal', 'Dashboard'],
            'patient'          => $patient,
            'completion'       => $completion,
            'totalAssessments' => $totalAssessments,
            'pendingReviews'   => $pendingReviews,
            'upcomingAppts'    => $upcomingAppts,
            'latestReports'    => $latestReports->fetchAll(),
            'recentRx'         => $recentRx->fetchAll(),
            'recentActivity'   => $recentActivity->fetchAll(),
        ], 'portal');
    }

    public function profile(): void
    {
        $patient = $this->getPatient();
        View::render('patient/profile', [
            'pageTitle'   => 'My Profile — CancerCare AI',
            'headerTitle' => 'My Medical Profile',
            'breadcrumb'  => ['Patient Portal', 'My Profile'],
            'patient'     => $patient,
        ], 'portal');
    }

    public function updateProfile(): void
    {
        $patient = $this->getPatient();
        $pdo = Database::getConnection();
        $pdo->prepare(
            "UPDATE patients SET date_of_birth = :dob, gender = :gender, blood_group = :bg,
             height_cm = :height, weight_kg = :weight, blood_sugar = :sugar, blood_pressure = :bp,
             allergies = :allergies, chronic_conditions = :chronic,
             emergency_contact_name = :ecn, emergency_contact_phone = :ecp, address = :addr
             WHERE id = :pid"
        )->execute([
            'dob'       => Request::input('date_of_birth') ?: null,
            'gender'    => Request::input('gender', 'prefer_not_to_say'),
            'bg'        => Request::input('blood_group') ?: null,
            'height'    => Request::input('height_cm') !== '' ? Request::input('height_cm') : null,
            'weight'    => Request::input('weight_kg') !== '' ? Request::input('weight_kg') : null,
            'sugar'     => Request::input('blood_sugar') ?: null,
            'bp'        => Request::input('blood_pressure') ?: null,
            'allergies' => Request::input('allergies') ?: null,
            'chronic'   => Request::input('chronic_conditions') ?: null,
            'ecn'       => Request::input('emergency_contact_name') ?: null,
            'ecp'       => Request::input('emergency_contact_phone') ?: null,
            'addr'      => Request::input('address') ?: null,
            'pid'       => $patient['id'],
        ]);

        AuditLogger::log('patient_profile_updated', 'patient', (int) $patient['id']);
        Session::flash('success', 'Your medical profile has been updated.');
        Response::redirect('/patient/profile');
    }

    public function assessments(): void
    {
        $patient = $this->getPatient();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT a.*, ct.name AS cancer_name, am.name AS model_name, ar.predicted_class, ar.confidence_score
             FROM assessments a
             JOIN cancer_types ct ON a.cancer_type_id = ct.id
             JOIN ai_models am ON a.ai_model_id = am.id
             LEFT JOIN assessment_results ar ON a.id = ar.assessment_id
             WHERE a.patient_id = :pid
             ORDER BY a.created_at DESC"
        );
        $stmt->execute(['pid' => $patient['id']]);

        View::render('patient/assessments', [
            'pageTitle'   => 'My Assessments — CancerCare AI',
            'headerTitle' => 'My AI Assessments',
            'breadcrumb'  => ['Patient Portal', 'My Assessments'],
            'assessments' => $stmt->fetchAll(),
        ], 'portal');
    }

    public function assessmentDetail(string $id): void
    {
        $patient = $this->getPatient();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT a.*, ct.name AS cancer_name, am.name AS model_name, am.architecture, am.version AS model_version, am.limitations,
                    ar.predicted_class, ar.confidence_score, ar.class_probabilities_json, ar.experimental_disclaimer, ar.processing_time_ms,
                    uf.file_uuid, uf.original_filename,
                    du.first_name AS doc_first, du.last_name AS doc_last
             FROM assessments a
             JOIN cancer_types ct ON a.cancer_type_id = ct.id
             JOIN ai_models am ON a.ai_model_id = am.id
             JOIN uploaded_files uf ON a.image_file_id = uf.id
             LEFT JOIN assessment_results ar ON a.id = ar.assessment_id
             LEFT JOIN doctors d ON a.doctor_id = d.id
             LEFT JOIN users du ON d.user_id = du.id
             WHERE a.id = :id AND a.patient_id = :pid LIMIT 1"
        );
        $stmt->execute(['id' => (int) $id, 'pid' => $patient['id']]);
        $assessment = $stmt->fetch();
        if (!$assessment) {
            Response::error(404, 'Assessment not found.');
        }

        $doctors = $pdo->query(
            "SELECT d.id, d.specialization, u.first_name, u.last_name
             FROM doctors d JOIN users u ON d.user_id = u.id
             WHERE d.verification_status = 'verified' AND u.status = 'active'"
        )->fetchAll();

        View::render('patient/assessment_detail', [
            'pageTitle'  => 'Assessment Report — CancerCare AI',
            'headerTitle'=> 'Experimental Assessment Report',
            'breadcrumb' => ['Patient Portal', 'My Assessments', $assessment['assessment_code']],
            'assessment' => $assessment,
            'patient'    => $patient,
            'doctors'    => $doctors,
        ], 'portal');
    }

    public function reports(): void
    {
        $patient = $this->getPatient();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT mr.*, uf.file_uuid, uf.original_filename,
                    up.first_name AS up_first, up.last_name AS up_last, up.role AS up_role,
                    du.first_name AS doc_first, du.last_name AS doc_last
             FROM medical_reports mr
             JOIN uploaded_files uf ON mr.file_id = uf.id
             JOIN users up ON mr.uploaded_by = up.id
             LEFT JOIN doctors d ON mr.doctor_id = d.id
             LEFT JOIN users du ON d.user_id = du.id
             WHERE mr.patient_id = :pid
             ORDER BY mr.created_at DESC"
        );
        $stmt->execute(['pid' => $patient['id']]);

        View::render('patient/reports', [
            'pageTitle'   => 'My Medical Reports — CancerCare AI',
            'headerTitle' => 'Medical Reports & Documents',
            'breadcrumb'  => ['Patient Portal', 'My Medical Reports'],
            'reports'     => $stmt->fetchAll(),
        ], 'portal');
    }

    public function showReportUpload(): void
    {
        View::render('patient/report_upload', [
            'pageTitle'   => 'Upload Medical Report — CancerCare AI',
            'headerTitle' => 'Upload Medical PDF Report',
            'breadcrumb'  => ['Patient Portal', 'Upload Medical Report'],
        ], 'portal');
    }

    public function uploadReport(): void
    {
        $patient = $this->getPatient();
        $user = Session::user();
        $title = (string) Request::input('report_title', '');
        $cat   = (string) Request::input('report_category', 'Lab Report');
        $date  = (string) Request::input('report_date', date('Y-m-d'));
        $desc  = (string) Request::input('description', '');

        if ($title === '' || empty($_FILES['report_pdf'])) {
            Session::flash('error', 'Please provide a report title and select a PDF file.');
            Response::redirect('/patient/reports/upload');
        }

        try {
            $stored = FileStorageService::storeUploadedFile($_FILES['report_pdf'], 'medical_report_pdf', (int) $user['id'], (int) $patient['id']);
            $extractedText = null;
            $extractedMeta = null;

            // Attempt PDF text / OCR extraction via Python microservice (non-blocking if AI service offline)
            try {
                $ai = new AIServiceClient();
                $parsed = $ai->parsePdfReport($stored['full_path']);
                $extractedText = $parsed['extracted_text'] ?? null;
                $extractedMeta = json_encode($parsed['structured_fields'] ?? []);
            } catch (\Throwable $e) {
                error_log('PDF extraction skipped: ' . $e->getMessage());
            }

            $pdo = Database::getConnection();
            $code = 'REP-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            $stmt = $pdo->prepare(
                "INSERT INTO medical_reports (report_code, patient_id, uploaded_by, file_id, report_title, report_category, report_date, description, extracted_text, extracted_metadata_json, status)
                 VALUES (:code, :pid, :uid, :fid, :title, :cat, :rdate, :desc, :ext, :meta, 'pending_review')"
            );
            $stmt->execute([
                'code'  => $code,
                'pid'   => $patient['id'],
                'uid'   => $user['id'],
                'fid'   => $stored['id'],
                'title' => $title,
                'cat'   => $cat,
                'rdate' => $date,
                'desc'  => $desc ?: null,
                'ext'   => $extractedText,
                'meta'  => $extractedMeta,
            ]);
            $reportId = (int) $pdo->lastInsertId();

            $pdo->prepare("INSERT INTO document_versions (medical_report_id, version_number, file_id, modified_by, change_summary) VALUES (:rid, 1, :fid, :uid, 'Initial patient upload')")
                ->execute(['rid' => $reportId, 'fid' => $stored['id'], 'uid' => $user['id']]);

            $pdo->prepare("INSERT INTO medical_records (patient_id, created_by, record_type, reference_id, title, summary, record_date) VALUES (:pid, :uid, 'medical_report', :rid, :title, :sum, :rdate)")
                ->execute(['pid' => $patient['id'], 'uid' => $user['id'], 'rid' => $reportId, 'title' => "Uploaded Report: $title", 'sum' => $desc ?: $cat, 'rdate' => $date]);

            // Notify assigned doctors
            $docs = $pdo->prepare("SELECT d.user_id FROM doctor_patient dp JOIN doctors d ON dp.doctor_id = d.id WHERE dp.patient_id = :pid AND dp.status = 'active'");
            $docs->execute(['pid' => $patient['id']]);
            foreach ($docs->fetchAll() as $d) {
                NotificationService::send((int) $d['user_id'], 'New Patient PDF Report', "{$patient['first_name']} {$patient['last_name']} uploaded '$title' for review.", 'report', '/doctor/reports');
            }

            AuditLogger::log('medical_report_uploaded', 'medical_report', $reportId);
            Session::flash('success', 'Medical PDF report uploaded securely and queued for doctor review.');
            Response::redirect('/patient/reports');
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/patient/reports/upload');
        }
    }

    public function prescriptions(): void
    {
        $patient = $this->getPatient();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT pr.*, u.first_name AS doc_first, u.last_name AS doc_last, d.specialization, uf.file_uuid
             FROM prescriptions pr
             JOIN doctors d ON pr.doctor_id = d.id
             JOIN users u ON d.user_id = u.id
             LEFT JOIN uploaded_files uf ON pr.pdf_file_id = uf.id
             WHERE pr.patient_id = :pid
             ORDER BY pr.prescription_date DESC"
        );
        $stmt->execute(['pid' => $patient['id']]);
        $prescriptions = $stmt->fetchAll();

        foreach ($prescriptions as &$rx) {
            $iStmt = $pdo->prepare("SELECT * FROM prescription_items WHERE prescription_id = :rxid");
            $iStmt->execute(['rxid' => $rx['id']]);
            $rx['items'] = $iStmt->fetchAll();
        }

        View::render('patient/prescriptions', [
            'pageTitle'     => 'My Prescriptions — CancerCare AI',
            'headerTitle'   => 'My Prescriptions',
            'breadcrumb'    => ['Patient Portal', 'My Prescriptions'],
            'prescriptions' => $prescriptions,
        ], 'portal');
    }

    public function appointments(): void
    {
        $patient = $this->getPatient();
        $pdo = Database::getConnection();

        $doctors = $pdo->query(
            "SELECT d.*, u.first_name, u.last_name
             FROM doctors d JOIN users u ON d.user_id = u.id
             WHERE d.verification_status = 'verified' AND u.status = 'active'
             ORDER BY u.first_name ASC"
        )->fetchAll();

        $appts = $pdo->prepare(
            "SELECT a.*, u.first_name AS doc_first, u.last_name AS doc_last, d.specialization, d.hospital_affiliation
             FROM appointments a
             JOIN doctors d ON a.doctor_id = d.id
             JOIN users u ON d.user_id = u.id
             WHERE a.patient_id = :pid
             ORDER BY a.appointment_date DESC, a.appointment_time DESC"
        );
        $appts->execute(['pid' => $patient['id']]);

        View::render('patient/appointments', [
            'pageTitle'    => 'My Appointments — CancerCare AI',
            'headerTitle'  => 'Appointments & Consultations',
            'breadcrumb'   => ['Patient Portal', 'My Appointments'],
            'doctors'      => $doctors,
            'appointments' => $appts->fetchAll(),
        ], 'portal');
    }

    public function history(): void
    {
        $patient = $this->getPatient();
        $pdo = Database::getConnection();
        $records = $pdo->prepare("SELECT * FROM medical_records WHERE patient_id = :pid ORDER BY record_date DESC, created_at DESC");
        $records->execute(['pid' => $patient['id']]);

        $notes = $pdo->prepare(
            "SELECT cn.*, u.first_name AS doc_first, u.last_name AS doc_last
             FROM consultation_notes cn
             JOIN doctors d ON cn.doctor_id = d.id
             JOIN users u ON d.user_id = u.id
             WHERE cn.patient_id = :pid ORDER BY cn.consultation_date DESC"
        );
        $notes->execute(['pid' => $patient['id']]);

        View::render('patient/history', [
            'pageTitle'   => 'Medical History — CancerCare AI',
            'headerTitle' => 'Longitudinal Medical History',
            'breadcrumb'  => ['Patient Portal', 'Medical History'],
            'patient'     => $patient,
            'records'     => $records->fetchAll(),
            'notes'       => $notes->fetchAll(),
        ], 'portal');
    }
}

