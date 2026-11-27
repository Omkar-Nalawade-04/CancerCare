<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Response;
use App\Core\Session;
use App\Services\AuditLogger;
use App\Services\FileStorageService;

class DocumentController
{
    public function serve(string $uuid): void
    {
        $user = Session::user();
        if (!$user) {
            Response::error(401, 'Authentication required.');
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM uploaded_files WHERE file_uuid = :uuid LIMIT 1");
        $stmt->execute(['uuid' => $uuid]);
        $file = $stmt->fetch();

        if (!$file) {
            Response::error(404, 'Document not found.');
        }

        // Strict Access Control
        $role = $user['role'];
        $allowed = false;

        if ($role === 'admin') {
            $allowed = true;
        } elseif ($role === 'patient') {
            $pStmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = :uid LIMIT 1");
            $pStmt->execute(['uid' => $user['id']]);
            $pid = (int) $pStmt->fetchColumn();
            $allowed = ((int) $file['patient_id'] === $pid) || ((int) $file['uploaded_by'] === (int) $user['id']);
        } elseif ($role === 'doctor') {
            $dStmt = $pdo->prepare("SELECT id FROM doctors WHERE user_id = :uid LIMIT 1");
            $dStmt->execute(['uid' => $user['id']]);
            $did = (int) $dStmt->fetchColumn();
            if ((int) $file['uploaded_by'] === (int) $user['id']) {
                $allowed = true;
            } elseif ($file['patient_id']) {
                $chk = $pdo->prepare("SELECT id FROM doctor_patient WHERE doctor_id = :did AND patient_id = :pid AND status = 'active' LIMIT 1");
                $chk->execute(['did' => $did, 'pid' => $file['patient_id']]);
                $allowed = (bool) $chk->fetch();
            }
        }

        if (!$allowed) {
            AuditLogger::log('unauthorized_file_access_blocked', 'uploaded_file', (int) $file['id']);
            Response::error(403, 'Access denied to this private medical file.');
        }

        $path = FileStorageService::resolveFilePath($file);
        if (!is_file($path)) {
            Response::error(404, 'File missing from private storage.');
        }

        AuditLogger::log('private_file_accessed', 'uploaded_file', (int) $file['id']);
        $disposition = isset($_GET['download']) ? 'attachment' : 'inline';

        header('Content-Type: ' . $file['mime_type']);
        header('Content-Disposition: ' . $disposition . '; filename="' . basename($file['original_filename']) . '"');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: private, max-age=0, must-revalidate');
        readfile($path);
        exit;
    }
}

