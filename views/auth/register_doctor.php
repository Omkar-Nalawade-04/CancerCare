<?php use App\Core\Session; ?>
<div class="row justify-content-center">
  <div class="col-md-9 col-lg-7">
    <div class="cc-card p-4 p-md-5">
      <div class="mb-4">
        <span class="cc-badge cc-badge-info mb-2">Specialist Registration</span>
        <h3 class="mb-1">Doctor Account Application</h3>
        <p class="text-muted small">Doctor accounts require medical license verification by a system administrator before activation.</p>
      </div>

      <?php if ($msg = Session::getFlash('error')): ?>
        <div class="alert alert-danger small"><?= e($msg) ?></div>
      <?php endif; ?>

      <form action="/register/doctor" method="POST">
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
            <label class="form-label">Official Email *</label>
            <input type="email" name="email" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Contact Phone</label>
            <input type="tel" name="phone" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="form-label">Medical License Number *</label>
            <input type="text" name="medical_license_number" class="form-control" required placeholder="e.g. MED-LIC-12345">
          </div>
          <div class="col-md-6">
            <label class="form-label">Specialization *</label>
            <input type="text" name="specialization" class="form-control" required placeholder="e.g. Dermatologic Oncology">
          </div>
          <div class="col-md-8">
            <label class="form-label">Hospital / Clinic Affiliation</label>
            <input type="text" name="hospital_affiliation" class="form-control">
          </div>
          <div class="col-md-4">
            <label class="form-label">Years of Experience</label>
            <input type="number" name="years_of_experience" class="form-control" min="0" value="1">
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

        <button type="submit" class="btn btn-cc-primary w-100 py-2 mt-4">Submit Doctor Application</button>
      </form>
      <div class="text-center mt-3 small">
        Already verified? <a href="/login?role=doctor">Doctor Sign In</a>
      </div>
    </div>
  </div>
</div>

