<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AuditLogger;
use App\Services\FileStorageService;
use App\Services\NotificationService;
use App\Services\PDFReportGenerator;

class DoctorController
{
    private function getDoctor(): array
    {
        $user = Session::user();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT d.*, u.email, u.first_name, u.last_name, u.phone
             FROM doctors d JOIN users u ON d.user_id = u.id
             WHERE u.id = :uid LIMIT 1"
        );
        $stmt->execute(['uid' => $user['id']]);
        $doc = $stmt->fetch();
        if (!$doc) {
            Response::error(404, 'Doctor profile not found.');
        }
        return $doc;
    }

    private function assertAssignedPatient(int $doctorId, int $patientId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT p.*, u.first_name, u.last_name, u.email, u.phone
             FROM patients p
             JOIN users u ON p.user_id = u.id
             JOIN doctor_patient dp ON dp.patient_id = p.id
             WHERE dp.doctor_id = :did AND dp.patient_id = :pid AND dp.status = 'active' LIMIT 1"
        );
        $stmt->execute(['did' => $doctorId, 'pid' => $patientId]);
        $patient = $stmt->fetch();
        if (!$patient) {
            Response::error(403, 'You are not authorized to access this patient record.');
        }
        return $patient;
    }

    public function dashboard(): void
    {
        $doc = $this->getDoctor();
        $did = (int) $doc['id'];
        $pdo = Database::getConnection();

        $totalPatients = (int) $pdo->query("SELECT COUNT(*) FROM doctor_patient WHERE doctor_id = $did AND status = 'active'")->fetchColumn();
        $todayAppts    = (int) $pdo->query("SELECT COUNT(*) FROM appointments WHERE doctor_id = $did AND appointment_date = CURDATE() AND status IN ('requested','approved')")->fetchColumn();
        $pendingReview = (int) $pdo->query("SELECT COUNT(*) FROM assessments WHERE doctor_id = $did AND status = 'completed'")->fetchColumn();
        $completedCons = (int) $pdo->query("SELECT COUNT(*) FROM appointments WHERE doctor_id = $did AND status = 'completed'")->fetchColumn();

        $recentAssessments = $pdo->prepare(
            "SELECT a.*, ct.name AS cancer_name, pu.first_name, pu.last_name, ar.predicted_class, ar.confidence_score
             FROM assessments a
             JOIN patients p ON a.patient_id = p.id
             JOIN users pu ON p.user_id = pu.id
             JOIN cancer_types ct ON a.cancer_type_id = ct.id
             LEFT JOIN assessment_results ar ON a.id = ar.assessment_id
             WHERE a.doctor_id = :did
             ORDER BY a.created_at DESC LIMIT 6"
        );
        $recentAssessments->execute(['did' => $did]);

        View::render('doctor/dashboard', [
            'pageTitle'         => 'Doctor Dashboard — CancerCare AI',
            'headerTitle'       => 'Dr. ' . $doc['first_name'] . ' ' . $doc['last_name'],
            'breadcrumb'        => ['Doctor Portal', 'Dashboard'],
            'doctor'            => $doc,
            'totalPatients'     => $totalPatients,
            'todayAppts'        => $todayAppts,
            'pendingReview'     => $pendingReview,
            'completedCons'     => $completedCons,
            'recentAssessments' => $recentAssessments->fetchAll(),
        ], 'portal');
    }

    public function profile(): void
    {
        $doc = $this->getDoctor();
        View::render('doctor/profile', [
            'pageTitle'   => 'Doctor Profile — CancerCare AI',
            'headerTitle' => 'My Professional Profile',
            'breadcrumb'  => ['Doctor Portal', 'My Profile'],
            'doctor'      => $doc,
        ], 'portal');
    }

    public function updateProfile(): void
    {
        $doc = $this->getDoctor();
        $pdo = Database::getConnection();
        $pdo->prepare("UPDATE doctors SET hospital_affiliation = :hosp, consultation_hours = :hrs, biography = :bio WHERE id = :did")
            ->execute([
                'hosp' => Request::input('hospital_affiliation') ?: null,
                'hrs'  => Request::input('consultation_hours') ?: null,
                'bio'  => Request::input('biography') ?: null,
                'did'  => $doc['id'],
            ]);
        Session::flash('success', 'Professional profile updated.');
        Response::redirect('/doctor/profile');
    }

    public function patients(): void
    {
        $doc = $this->getDoctor();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT p.*, u.first_name, u.last_name, u.email, u.phone, u.status AS user_status,
                    (SELECT MAX(appointment_date) FROM appointments WHERE patient_id = p.id AND doctor_id = :did2) AS last_consultation
             FROM doctor_patient dp
             JOIN patients p ON dp.patient_id = p.id
             JOIN users u ON p.user_id = u.id
             WHERE dp.doctor_id = :did AND dp.status = 'active'
             ORDER BY u.first_name ASC"
        );
        $stmt->execute(['did' => $doc['id'], 'did2' => $doc['id']]);

        View::render('doctor/patients', [
            'pageTitle'   => 'My Patients — CancerCare AI',
            'headerTitle' => 'Assigned Patients',
            'breadcrumb'  => ['Doctor Portal', 'My Patients'],
            'patients'    => $stmt->fetchAll(),
        ], 'portal');
    }

    public function patientDetail(string $id): void
    {
        $doc = $this->getDoctor();
        $pid = (int) $id;
        $patient = $this->assertAssignedPatient((int) $doc['id'], $pid);
        $pdo = Database::getConnection();

        $assessments = $pdo->prepare("SELECT a.*, ct.name AS cancer_name, ar.predicted_class, ar.confidence_score FROM assessments a JOIN cancer_types ct ON a.cancer_type_id = ct.id LEFT JOIN assessment_results ar ON a.id = ar.assessment_id WHERE a.patient_id = :pid ORDER BY a.created_at DESC");
        $assessments->execute(['pid' => $pid]);

        $reports = $pdo->prepare("SELECT mr.*, uf.file_uuid FROM medical_reports mr JOIN uploaded_files uf ON mr.file_id = uf.id WHERE mr.patient_id = :pid ORDER BY mr.created_at DESC");
        $reports->execute(['pid' => $pid]);

        $prescriptions = $pdo->prepare("SELECT pr.*, uf.file_uuid FROM prescriptions pr LEFT JOIN uploaded_files uf ON pr.pdf_file_id = uf.id WHERE pr.patient_id = :pid ORDER BY pr.prescription_date DESC");
        $prescriptions->execute(['pid' => $pid]);

        $notes = $pdo->prepare("SELECT * FROM consultation_notes WHERE patient_id = :pid ORDER BY consultation_date DESC");
        $notes->execute(['pid' => $pid]);

        AuditLogger::log('doctor_viewed_patient_record', 'patient', $pid);

        View::render('doctor/patient_detail', [
            'pageTitle'     => 'Patient Record — CancerCare AI',
            'headerTitle'   => $patient['first_name'] . ' ' . $patient['last_name'] . ' (' . $patient['patient_code'] . ')',
            'breadcrumb'    => ['Doctor Portal', 'My Patients', $patient['patient_code']],
            'patient'       => $patient,
            'assessments'   => $assessments->fetchAll(),
            'reports'       => $reports->fetchAll(),
            'prescriptions' => $prescriptions->fetchAll(),
            'notes'         => $notes->fetchAll(),
        ], 'portal');
    }

    public function assessments(): void
    {
        $doc = $this->getDoctor();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT a.*, ct.name AS cancer_name, pu.first_name, pu.last_name, p.patient_code, ar.predicted_class, ar.confidence_score
             FROM assessments a
             JOIN patients p ON a.patient_id = p.id
             JOIN users pu ON p.user_id = pu.id
             JOIN cancer_types ct ON a.cancer_type_id = ct.id
             LEFT JOIN assessment_results ar ON a.id = ar.assessment_id
             WHERE (
                 a.doctor_id = :did
                 OR EXISTS (
                     SELECT 1 FROM doctor_patient dp
                     WHERE dp.patient_id = a.patient_id AND dp.doctor_id = :did2 AND dp.status = 'active'
                 )
             )
             ORDER BY a.created_at DESC"
        );
        $stmt->execute(['did' => $doc['id'], 'did2' => $doc['id']]);

        View::render('doctor/assessments', [
            'pageTitle'   => 'AI Assessment Reviews — CancerCare AI',
            'headerTitle' => 'AI Assessment Results',
            'breadcrumb'  => ['Doctor Portal', 'AI Assessment Results'],
            'assessments' => $stmt->fetchAll(),
        ], 'portal');
    }

    public function reviewAssessment(string $id): void
    {
        $doc = $this->getDoctor();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT a.*, ct.name AS cancer_name, am.name AS model_name, am.version, am.limitations,
                    ar.predicted_class, ar.confidence_score, ar.class_probabilities_json, ar.experimental_disclaimer,
                    uf.file_uuid, p.patient_code, p.date_of_birth, p.gender, p.blood_group, p.height_cm, p.weight_kg, p.blood_sugar, p.blood_pressure, p.allergies, p.chronic_conditions,
                    pu.first_name AS p_first, pu.last_name AS p_last, pu.id AS p_user_id
             FROM assessments a
             JOIN patients p ON a.patient_id = p.id
             JOIN users pu ON p.user_id = pu.id
             JOIN cancer_types ct ON a.cancer_type_id = ct.id
             JOIN ai_models am ON a.ai_model_id = am.id
             JOIN uploaded_files uf ON a.image_file_id = uf.id
             LEFT JOIN assessment_results ar ON a.id = ar.assessment_id
             WHERE a.id = :id AND (
                 a.doctor_id = :did
                 OR EXISTS (
                     SELECT 1 FROM doctor_patient dp
                     WHERE dp.patient_id = a.patient_id AND dp.doctor_id = :did2 AND dp.status = 'active'
                 )
             ) LIMIT 1"
        );
        $stmt->execute(['id' => (int) $id, 'did' => $doc['id'], 'did2' => $doc['id']]);
        $assessment = $stmt->fetch();
        if (!$assessment) {
            Response::error(404, 'Assessment not assigned to you or not found.');
        }

        View::render('doctor/assessment_review', [
            'pageTitle'  => 'Review AI Assessment — CancerCare AI',
            'headerTitle'=> 'Clinical Review: ' . $assessment['assessment_code'],
            'breadcrumb' => ['Doctor Portal', 'AI Assessment Results', $assessment['assessment_code']],
            'assessment' => $assessment,
        ], 'portal');
    }

    public function submitReview(string $id): void
    {
        $doc = $this->getDoctor();
        $pdo = Database::getConnection();
        $clinical = (string) Request::input('doctor_clinical_assessment', '');
        $notes    = (string) Request::input('doctor_review_notes', '');

        if ($clinical === '') {
            Session::flash('error', 'Please enter your independent clinical assessment.');
            Response::redirect("/doctor/assessments/review/$id");
        }

        $stmt = $pdo->prepare(
            "SELECT a.id, p.user_id AS patient_user_id, a.assessment_code
             FROM assessments a JOIN patients p ON a.patient_id = p.id
             WHERE a.id = :id AND (
                 a.doctor_id = :did
                 OR EXISTS (
                     SELECT 1 FROM doctor_patient dp
                     WHERE dp.patient_id = a.patient_id AND dp.doctor_id = :did2 AND dp.status = 'active'
                 )
             ) LIMIT 1"
        );
        $stmt->execute(['id' => (int) $id, 'did' => $doc['id'], 'did2' => $doc['id']]);
        $row = $stmt->fetch();
        if (!$row) {
            Response::error(403, 'Unauthorized.');
        }

        $pdo->prepare(
            "UPDATE assessments SET doctor_id = COALESCE(doctor_id, :did_set), doctor_clinical_assessment = :clin, doctor_review_notes = :notes, status = 'doctor_reviewed', reviewed_at = NOW()
             WHERE id = :id"
        )->execute([
            'did_set' => $doc['id'],
            'clin'    => $clinical,
            'notes'   => $notes ?: null,
            'id'      => (int) $id,
        ]);

        NotificationService::send((int) $row['patient_user_id'], 'Assessment Reviewed by Doctor', "Dr. {$doc['first_name']} {$doc['last_name']} completed the clinical review for {$row['assessment_code']}.", 'assessment', "/patient/assessments/$id");
        AuditLogger::log('doctor_reviewed_assessment', 'assessment', (int) $id);

        Session::flash('success', 'Clinical review saved and patient notified.');
        Response::redirect("/doctor/assessments/review/$id");
    }

    public function reports(): void
    {
        $doc = $this->getDoctor();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT mr.*, uf.file_uuid, pu.first_name AS p_first, pu.last_name AS p_last, p.patient_code
             FROM medical_reports mr
             JOIN uploaded_files uf ON mr.file_id = uf.id
             JOIN patients p ON mr.patient_id = p.id
             JOIN users pu ON p.user_id = pu.id
             JOIN doctor_patient dp ON dp.patient_id = p.id AND dp.doctor_id = :did AND dp.status = 'active'
             ORDER BY mr.created_at DESC"
        );
        $stmt->execute(['did' => $doc['id']]);

        View::render('doctor/reports', [
            'pageTitle'   => 'Medical Reports — CancerCare AI',
            'headerTitle' => 'Patient Medical Reports',
            'breadcrumb'  => ['Doctor Portal', 'Medical Reports'],
            'reports'     => $stmt->fetchAll(),
        ], 'portal');
    }

    public function showCreateReport(): void
    {
        $doc = $this->getDoctor();
        $pdo = Database::getConnection();
        $patients = $pdo->prepare(
            "SELECT p.id, p.patient_code, u.first_name, u.last_name
             FROM doctor_patient dp JOIN patients p ON dp.patient_id = p.id JOIN users u ON p.user_id = u.id
             WHERE dp.doctor_id = :did AND dp.status = 'active'"
        );
        $patients->execute(['did' => $doc['id']]);

        View::render('doctor/report_create', [
            'pageTitle'   => 'Create Medical Report — CancerCare AI',
            'headerTitle' => 'Publish Official Medical Report',
            'breadcrumb'  => ['Doctor Portal', 'Create Medical Report'],
            'patients'    => $patients->fetchAll(),
        ], 'portal');
    }

    public function createReport(): void
    {
        $doc = $this->getDoctor();
        $user = Session::user();
        $pid   = (int) Request::input('patient_id', 0);
        $patient = $this->assertAssignedPatient((int) $doc['id'], $pid);

        $title = (string) Request::input('report_title', '');
        $cat   = (string) Request::input('report_category', 'Clinical Report');
        $date  = (string) Request::input('report_date', date('Y-m-d'));
        $notes = (string) Request::input('doctor_notes', '');
        $status = in_array(Request::input('status'), ['draft', 'published'], true) ? Request::input('status') : 'published';

        if ($title === '' || empty($_FILES['report_pdf'])) {
            Session::flash('error', 'Report title and PDF attachment are required.');
            Response::redirect('/doctor/reports/new');
        }

        try {
            $stored = FileStorageService::storeUploadedFile($_FILES['report_pdf'], 'medical_report_pdf', (int) $user['id'], $pid);
            $pdo = Database::getConnection();
            $code = 'REP-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            $pdo->prepare(
                "INSERT INTO medical_reports (report_code, patient_id, uploaded_by, doctor_id, file_id, report_title, report_category, report_date, doctor_notes, status)
                 VALUES (:code, :pid, :uid, :did, :fid, :title, :cat, :rdate, :notes, :status)"
            )->execute([
                'code'   => $code,
                'pid'    => $pid,
                'uid'    => $user['id'],
                'did'    => $doc['id'],
                'fid'    => $stored['id'],
                'title'  => $title,
                'cat'    => $cat,
                'rdate'  => $date,
                'notes'  => $notes ?: null,
                'status' => $status,
            ]);
            $reportId = (int) $pdo->lastInsertId();

            $pdo->prepare("INSERT INTO document_versions (medical_report_id, version_number, file_id, modified_by, change_summary) VALUES (:rid, 1, :fid, :uid, 'Published by doctor')")
                ->execute(['rid' => $reportId, 'fid' => $stored['id'], 'uid' => $user['id']]);

            if ($status === 'published') {
                NotificationService::send((int) $patient['user_id'], 'New Medical Report Published', "Dr. {$doc['first_name']} {$doc['last_name']} published '$title'.", 'report', '/patient/reports');
            }
            AuditLogger::log('doctor_published_report', 'medical_report', $reportId);

            Session::flash('success', 'Medical report saved successfully.');
            Response::redirect('/doctor/reports');
        } catch (\Throwable $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/doctor/reports/new');
        }
    }

    public function prescriptions(): void
    {
        $doc = $this->getDoctor();
        $pdo = Database::getConnection();
        $patients = $pdo->prepare(
            "SELECT p.id, p.patient_code, u.first_name, u.last_name
             FROM doctor_patient dp JOIN patients p ON dp.patient_id = p.id JOIN users u ON p.user_id = u.id
             WHERE dp.doctor_id = :did AND dp.status = 'active'"
        );
        $patients->execute(['did' => $doc['id']]);

        $rxList = $pdo->prepare(
            "SELECT pr.*, pu.first_name AS p_first, pu.last_name AS p_last, p.patient_code, uf.file_uuid
             FROM prescriptions pr
             JOIN patients p ON pr.patient_id = p.id
             JOIN users pu ON p.user_id = pu.id
             LEFT JOIN uploaded_files uf ON pr.pdf_file_id = uf.id
             WHERE pr.doctor_id = :did
             ORDER BY pr.created_at DESC"
        );
        $rxList->execute(['did' => $doc['id']]);

        View::render('doctor/prescriptions', [
            'pageTitle'     => 'Prescriptions — CancerCare AI',
            'headerTitle'   => 'Issue & Manage Prescriptions',
            'breadcrumb'    => ['Doctor Portal', 'Prescriptions'],
            'patients'      => $patients->fetchAll(),
            'prescriptions' => $rxList->fetchAll(),
        ], 'portal');
    }

    public function createPrescription(): void
    {
        $doc = $this->getDoctor();
        $user = Session::user();
        $pid = (int) Request::input('patient_id', 0);
        $patient = $this->assertAssignedPatient((int) $doc['id'], $pid);

        $rxDate     = (string) Request::input('prescription_date', date('Y-m-d'));
        $followUp   = (string) Request::input('follow_up_date', '');
        $notes      = (string) Request::input('additional_notes', '');
        $medicines  = $_POST['medicine_name'] ?? [];
        $dosages    = $_POST['dosage'] ?? [];
        $freqs      = $_POST['frequency'] ?? [];
        $durations  = $_POST['duration'] ?? [];
        $instrs     = $_POST['instructions'] ?? [];

        if (empty($medicines) || empty($medicines[0])) {
            Session::flash('error', 'Please add at least one medication entry.');
            Response::redirect('/doctor/prescriptions');
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $code = 'RX-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            $pdo->prepare(
                "INSERT INTO prescriptions (prescription_code, patient_id, doctor_id, prescription_date, follow_up_date, additional_notes, status)
                 VALUES (:code, :pid, :did, :rdate, :fdate, :notes, 'active')"
            )->execute([
                'code'  => $code,
                'pid'   => $pid,
                'did'   => $doc['id'],
                'rdate' => $rxDate,
                'fdate' => $followUp ?: null,
                'notes' => $notes ?: null,
            ]);
            $rxId = (int) $pdo->lastInsertId();

            $medText = '';
            $itemStmt = $pdo->prepare(
                "INSERT INTO prescription_items (prescription_id, medicine_name, dosage, frequency, duration, instructions)
                 VALUES (:rxid, :med, :dos, :freq, :dur, :inst)"
            );
            foreach ($medicines as $i => $medName) {
                $medName = trim((string) $medName);
                if ($medName === '') continue;
                $dos  = trim((string) ($dosages[$i] ?? 'As directed'));
                $freq = trim((string) ($freqs[$i] ?? 'Daily'));
                $dur  = trim((string) ($durations[$i] ?? '7 days'));
                $inst = trim((string) ($instrs[$i] ?? ''));
                $itemStmt->execute([
                    'rxid' => $rxId,
                    'med'  => $medName,
                    'dos'  => $dos,
                    'freq' => $freq,
                    'dur'  => $dur,
                    'inst' => $inst ?: null,
                ]);
                $medText .= "- $medName | $dos | $freq | $dur" . ($inst ? " ($inst)" : '') . "\n";
            }

            $pdfBinary = PDFReportGenerator::generate(
                'Medical Prescription',
                $code,
                "{$patient['first_name']} {$patient['last_name']} ({$patient['patient_code']})",
                $rxDate,
                "Dr. {$doc['first_name']} {$doc['last_name']} (Lic: {$doc['medical_license_number']})",
                'Authorized Clinical Prescription',
                [
                    'Prescribed Medications' => $medText,
                    'Follow-up Date'         => $followUp ?: 'As needed',
                    'Doctor Instructions'    => $notes ?: 'Follow dosage instructions carefully.',
                ],
                'Authorized exclusively by licensed physician. AI did not generate medication instructions.'
            );

            $pdfFileId = FileStorageService::saveGeneratedPdf($pdfBinary, $code . '.pdf', 'prescription_pdf', (int) $user['id'], $pid);
            $pdo->prepare("UPDATE prescriptions SET pdf_file_id = :fid WHERE id = :id")->execute(['fid' => $pdfFileId, 'id' => $rxId]);

            $pdo->prepare("INSERT INTO medical_records (patient_id, created_by, record_type, reference_id, title, summary, record_date) VALUES (:pid, :uid, 'prescription', :rid, :title, :sum, :rdate)")
                ->execute(['pid' => $pid, 'uid' => $user['id'], 'rid' => $rxId, 'title' => "Prescription $code", 'sum' => "Issued by Dr. {$doc['first_name']} {$doc['last_name']}", 'rdate' => $rxDate]);

            $pdo->commit();

            NotificationService::send((int) $patient['user_id'], 'New Prescription Issued', "Dr. {$doc['first_name']} {$doc['last_name']} issued prescription $code.", 'prescription', '/patient/prescriptions');
            AuditLogger::log('prescription_created', 'prescription', $rxId);

            Session::flash('success', "Prescription $code created and PDF generated.");
            Response::redirect('/doctor/prescriptions');
        } catch (\Throwable $e) {
            $pdo->rollBack();
            Session::flash('error', 'Failed to create prescription: ' . $e->getMessage());
            Response::redirect('/doctor/prescriptions');
        }
    }

    public function consultations(): void
    {
        $doc = $this->getDoctor();
        $pdo = Database::getConnection();
        $patients = $pdo->prepare(
            "SELECT p.id, p.patient_code, u.first_name, u.last_name
             FROM doctor_patient dp JOIN patients p ON dp.patient_id = p.id JOIN users u ON p.user_id = u.id
             WHERE dp.doctor_id = :did AND dp.status = 'active'"
        );
        $patients->execute(['did' => $doc['id']]);

        $notes = $pdo->prepare(
            "SELECT cn.*, pu.first_name AS p_first, pu.last_name AS p_last, p.patient_code
             FROM consultation_notes cn
             JOIN patients p ON cn.patient_id = p.id
             JOIN users pu ON p.user_id = pu.id
             WHERE cn.doctor_id = :did ORDER BY cn.consultation_date DESC"
        );
        $notes->execute(['did' => $doc['id']]);

        View::render('doctor/consultations', [
            'pageTitle'   => 'Consultation Notes — CancerCare AI',
            'headerTitle' => 'Clinical Consultation Notes',
            'breadcrumb'  => ['Doctor Portal', 'Consultation Notes'],
            'patients'    => $patients->fetchAll(),
            'notes'       => $notes->fetchAll(),
        ], 'portal');
    }

    public function createConsultation(): void
    {
        $doc = $this->getDoctor();
        $user = Session::user();
        $pid = (int) Request::input('patient_id', 0);
        $patient = $this->assertAssignedPatient((int) $doc['id'], $pid);

        $date       = (string) Request::input('consultation_date', date('Y-m-d'));
        $concerns   = (string) Request::input('patient_concerns', '');
        $obs        = (string) Request::input('clinical_observations', '');
        $assessment = (string) Request::input('doctor_assessment', '');
        $followup   = (string) Request::input('recommended_followup', '');

        if ($concerns === '' || $obs === '' || $assessment === '') {
            Session::flash('error', 'Please complete concerns, observations, and clinical assessment.');
            Response::redirect('/doctor/consultations');
        }

        $pdo = Database::getConnection();
        $pdo->prepare(
            "INSERT INTO consultation_notes (patient_id, doctor_id, consultation_date, patient_concerns, clinical_observations, doctor_assessment, recommended_followup)
             VALUES (:pid, :did, :cdate, :con, :obs, :ass, :fol)"
        )->execute([
            'pid'   => $pid,
            'did'   => $doc['id'],
            'cdate' => $date,
            'con'   => $concerns,
            'obs'   => $obs,
            'ass'   => $assessment,
            'fol'   => $followup ?: null,
        ]);
        $noteId = (int) $pdo->lastInsertId();

        $pdo->prepare("INSERT INTO medical_records (patient_id, created_by, record_type, reference_id, title, summary, record_date) VALUES (:pid, :uid, 'consultation', :rid, 'Clinical Consultation Note', :sum, :cdate)")
            ->execute(['pid' => $pid, 'uid' => $user['id'], 'rid' => $noteId, 'sum' => substr($assessment, 0, 200), 'cdate' => $date]);

        NotificationService::send((int) $patient['user_id'], 'Consultation Note Added', "Dr. {$doc['first_name']} {$doc['last_name']} added consultation notes to your record.", 'consultation', '/patient/history');
        AuditLogger::log('consultation_note_created', 'consultation_note', $noteId);

        Session::flash('success', 'Consultation note recorded.');
        Response::redirect('/doctor/consultations');
    }

    public function appointments(): void
    {
        $doc = $this->getDoctor();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT a.*, pu.first_name AS p_first, pu.last_name AS p_last, p.patient_code
             FROM appointments a
             JOIN patients p ON a.patient_id = p.id
             JOIN users pu ON p.user_id = pu.id
             WHERE a.doctor_id = :did
             ORDER BY a.appointment_date DESC, a.appointment_time DESC"
        );
        $stmt->execute(['did' => $doc['id']]);

        View::render('doctor/appointments', [
            'pageTitle'    => 'Appointments — CancerCare AI',
            'headerTitle'  => 'Manage Appointments',
            'breadcrumb'   => ['Doctor Portal', 'Appointments'],
            'appointments' => $stmt->fetchAll(),
        ], 'portal');
    }
}

