<div class="cc-card" style="max-width:820px;">
  <div class="cc-card-header">
    <h6 class="cc-card-title">Patient Profile &amp; Medical Baseline</h6>
    <span class="cc-badge cc-badge-info"><?= e($patient['patient_code']) ?></span>
  </div>
  <form action="/patient/profile" method="POST">
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Full Name</label>
        <input type="text" class="form-control" value="<?= e($patient['first_name'] . ' ' . $patient['last_name']) ?>" disabled>
      </div>
      <div class="col-md-6">
        <label class="form-label">Email</label>
        <input type="email" class="form-control" value="<?= e($patient['email']) ?>" disabled>
      </div>
      <div class="col-md-4">
        <label class="form-label">Date of Birth</label>
        <input type="date" name="date_of_birth" class="form-control" value="<?= e($patient['date_of_birth']) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Gender</label>
        <select name="gender" class="form-select">
          <?php foreach (['prefer_not_to_say' => 'Prefer not to say', 'female' => 'Female', 'male' => 'Male', 'other' => 'Other'] as $k => $v): ?>
            <option value="<?= $k ?>" <?= $patient['gender'] === $k ? 'selected' : '' ?>><?= $v ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Blood Group</label>
        <input type="text" name="blood_group" class="form-control" value="<?= e($patient['blood_group']) ?>" placeholder="e.g. O+">
      </div>
      <div class="col-md-3">
        <label class="form-label">Height (cm)</label>
        <input type="number" step="0.1" name="height_cm" class="form-control" value="<?= e((string) ($patient['height_cm'] ?? '')) ?>" placeholder="e.g. 175.0">
      </div>
      <div class="col-md-3">
        <label class="form-label">Weight (kg)</label>
        <input type="number" step="0.1" name="weight_kg" class="form-control" value="<?= e((string) ($patient['weight_kg'] ?? '')) ?>" placeholder="e.g. 72.5">
      </div>
      <div class="col-md-3">
        <label class="form-label">Blood Sugar</label>
        <input type="text" name="blood_sugar" class="form-control" value="<?= e((string) ($patient['blood_sugar'] ?? '')) ?>" placeholder="e.g. 96 mg/dL (Fasting)">
      </div>
      <div class="col-md-3">
        <label class="form-label">Blood Pressure</label>
        <input type="text" name="blood_pressure" class="form-control" value="<?= e((string) ($patient['blood_pressure'] ?? '')) ?>" placeholder="e.g. 120/80 mmHg">
      </div>
      <div class="col-md-6">
        <label class="form-label">Known Allergies</label>
        <textarea name="allergies" class="form-control" rows="2"><?= e($patient['allergies']) ?></textarea>
      </div>
      <div class="col-md-6">
        <label class="form-label">Chronic Conditions</label>
        <textarea name="chronic_conditions" class="form-control" rows="2"><?= e($patient['chronic_conditions']) ?></textarea>
      </div>
      <div class="col-md-6">
        <label class="form-label">Emergency Contact Name</label>
        <input type="text" name="emergency_contact_name" class="form-control" value="<?= e($patient['emergency_contact_name']) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Emergency Contact Phone</label>
        <input type="text" name="emergency_contact_phone" class="form-control" value="<?= e($patient['emergency_contact_phone']) ?>">
      </div>
      <div class="col-12">
        <label class="form-label">Residential Address</label>
        <textarea name="address" class="form-control" rows="2"><?= e($patient['address']) ?></textarea>
      </div>
    </div>
    <button type="submit" class="btn btn-cc-primary mt-4">Save Profile Changes</button>
  </form>
</div>

