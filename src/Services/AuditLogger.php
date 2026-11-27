<?php
declare(strict_types=1);

namespace App\Services;

use App\Config\Database;
use App\Core\Request;
use App\Core\Session;

class AuditLogger
{
    public static function log(string $action, ?string $entityType = null, ?int $entityId = null, array $details = [], ?int $userId = null): void
    {
        $uid = $userId ?? (Session::user()['id'] ?? null);
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare(
                "INSERT INTO audit_logs (user_id, action, entity_type, entity_id, ip_address, user_agent, details_json)
                 VALUES (:user_id, :action, :entity_type, :entity_id, :ip, :ua, :details)"
            );
            $stmt->execute([
                'user_id'     => $uid,
                'action'      => $action,
                'entity_type' => $entityType,
                'entity_id'   => $entityId,
                'ip'          => Request::ip(),
                'ua'          => Request::userAgent(),
                'details'     => !empty($details) ? json_encode($details) : null,
            ]);
        } catch (\Throwable $e) {
            error_log('AuditLogger failed: ' . $e->getMessage());
        }
    }
}

