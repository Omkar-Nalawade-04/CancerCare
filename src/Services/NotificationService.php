<?php
declare(strict_types=1);

namespace App\Services;

use App\Config\Database;

class NotificationService
{
    public static function send(int $userId, string $title, string $message, string $category = 'system', ?string $linkUrl = null): void
    {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare(
                "INSERT INTO notifications (user_id, title, message, category, link_url)
                 VALUES (:uid, :title, :msg, :cat, :link)"
            );
            $stmt->execute([
                'uid'   => $userId,
                'title' => substr($title, 0, 180),
                'msg'   => $message,
                'cat'   => $category,
                'link'  => $linkUrl,
            ]);
        } catch (\Throwable $e) {
            error_log('NotificationService error: ' . $e->getMessage());
        }
    }

    public static function unreadCount(int $userId): int
    {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0");
            $stmt->execute(['uid' => $userId]);
            return (int) $stmt->fetchColumn();
        } catch (\Throwable) {
            return 0;
        }
    }

    public static function recentForUser(int $userId, int $limit = 10): array
    {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = :uid ORDER BY created_at DESC LIMIT :lim");
            $stmt->bindValue(':uid', $userId, \PDO::PARAM_INT);
            $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }
}

