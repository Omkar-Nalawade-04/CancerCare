<div class="cc-card" style="max-width:780px;">
  <div class="cc-card-header">
    <h6 class="cc-card-title">Doctor Credentials &amp; Profile</h6>
    <span class="cc-badge cc-badge-success"><i class="bi bi-patch-check-fill"></i> <?= e(ucfirst($doctor['verification_status'])) ?></span>
  </div>
  <form action="/doctor/profile" method="POST">
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Full Name</label>
        <input type="text" class="form-control" value="Dr. <?= e($doctor['first_name'] . ' ' . $doctor['last_name']) ?>" disabled>
      </div>
      <div class="col-md-6">
        <label class="form-label">Medical License Number</label>
        <input type="text" class="form-control" value="<?= e($doctor['medical_license_number']) ?>" disabled>
      </div>
      <div class="col-md-6">
        <label class="form-label">Specialization</label>
        <input type="text" class="form-control" value="<?= e($doctor['specialization']) ?>" disabled>
      </div>
      <div class="col-md-6">
        <label class="form-label">Hospital Affiliation</label>
        <input type="text" name="hospital_affiliation" class="form-control" value="<?= e($doctor['hospital_affiliation']) ?>">
      </div>
      <div class="col-12">
        <label class="form-label">Consultation Hours</label>
        <input type="text" name="consultation_hours" class="form-control" value="<?= e($doctor['consultation_hours']) ?>" placeholder="e.g. Mon-Fri 09:00 AM - 04:00 PM">
      </div>
      <div class="col-12">
        <label class="form-label">Clinical Biography</label>
        <textarea name="biography" class="form-control" rows="3"><?= e($doctor['biography']) ?></textarea>
      </div>
    </div>
    <button type="submit" class="btn btn-cc-primary mt-4">Update Profile</button>
  </form>
</div>

