<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Config\AppConfig;
use App\Config\Database;

class RateLimiter
{
    public static function isLockedOut(string $email, string $ip): bool
    {
        $maxAttempts = (int) AppConfig::get('LOGIN_MAX_ATTEMPTS', 5);
        $lockMinutes = (int) AppConfig::get('LOGIN_LOCKOUT_MINUTES', 15);

        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare(
                "SELECT COUNT(*) FROM login_attempts
                 WHERE (email = :email OR ip_address = :ip)
                   AND was_successful = 0
                   AND attempted_at >= DATE_SUB(NOW(), INTERVAL :mins MINUTE)"
            );
            $stmt->execute([
                'email' => strtolower($email),
                'ip'    => $ip,
                'mins'  => $lockMinutes,
            ]);
            return ((int) $stmt->fetchColumn()) >= $maxAttempts;
        } catch (\Throwable) {
            return false;
        }
    }

    public static function recordAttempt(string $email, string $ip, bool $success): void
    {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare(
                "INSERT INTO login_attempts (email, ip_address, was_successful) VALUES (:email, :ip, :success)"
            );
            $stmt->execute([
                'email'   => strtolower($email),
                'ip'      => $ip,
                'success' => $success ? 1 : 0,
            ]);
        } catch (\Throwable) {
            // Do not crash login if audit table is temporarily unavailable
        }
    }
}

