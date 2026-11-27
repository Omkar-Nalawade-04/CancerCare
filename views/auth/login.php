<?php
use App\Core\Session;
$activeRole = $activeRole ?? 'patient';
?>
<div class="row justify-content-center">
  <div class="col-md-7 col-lg-5">
    <div class="cc-card p-4 p-md-5">
      <div class="text-center mb-4">
        <h3 class="mb-1">Welcome Back</h3>
        <p class="text-muted small">Select your portal role to sign in to CancerCare AI</p>
      </div>

      <?php if ($msg = Session::getFlash('success')): ?>
        <div class="alert alert-success small"><i class="bi bi-check-circle me-1"></i><?= e($msg) ?></div>
      <?php endif; ?>
      <?php if ($msg = Session::getFlash('warning')): ?>
        <div class="alert alert-warning small"><i class="bi bi-info-circle me-1"></i><?= e($msg) ?></div>
      <?php endif; ?>
      <?php if ($msg = Session::getFlash('error')): ?>
        <div class="alert alert-danger small"><i class="bi bi-exclamation-triangle me-1"></i><?= e($msg) ?></div>
      <?php endif; ?>

      <!-- Role Switcher Tabs -->
      <ul class="nav nav-pills nav-fill mb-4 p-1 bg-light rounded-3" id="roleTabs">
        <li class="nav-item">
          <button type="button" class="nav-link <?= $activeRole === 'patient' ? 'active' : '' ?>" data-role="patient">Patient</button>
        </li>
        <li class="nav-item">
          <button type="button" class="nav-link <?= $activeRole === 'doctor' ? 'active' : '' ?>" data-role="doctor">Doctor</button>
        </li>
        <li class="nav-item">
          <button type="button" class="nav-link <?= $activeRole === 'admin' ? 'active' : '' ?>" data-role="admin">Admin</button>
        </li>
      </ul>

      <form action="/login" method="POST" id="loginForm">
        <?= csrf_field() ?>
        <input type="hidden" name="role" id="loginRoleInput" value="<?= e($activeRole) ?>">

        <div class="mb-3">
          <label for="email" class="form-label">Email Address</label>
          <input type="email" class="form-control" id="email" name="email" required placeholder="name@example.com" autocomplete="email">
        </div>

        <div class="mb-3">
          <div class="d-flex justify-content-between">
            <label for="password" class="form-label">Password</label>
            <a href="/forgot-password" class="small">Forgot password?</a>
          </div>
          <div class="input-group">
            <input type="password" class="form-control" id="password" name="password" required placeholder="Enter your password" autocomplete="current-password">
            <button class="btn btn-outline-secondary toggle-password" type="button" data-target="password" aria-label="Show password">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-cc-primary w-100 py-2 mt-2" id="loginSubmitBtn">
          Sign In as <span id="roleBtnLabel"><?= e(ucfirst($activeRole)) ?></span>
        </button>
      </form>

      <div class="mt-4 pt-3 border-top text-center small text-muted">
        New to CancerCare AI?
        <div class="mt-2 d-flex justify-content-center gap-3">
          <a href="/register/patient">Register as Patient</a>
          <span>&bull;</span>
          <a href="/register/doctor">Register as Doctor</a>
        </div>
      </div>
    </div>
  </div>
</div>

