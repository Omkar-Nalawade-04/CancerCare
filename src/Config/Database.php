<?php
declare(strict_types=1);

namespace App\Config;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $host = AppConfig::get('MYSQLHOST', AppConfig::get('DB_HOST', '127.0.0.1'));
        $port = AppConfig::get('MYSQLPORT', AppConfig::get('DB_PORT', '3306'));
        $db   = AppConfig::get('MYSQLDATABASE', AppConfig::get('DB_DATABASE', 'cancercare_ai'));
        $user = AppConfig::get('MYSQLUSER', AppConfig::get('DB_USERNAME', 'root'));
        $pass = AppConfig::get('MYSQLPASSWORD', AppConfig::get('DB_PASSWORD', ''));

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $db);

        try {
            self::$instance = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            error_log('Database connection error: ' . $e->getMessage());
            throw new \RuntimeException('Database service is currently unavailable. Please check configuration.');
        }

        return self::$instance;
    }
}

