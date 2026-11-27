<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

class AuthMiddleware
{
    public static function requireAuth(?array $allowedRoles = null): callable
    {
        return static function () use ($allowedRoles): void {
            $user = Session::user();
            if (!$user) {
                if (Request::isAjax()) {
                    Response::json(['success' => false, 'error' => 'Authentication required.'], 401);
                }
                Session::flash('error', 'Please sign in to continue.');
                Response::redirect('/login');
            }

            if (($user['status'] ?? '') !== 'active') {
                Session::destroy();
                if (Request::isAjax()) {
                    Response::json(['success' => false, 'error' => 'Account is not active.'], 403);
                }
                Response::redirect('/login?error=account_inactive');
            }

            if ($allowedRoles !== null && !in_array($user['role'] ?? '', $allowedRoles, true)) {
                Response::error(403, 'You do not have permission to access this resource.');
            }
        };
    }
}

