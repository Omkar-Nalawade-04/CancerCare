<div class="cc-card mb-4">
  <div class="cc-card-header"><h6 class="cc-card-title">Assign Patient to Doctor</h6></div>
  <form action="/admin/patients/assign" method="POST" class="row g-3 align-items-end">
    <?= csrf_field() ?>
    <div class="col-md-5">
      <label class="form-label">Patient</label>
      <select name="patient_id" class="form-select" required>
        <?php foreach ($patients as $p): ?>
          <option value="<?= (int) $p['id'] ?>"><?= e($p['first_name'] . ' ' . $p['last_name']) ?> (<?= e($p['patient_code']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-5">
      <label class="form-label">Verified Doctor</label>
      <select name="doctor_id" class="form-select" required>
        <?php foreach ($doctors as $d): ?>
          <option value="<?= (int) $d['id'] ?>">Dr. <?= e($d['first_name'] . ' ' . $d['last_name']) ?> — <?= e($d['specialization']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <button type="submit" class="btn btn-cc-teal w-100">Assign</button>
    </div>
  </form>
</div>

<div class="cc-card">
  <div class="cc-card-header"><h6 class="cc-card-title">Registered Patients</h6></div>
  <div class="table-responsive">
    <table class="cc-table">
      <thead><tr><th>Code</th><th>Name</th><th>Email</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($patients as $p): ?>
          <tr>
            <td class="fw-semibold"><?= e($p['patient_code']) ?></td>
            <td><?= e($p['first_name'] . ' ' . $p['last_name']) ?></td>
            <td><?= e($p['email']) ?></td>
            <td><span class="cc-badge <?= badge_for_status($p['status']) ?>"><?= e(ucfirst($p['status'])) ?></span></td>
            <td>
              <form action="/admin/users/<?= (int) $p['uid'] ?>/status" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="status" value="<?= $p['status'] === 'active' ? 'suspended' : 'active' ?>">
                <button class="btn btn-cc-outline btn-sm" type="submit"><?= $p['status'] === 'active' ? 'Suspend' : 'Reactivate' ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

