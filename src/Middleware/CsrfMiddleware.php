<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

class CsrfMiddleware
{
    public static function token(): string
    {
        Session::start();
        if (!Session::has('_csrf_token')) {
            Session::set('_csrf_token', bin2hex(random_bytes(32)));
        }
        return (string) Session::get('_csrf_token');
    }

    public static function verify(): void
    {
        $method = Request::method();
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }

        $submitted = $_POST['csrf_token']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? (Request::json()['csrf_token'] ?? '');

        $expected = self::token();
        if (!is_string($submitted) || $submitted === '' || !hash_equals($expected, $submitted)) {
            if (Request::isAjax()) {
                Response::json(['success' => false, 'error' => 'Invalid or expired CSRF security token.'], 403);
            }
            Session::flash('error', 'Your session security token expired. Please try again.');
            Response::redirect($_SERVER['HTTP_REFERER'] ?? '/login');
        }
    }
}

