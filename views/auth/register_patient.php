<?php use App\Core\Session; ?>
<div class="row justify-content-center">
  <div class="col-md-8 col-lg-6">
    <div class="cc-card p-4 p-md-5">
      <div class="mb-4">
        <span class="cc-badge cc-badge-success mb-2">Patient Portal</span>
        <h3 class="mb-1">Create Patient Account</h3>
        <p class="text-muted small">Access guided AI cancer assessments, medical document storage, and doctor consultations.</p>
      </div>

      <?php if ($msg = Session::getFlash('error')): ?>
        <div class="alert alert-danger small"><?= e($msg) ?></div>
      <?php endif; ?>

      <form action="/register/patient" method="POST">
        <?= csrf_field() ?>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">First Name *</label>
            <input type="text" name="first_name" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Last Name *</label>
            <input type="text" name="last_name" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Email Address *</label>
            <input type="email" name="email" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Phone Number</label>
            <input type="tel" name="phone" class="form-control" placeholder="+1-555-0100">
          </div>
          <div class="col-md-6">
            <label class="form-label">Date of Birth</label>
            <input type="date" name="date_of_birth" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="form-label">Gender</label>
            <select name="gender" class="form-select">
              <option value="prefer_not_to_say">Prefer not to say</option>
              <option value="female">Female</option>
              <option value="male">Male</option>
              <option value="other">Other</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Password * (min 8 chars)</label>
            <div class="input-group">
              <input type="password" name="password" id="regPassword" class="form-control" required minlength="8">
              <button class="btn btn-outline-secondary toggle-password" type="button" data-target="regPassword"><i class="bi bi-eye"></i></button>
            </div>
            <div class="progress mt-2" style="height:5px;"><div id="passwordStrengthBar" class="progress-bar" style="width:0%"></div></div>
            <small id="passwordStrengthText" class="text-muted"></small>
          </div>
          <div class="col-md-6">
            <label class="form-label">Confirm Password *</label>
            <input type="password" name="confirm_password" class="form-control" required minlength="8">
          </div>
        </div>

        <button type="submit" class="btn btn-cc-teal w-100 py-2 mt-4">Create Patient Account</button>
      </form>
      <div class="text-center mt-3 small">
        Already have an account? <a href="/login?role=patient">Sign in here</a>
      </div>
    </div>
  </div>
</div>

