<?php
declare(strict_types=1);

namespace App\Core;

class Response
{
    public static function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }

    public static function error(int $code, string $message): never
    {
        http_response_code($code);
        if (Request::isAjax()) {
            self::json(['success' => false, 'error' => $message], $code);
        }
        echo "<!doctype html><html><head><title>Error $code</title><link rel='stylesheet' href='/assets/css/design-system.css'></head><body class='p-5'><div class='cc-card' style='max-width:560px;margin:3rem auto;'><h3>Error $code</h3><p>" . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . "</p><a href='/' class='btn btn-cc-primary'>Return Home</a></div></body></html>";
        exit;
    }
}

