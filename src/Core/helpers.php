<?php
declare(strict_types=1);

use App\Core\Session;
use App\Middleware\CsrfMiddleware;

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    return CsrfMiddleware::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function current_user(): ?array
{
    return Session::user();
}

function is_active_nav(string $prefix): string
{
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    return str_starts_with($uri, $prefix) ? 'active' : '';
}

function badge_for_status(string $status): string
{
    return match (strtolower($status)) {
        'active', 'verified', 'approved', 'completed', 'published', 'doctor_reviewed' => 'cc-badge-success',
        'pending', 'pending_review', 'queued', 'processing', 'requested' => 'cc-badge-warning',
        'suspended', 'rejected', 'cancelled', 'failed' => 'cc-badge-error',
        default => 'cc-badge-info',
    };
}

