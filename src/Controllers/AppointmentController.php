<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AuditLogger;
use App\Services\NotificationService;

class AppointmentController
{
    public function create(): void
    {
        $user = Session::user();
        $pdo = Database::getConnection();

        $pStmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = :uid LIMIT 1");
        $pStmt->execute(['uid' => $user['id']]);
        $patientId = (int) $pStmt->fetchColumn();

        $doctorId = (int) Request::input('doctor_id', 0);
        $date     = (string) Request::input('appointment_date', '');
        $time     = (string) Request::input('appointment_time', '');
        $reason   = (string) Request::input('reason', '');

        if (!$patientId || !$doctorId || $date === '' || $time === '' || $reason === '') {
            Session::flash('error', 'Please fill in all appointment fields.');
            Response::redirect('/patient/appointments');
        }

        $dStmt = $pdo->prepare("SELECT id, user_id FROM doctors WHERE id = :did AND verification_status = 'verified' LIMIT 1");
        $dStmt->execute(['did' => $doctorId]);
        $doc = $dStmt->fetch();
        if (!$doc) {
            Session::flash('error', 'Selected doctor is not available.');
            Response::redirect('/patient/appointments');
        }

        $code = 'APT-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $pdo->prepare(
            "INSERT INTO appointments (appointment_code, patient_id, doctor_id, appointment_date, appointment_time, reason, status)
             VALUES (:code, :pid, :did, :adate, :atime, :reason, 'requested')"
        )->execute([
            'code'   => $code,
            'pid'    => $patientId,
            'did'    => $doctorId,
            'adate'  => $date,
            'atime'  => $time,
            'reason' => $reason,
        ]);
        $aptId = (int) $pdo->lastInsertId();

        NotificationService::send((int) $doc['user_id'], 'New Appointment Request', "{$user['first_name']} {$user['last_name']} requested an appointment for $date.", 'appointment', '/doctor/appointments');
        AuditLogger::log('appointment_requested', 'appointment', $aptId);

        Session::flash('success', "Appointment $code requested successfully.");
        Response::redirect('/patient/appointments');
    }

    public function cancel(string $id): void
    {
        $user = Session::user();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT a.*, p.user_id AS p_uid, d.user_id AS d_uid
             FROM appointments a
             JOIN patients p ON a.patient_id = p.id
             JOIN doctors d ON a.doctor_id = d.id
             WHERE a.id = :id LIMIT 1"
        );
        $stmt->execute(['id' => (int) $id]);
        $apt = $stmt->fetch();

        if (!$apt || ((int) $apt['p_uid'] !== (int) $user['id'] && $user['role'] !== 'admin')) {
            Response::error(403, 'Unauthorized to cancel this appointment.');
        }

        $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = :id")->execute(['id' => (int) $id]);
        NotificationService::send((int) $apt['d_uid'], 'Appointment Cancelled', "Appointment {$apt['appointment_code']} was cancelled.", 'appointment', '/doctor/appointments');
        AuditLogger::log('appointment_cancelled', 'appointment', (int) $id);

        Session::flash('success', 'Appointment cancelled.');
        Response::redirect($_SERVER['HTTP_REFERER'] ?? '/patient/appointments');
    }

    public function updateStatus(string $id): void
    {
        $user = Session::user();
        $status = (string) Request::input('status', '');
        if (!in_array($status, ['approved', 'completed', 'rejected', 'cancelled'], true)) {
            Response::error(400, 'Invalid appointment status.');
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT a.*, p.user_id AS p_uid, d.user_id AS d_uid
             FROM appointments a
             JOIN patients p ON a.patient_id = p.id
             JOIN doctors d ON a.doctor_id = d.id
             WHERE a.id = :id LIMIT 1"
        );
        $stmt->execute(['id' => (int) $id]);
        $apt = $stmt->fetch();

        if (!$apt || ($user['role'] === 'doctor' && (int) $apt['d_uid'] !== (int) $user['id'])) {
            Response::error(403, 'Unauthorized.');
        }

        $pdo->prepare("UPDATE appointments SET status = :st WHERE id = :id")->execute(['st' => $status, 'id' => (int) $id]);
        if ($status === 'approved') {
            $pdo->prepare("INSERT IGNORE INTO doctor_patient (doctor_id, patient_id, assigned_by, status) VALUES (:did, :pid, :uid, 'active')")
                ->execute(['did' => $apt['doctor_id'], 'pid' => $apt['patient_id'], 'uid' => $user['id']]);
        }

        NotificationService::send((int) $apt['p_uid'], 'Appointment Status Updated', "Your appointment {$apt['appointment_code']} is now $status.", 'appointment', '/patient/appointments');
        AuditLogger::log('appointment_status_updated', 'appointment', (int) $id, ['status' => $status]);

        Session::flash('success', "Appointment marked as $status.");
        Response::redirect($_SERVER['HTTP_REFERER'] ?? '/doctor/appointments');
    }
}

