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
use App\Services\PDFReportGenerator;

class AssessmentController
{
    public function showCreate(): void
    {
        $pdo = Database::getConnection();
        $categories = $pdo->query(
            "SELECT ct.*, am.id AS model_id, am.model_key, am.name AS model_name, am.version AS model_version
             FROM cancer_types ct
             JOIN ai_models am ON am.cancer_type_id = ct.id AND am.is_active = 1
             WHERE ct.is_active = 1
             ORDER BY ct.id ASC"
        )->fetchAll();

        View::render('patient/assessment_new', [
            'pageTitle'  => 'New Cancer Assessment — CancerCare AI',
            'headerTitle'=> 'Guided AI Cancer Assessment',
            'breadcrumb' => ['Patient Portal', 'Cancer Assessment'],
            'categories' => $categories,
        ], 'portal');
    }

    public function submit(): void
    {
        $user = Session::user();
        $pdo = Database::getConnection();

        $pStmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = :uid LIMIT 1");
        $pStmt->execute(['uid' => $user['id']]);
        $patientId = (int) $pStmt->fetchColumn();
        if (!$patientId) {
            Response::json(['success' => false, 'error' => 'Patient profile missing.'], 400);
        }

        $cancerTypeId = (int) Request::input('cancer_type_id', 0);
        $modality     = (string) Request::input('image_modality', '');
        $notes        = (string) Request::input('patient_notes', '');

        $mStmt = $pdo->prepare(
            "SELECT ct.code AS cancer_code, ct.name AS cancer_name, ct.supported_modality, am.id AS model_id, am.model_key, am.version
             FROM cancer_types ct
             JOIN ai_models am ON am.cancer_type_id = ct.id AND am.is_active = 1
             WHERE ct.id = :ctid AND ct.is_active = 1 LIMIT 1"
        );
        $mStmt->execute(['ctid' => $cancerTypeId]);
        $modelInfo = $mStmt->fetch();

        if (!$modelInfo || empty($_FILES['medical_image'])) {
            Response::json(['success' => false, 'error' => 'Invalid assessment category or missing medical image.'], 422);
        }

        try {
            $stored = FileStorageService::storeUploadedFile($_FILES['medical_image'], 'medical_image', (int) $user['id'], $patientId);

            $assessCode = 'ASM-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            $aStmt = $pdo->prepare(
                "INSERT INTO assessments (assessment_code, patient_id, cancer_type_id, ai_model_id, image_file_id, image_modality, status, is_experimental, patient_notes)
                 VALUES (:code, :pid, :ctid, :amid, :fid, :mod, 'processing', 1, :notes)"
            );
            $aStmt->execute([
                'code'  => $assessCode,
                'pid'   => $patientId,
                'ctid'  => $cancerTypeId,
                'amid'  => $modelInfo['model_id'],
                'fid'   => $stored['id'],
                'mod'   => $modality ?: $modelInfo['supported_modality'],
                'notes' => $notes ?: null,
            ]);
            $assessmentId = (int) $pdo->lastInsertId();

            // Call Python AI Inference Microservice
            $ai = new AIServiceClient();
            $aiResult = $ai->assessImage($stored['full_path'], $modelInfo['cancer_code'], $modelInfo['model_key'], $modality ?: $modelInfo['supported_modality']);

            $pdo->prepare("UPDATE assessments SET status = 'completed' WHERE id = :id")->execute(['id' => $assessmentId]);

            $rStmt = $pdo->prepare(
                "INSERT INTO assessment_results (assessment_id, predicted_class, confidence_score, class_probabilities_json, model_version_used, processing_time_ms, experimental_disclaimer, raw_response_json)
                 VALUES (:aid, :pred, :conf, :probs, :ver, :ms, :disc, :raw)"
            );
            $rStmt->execute([
                'aid'   => $assessmentId,
                'pred'  => (string) ($aiResult['predicted_class'] ?? 'unknown'),
                'conf'  => (float) ($aiResult['confidence_score'] ?? 0),
                'probs' => json_encode($aiResult['class_probabilities'] ?? []),
                'ver'   => (string) ($aiResult['model_version'] ?? $modelInfo['version']),
                'ms'    => (int) ($aiResult['processing_time_ms'] ?? 0),
                'disc'  => (string) ($aiResult['disclaimer'] ?? 'EXPERIMENTAL RESEARCH DEMONSTRATION ONLY. Not a clinical diagnosis.'),
                'raw'   => json_encode($aiResult),
            ]);

            $pdo->prepare("INSERT INTO medical_records (patient_id, created_by, record_type, reference_id, title, summary, record_date) VALUES (:pid, :uid, 'assessment', :rid, :title, :sum, CURDATE())")
                ->execute([
                    'pid'   => $patientId,
                    'uid'   => $user['id'],
                    'rid'   => $assessmentId,
                    'title' => "AI Assessment: {$modelInfo['cancer_name']}",
                    'sum'   => "Experimental class: " . ($aiResult['predicted_class'] ?? 'N/A'),
                ]);

            NotificationService::send((int) $user['id'], 'AI Assessment Complete', "Your experimental assessment $assessCode is ready to view.", 'assessment', "/patient/assessments/$assessmentId");
            AuditLogger::log('ai_assessment_completed', 'assessment', $assessmentId, ['model' => $modelInfo['model_key']]);

            Response::json([
                'success'       => true,
                'assessment_id' => $assessmentId,
                'redirect_url'  => "/patient/assessments/$assessmentId",
                'result'        => $aiResult,
            ]);
        } catch (\Throwable $e) {
            if (isset($assessmentId)) {
                $pdo->prepare("UPDATE assessments SET status = 'failed' WHERE id = :id")->execute(['id' => $assessmentId]);
            }
            AuditLogger::log('ai_assessment_failed', 'assessment', $assessmentId ?? null, ['error' => $e->getMessage()]);
            Response::json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function requestDoctorReview(string $id): void
    {
        $user = Session::user();
        $pdo = Database::getConnection();
        $doctorId = (int) Request::input('doctor_id', 0);

        $pStmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = :uid LIMIT 1");
        $pStmt->execute(['uid' => $user['id']]);
        $patientId = (int) $pStmt->fetchColumn();

        $dStmt = $pdo->prepare("SELECT id, user_id FROM doctors WHERE id = :did AND verification_status = 'verified' LIMIT 1");
        $dStmt->execute(['did' => $doctorId]);
        $doc = $dStmt->fetch();

        if (!$doc) {
            Session::flash('error', 'Please select a verified doctor.');
            Response::redirect("/patient/assessments/$id");
        }

        $upd = $pdo->prepare("UPDATE assessments SET doctor_id = :did, review_requested_at = NOW() WHERE id = :id AND patient_id = :pid");
        $upd->execute(['did' => $doctorId, 'id' => (int) $id, 'pid' => $patientId]);

        // Ensure doctor_patient link exists
        $pdo->prepare("INSERT IGNORE INTO doctor_patient (doctor_id, patient_id, assigned_by, status) VALUES (:did, :pid, :uid, 'active')")
            ->execute(['did' => $doctorId, 'pid' => $patientId, 'uid' => $user['id']]);

        NotificationService::send((int) $doc['user_id'], 'Assessment Review Requested', "A patient requested your clinical review for assessment #$id.", 'assessment', "/doctor/assessments/review/$id");
        AuditLogger::log('doctor_review_requested', 'assessment', (int) $id, ['doctor_id' => $doctorId]);

        Session::flash('success', 'Doctor review requested successfully.');
        Response::redirect("/patient/assessments/$id");
    }

    public function downloadSummaryPdf(string $id): void
    {
        $user = Session::user();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT a.*, ct.name AS cancer_name, am.name AS model_name, am.version, am.limitations,
                    ar.predicted_class, ar.confidence_score, ar.experimental_disclaimer,
                    p.patient_code, p.date_of_birth, p.gender, p.blood_group, p.height_cm, p.weight_kg, p.blood_sugar, p.blood_pressure, p.allergies, p.chronic_conditions,
                    pu.first_name AS p_first, pu.last_name AS p_last,
                    du.first_name AS d_first, du.last_name AS d_last
             FROM assessments a
             JOIN patients p ON a.patient_id = p.id
             JOIN users pu ON p.user_id = pu.id
             JOIN cancer_types ct ON a.cancer_type_id = ct.id
             JOIN ai_models am ON a.ai_model_id = am.id
             LEFT JOIN assessment_results ar ON a.id = ar.assessment_id
             LEFT JOIN doctors d ON a.doctor_id = d.id
             LEFT JOIN users du ON d.user_id = du.id
             WHERE a.id = :id LIMIT 1"
        );
        $stmt->execute(['id' => (int) $id]);
        $row = $stmt->fetch();
        if (!$row) {
            Response::error(404, 'Assessment not found.');
        }

        if ($user['role'] === 'patient' && (int) $row['patient_id'] !== (int) ($user['profile_id'] ?? 0)) {
            Response::error(403, 'Unauthorized.');
        }

        $patientVitals = "DOB: " . ($row['date_of_birth'] ?: 'N/A')
            . " | Gender: " . ucfirst(str_replace('_', ' ', (string) ($row['gender'] ?? 'N/A')))
            . " | Blood Group: " . ($row['blood_group'] ?: 'N/A')
            . "\nHeight: " . (!empty($row['height_cm']) ? "{$row['height_cm']} cm" : 'N/A')
            . " | Weight: " . (!empty($row['weight_kg']) ? "{$row['weight_kg']} kg" : 'N/A')
            . " | Blood Sugar: " . ($row['blood_sugar'] ?: 'N/A')
            . " | BP: " . ($row['blood_pressure'] ?: 'N/A')
            . "\nAllergies: " . ($row['allergies'] ?: 'None reported')
            . " | Chronic Conditions: " . ($row['chronic_conditions'] ?: 'None reported');

        $sections = [
            'Patient Medical Profile' => $patientVitals,
            'Assessment Overview' => "Cancer Category: {$row['cancer_name']} | Modality: {$row['image_modality']} | Status: {$row['status']}",
            'Experimental AI Model Output' => "Model: {$row['model_name']} (v{$row['version']})\nPredicted Dataset Class: " . ($row['predicted_class'] ?? 'N/A') . "\nConfidence Score: " . round(((float) ($row['confidence_score'] ?? 0)) * 100, 2) . "%",
            'Model Limitations' => (string) $row['limitations'],
            'Doctor Clinical Review' => $row['doctor_clinical_assessment'] ?: 'Pending physician review.',
        ];

        $pdf = PDFReportGenerator::generate(
            'Experimental AI Assessment Summary',
            $row['assessment_code'],
            "{$row['p_first']} {$row['p_last']} ({$row['patient_code']})",
            date('Y-m-d', strtotime($row['created_at'])),
            $row['d_first'] ? "Dr. {$row['d_first']} {$row['d_last']}" : 'CancerCare AI Experimental Engine',
            $row['cancer_name'],
            $sections,
            $row['experimental_disclaimer'] ?: 'Academic research demonstration only. Not a medical diagnosis.'
        );

        AuditLogger::log('assessment_pdf_downloaded', 'assessment', (int) $id);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $row['assessment_code'] . '_summary.pdf"');
        echo $pdf;
        exit;
    }
}

