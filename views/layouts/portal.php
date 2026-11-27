<?php
use App\Core\Session;
use App\Services\NotificationService;

$user = Session::user();
$role = $user['role'] ?? 'patient';
$unread = $user ? NotificationService::unreadCount((int) $user['id']) : 0;
$recentNotifications = $user ? NotificationService::recentForUser((int) $user['id'], 5) : [];

$navItems = match ($role) {
    'doctor' => [
        ['Dashboard', 'bi-speedometer2', '/doctor/dashboard'],
        ['My Profile', 'bi-person-badge', '/doctor/profile'],
        ['My Patients', 'bi-people', '/doctor/patients'],
        ['AI Assessment Results', 'bi-cpu', '/doctor/assessments'],
        ['Medical Reports', 'bi-file-earmark-medical', '/doctor/reports'],
        ['Create Medical Report', 'bi-file-earmark-plus', '/doctor/reports/new'],
        ['Prescriptions', 'bi-capsule', '/doctor/prescriptions'],
        ['Consultation Notes', 'bi-journal-medical', '/doctor/consultations'],
        ['Appointments', 'bi-calendar2-check', '/doctor/appointments'],
        ['Notifications', 'bi-bell', '/notifications'],
    ],
    'admin' => [
        ['Dashboard', 'bi-speedometer2', '/admin/dashboard'],
        ['Manage Patients', 'bi-people', '/admin/patients'],
        ['Manage Doctors', 'bi-person-vcard', '/admin/doctors'],
        ['Doctor Verification', 'bi-shield-check', '/admin/doctors?filter=pending'],
        ['Appointments', 'bi-calendar2-week', '/admin/appointments'],
        ['Cancer Categories', 'bi-grid', '/admin/categories'],
        ['AI Model Management', 'bi-cpu', '/admin/models'],
        ['Dataset Management', 'bi-database', '/admin/datasets'],
        ['Assessment Records', 'bi-clipboard2-pulse', '/admin/assessments'],
        ['Audit Logs', 'bi-shield-lock', '/admin/audits'],
    ],
    default => [
        ['Dashboard', 'bi-speedometer2', '/patient/dashboard'],
        ['My Profile', 'bi-person-circle', '/patient/profile'],
        ['Cancer Assessment', 'bi-activity', '/patient/assessment/new'],
        ['Upload Medical Report', 'bi-file-earmark-arrow-up', '/patient/reports/upload'],
        ['My Assessments', 'bi-clipboard2-pulse', '/patient/assessments'],
        ['My Medical Reports', 'bi-file-earmark-medical', '/patient/reports'],
        ['My Prescriptions', 'bi-capsule', '/patient/prescriptions'],
        ['My Appointments', 'bi-calendar2-check', '/patient/appointments'],
        ['Medical History', 'bi-clock-history', '/patient/history'],
        ['Notifications', 'bi-bell', '/notifications'],
    ],
};
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle ?? 'Portal — CancerCare AI') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="/assets/css/design-system.css" rel="stylesheet">
  <link href="/assets/css/dashboard.css" rel="stylesheet">
</head>
<body>
<div class="portal-wrapper">
  <aside class="portal-sidebar" id="portalSidebar">
    <div class="sidebar-brand">
      <div>
        <div class="sidebar-brand-text">CancerCare <span>AI</span></div>
        <span class="sidebar-role-pill"><?= e(ucfirst($role)) ?> Portal</span>
      </div>
    </div>
    <nav class="sidebar-nav">
      <div class="sidebar-section-label">Navigation</div>
      <?php foreach ($navItems as [$label, $icon, $url]): ?>
        <a href="<?= e($url) ?>" class="sidebar-link <?= is_active_nav(strtok($url, '?')) ?>">
          <i class="bi <?= e($icon) ?>"></i>
          <span><?= e($label) ?></span>
          <?php if ($label === 'Notifications' && $unread > 0): ?>
            <span class="badge bg-danger ms-auto rounded-pill"><?= $unread ?></span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-footer">
      <form action="/logout" method="POST">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-outline-light btn-sm w-100 d-flex align-items-center justify-content-center gap-2">
          <i class="bi bi-box-arrow-right"></i> Logout
        </button>
      </form>
    </div>
  </aside>

  <div class="portal-main">
    <header class="portal-topbar">
      <div class="d-flex align-items-center gap-3">
        <button class="btn btn-cc-outline btn-sm d-lg-none" id="sidebarToggle" type="button">
          <i class="bi bi-list"></i>
        </button>
        <div>
          <h5 class="mb-0 fw-semibold"><?= e($headerTitle ?? 'Dashboard') ?></h5>
          <?php if (!empty($breadcrumb)): ?>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small text-muted">
              <?php foreach ($breadcrumb as $crumb): ?>
                <li class="breadcrumb-item"><?= e($crumb) ?></li>
              <?php endforeach; ?>
            </ol></nav>
          <?php endif; ?>
        </div>
      </div>

      <div class="d-flex align-items-center gap-3">
        <div class="dropdown">
          <button class="btn btn-cc-outline btn-sm position-relative" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="bi bi-bell"></i>
            <?php if ($unread > 0): ?>
              <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= $unread ?></span>
            <?php endif; ?>
          </button>
          <div class="dropdown-menu dropdown-menu-end shadow-sm p-0" style="width: 320px;">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
              <strong class="small">Notifications</strong>
              <a href="/notifications" class="small">View all</a>
            </div>
            <?php if (empty($recentNotifications)): ?>
              <div class="p-3 text-center text-muted small">No recent notifications</div>
            <?php else: ?>
              <?php foreach ($recentNotifications as $n): ?>
                <a href="<?= e($n['link_url'] ?? '/notifications') ?>" class="dropdown-item p-3 border-bottom text-wrap">
                  <div class="small fw-semibold"><?= e($n['title']) ?></div>
                  <div class="small text-muted"><?= e($n['message']) ?></div>
                </a>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

        <div class="d-flex align-items-center gap-2">
          <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold" style="width:36px;height:36px;background:var(--cc-navy)!important;">
            <?= e(strtoupper(substr($user['first_name'] ?? 'U', 0, 1) . substr($user['last_name'] ?? '', 0, 1))) ?>
          </div>
          <div class="d-none d-md-block">
            <div class="small fw-semibold lh-1"><?= e(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?></div>
            <div class="text-muted" style="font-size:0.75rem;"><?= e(ucfirst($role)) ?></div>
          </div>
        </div>
      </div>
    </header>

    <main class="portal-content">
      <?php if ($msg = Session::getFlash('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="bi bi-check-circle-fill me-2"></i><?= e($msg) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
      <?php if ($msg = Session::getFlash('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($msg) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
      <?php if ($msg = Session::getFlash('warning')): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
          <i class="bi bi-info-circle-fill me-2"></i><?= e($msg) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <?= $content ?>
    </main>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>

