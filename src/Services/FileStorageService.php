<?php
declare(strict_types=1);

namespace App\Services;

use App\Config\AppConfig;
use App\Config\Database;

class FileStorageService
{
    private const ALLOWED_IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
    ];

    private const ALLOWED_PDF_MIMES = [
        'application/pdf' => 'pdf',
    ];

    public static function storeUploadedFile(array $file, string $category, int $uploadedBy, ?int $patientId = null): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \InvalidArgumentException('File upload failed with error code: ' . ($file['error'] ?? -1));
        }

        $tmpPath = $file['tmp_name'] ?? '';
        if (!is_uploaded_file($tmpPath) && !is_file($tmpPath)) {
            throw new \InvalidArgumentException('Invalid uploaded file.');
        }

        $maxMb = $category === 'medical_image'
            ? (int) AppConfig::get('MAX_IMAGE_SIZE_MB', 10)
            : (int) AppConfig::get('MAX_PDF_SIZE_MB', 15);
        $maxBytes = $maxMb * 1024 * 1024;
        $size = (int) ($file['size'] ?? filesize($tmpPath));

        if ($size <= 0 || $size > $maxBytes) {
            throw new \InvalidArgumentException("File size must be between 1 byte and {$maxMb} MB.");
        }

        // Strict MIME sniffing via finfo
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpPath) ?: '';

        $allowedMap = $category === 'medical_image' ? self::ALLOWED_IMAGE_MIMES : self::ALLOWED_PDF_MIMES;
        if (!isset($allowedMap[$mime])) {
            throw new \InvalidArgumentException("Unsupported file type ($mime). Allowed types: " . implode(', ', array_keys($allowedMap)));
        }

        $ext = $allowedMap[$mime];
        $uuid = bin2hex(random_bytes(16));
        $storedFilename = $uuid . '.' . $ext;
        $subdir = match ($category) {
            'medical_image' => 'medical_images',
            'medical_report_pdf' => 'medical_reports',
            'prescription_pdf' => 'prescriptions',
            'assessment_summary_pdf' => 'assessment_summaries',
            default => 'other',
        };

        $targetDir = AppConfig::storagePath($subdir);
        if (!is_dir($targetDir) && !mkdir($targetDir, 0750, true) && !is_dir($targetDir)) {
            throw new \RuntimeException('Failed to initialize private storage directory.');
        }

        $destPath = $targetDir . DIRECTORY_SEPARATOR . $storedFilename;
        if (is_uploaded_file($tmpPath)) {
            if (!move_uploaded_file($tmpPath, $destPath)) {
                throw new \RuntimeException('Failed to store uploaded file securely.');
            }
        } else {
            if (!copy($tmpPath, $destPath)) {
                throw new \RuntimeException('Failed to store file securely.');
            }
        }

        $sha256 = hash_file('sha256', $destPath);
        $originalName = basename((string) ($file['name'] ?? $storedFilename));

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "INSERT INTO uploaded_files (file_uuid, uploaded_by, patient_id, original_filename, stored_filename, storage_subdir, mime_type, file_size_bytes, sha256_hash, file_category)
             VALUES (:uuid, :uid, :pid, :orig, :stored, :subdir, :mime, :size, :sha, :cat)"
        );
        $stmt->execute([
            'uuid'   => $uuid,
            'uid'    => $uploadedBy,
            'pid'    => $patientId,
            'orig'   => substr($originalName, 0, 255),
            'stored' => $storedFilename,
            'subdir' => $subdir,
            'mime'   => $mime,
            'size'   => $size,
            'sha'    => $sha256,
            'cat'    => $category,
        ]);

        return [
            'id'              => (int) $pdo->lastInsertId(),
            'file_uuid'       => $uuid,
            'stored_filename' => $storedFilename,
            'storage_subdir'  => $subdir,
            'full_path'       => $destPath,
            'mime_type'       => $mime,
        ];
    }

    public static function saveGeneratedPdf(string $pdfBinary, string $originalName, string $category, int $createdBy, int $patientId): int
    {
        $uuid = bin2hex(random_bytes(16));
        $storedFilename = $uuid . '.pdf';
        $subdir = $category === 'prescription_pdf' ? 'prescriptions' : 'assessment_summaries';

        $targetDir = AppConfig::storagePath($subdir);
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0750, true);
        }

        $destPath = $targetDir . DIRECTORY_SEPARATOR . $storedFilename;
        file_put_contents($destPath, $pdfBinary);

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "INSERT INTO uploaded_files (file_uuid, uploaded_by, patient_id, original_filename, stored_filename, storage_subdir, mime_type, file_size_bytes, sha256_hash, file_category)
             VALUES (:uuid, :uid, :pid, :orig, :stored, :subdir, 'application/pdf', :size, :sha, :cat)"
        );
        $stmt->execute([
            'uuid'   => $uuid,
            'uid'    => $createdBy,
            'pid'    => $patientId,
            'orig'   => $originalName,
            'stored' => $storedFilename,
            'subdir' => $subdir,
            'size'   => strlen($pdfBinary),
            'sha'    => hash('sha256', $pdfBinary),
            'cat'    => $category,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public static function resolveFilePath(array $fileRow): string
    {
        $base = AppConfig::storagePath($fileRow['storage_subdir']);
        return $base . DIRECTORY_SEPARATOR . basename($fileRow['stored_filename']);
    }
}

