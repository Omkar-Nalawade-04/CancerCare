<div class="row g-4">
  <div class="col-lg-5">
    <div class="cc-card">
      <div class="cc-card-header">
        <h6 class="cc-card-title">Request New Appointment</h6>
      </div>
      <form action="/appointments" method="POST">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label">Select Verified Specialist *</label>
          <select name="doctor_id" class="form-select" required>
            <option value="">-- Choose Doctor --</option>
            <?php foreach ($doctors as $doc): ?>
              <option value="<?= (int) $doc['id'] ?>">
                Dr. <?= e($doc['first_name'] . ' ' . $doc['last_name']) ?> — <?= e($doc['specialization']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label">Preferred Date *</label>
            <input type="date" name="appointment_date" class="form-control" min="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="col-6">
            <label class="form-label">Preferred Time *</label>
            <input type="time" name="appointment_time" class="form-control" required>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Reason for Consultation *</label>
          <textarea name="reason" class="form-control" rows="3" required placeholder="Briefly describe your consultation reason..."></textarea>
        </div>
        <button type="submit" class="btn btn-cc-teal w-100">Request Appointment</button>
      </form>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="cc-card">
      <div class="cc-card-header">
        <h6 class="cc-card-title">My Appointments</h6>
      </div>
      <?php if (empty($appointments)): ?>
        <div class="cc-empty-state py-4">
          <i class="bi bi-calendar2-x"></i>
          <p>No appointments scheduled.</p>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="cc-table">
            <thead><tr><th>Ref</th><th>Doctor</th><th>Date &amp; Time</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($appointments as $apt): ?>
                <tr>
                  <td class="small fw-semibold"><?= e($apt['appointment_code']) ?></td>
                  <td>
                    <div class="fw-medium">Dr. <?= e($apt['doc_first'] . ' ' . $apt['doc_last']) ?></div>
                    <div class="small text-muted"><?= e($apt['specialization']) ?></div>
                  </td>
                  <td class="small"><?= e($apt['appointment_date']) ?><br><?= e(substr($apt['appointment_time'], 0, 5)) ?></td>
                  <td><span class="cc-badge <?= badge_for_status($apt['status']) ?>"><?= e(ucfirst($apt['status'])) ?></span></td>
                  <td>
                    <?php if (in_array($apt['status'], ['requested', 'approved'], true)): ?>
                      <form action="/appointments/<?= (int) $apt['id'] ?>/cancel" method="POST" class="d-inline">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-danger btn-sm">Cancel</button>
                      </form>
                    <?php else: ?>
                      <span class="text-muted small">—</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

