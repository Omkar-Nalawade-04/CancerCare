<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;

class NotificationController
{
    public function index(): void
    {
        $user = Session::user();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = :uid ORDER BY created_at DESC LIMIT 50");
        $stmt->execute(['uid' => $user['id']]);

        View::render('shared/notifications', [
            'pageTitle'     => 'Notifications — CancerCare AI',
            'headerTitle'   => 'Notifications',
            'breadcrumb'    => ['Portal', 'Notifications'],
            'notifications' => $stmt->fetchAll(),
        ], 'portal');
    }

    public function markAllRead(): void
    {
        $user = Session::user();
        $pdo = Database::getConnection();
        $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = :uid")->execute(['uid' => $user['id']]);
        Session::flash('success', 'All notifications marked as read.');
        Response::redirect('/notifications');
    }
}

