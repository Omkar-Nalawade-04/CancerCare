<div class="row g-4">
  <div class="col-lg-6">
    <div class="cc-card">
      <div class="cc-card-header">
        <h6 class="cc-card-title">Create Authorized Prescription</h6>
      </div>
      <form action="/doctor/prescriptions" method="POST">
        <?= csrf_field() ?>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Patient *</label>
            <select name="patient_id" class="form-select" required>
              <option value="">-- Select Patient --</option>
              <?php foreach ($patients as $p): ?>
                <option value="<?= (int) $p['id'] ?>"><?= e($p['first_name'] . ' ' . $p['last_name']) ?> (<?= e($p['patient_code']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Date *</label>
            <input type="date" name="prescription_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Follow-up</label>
            <input type="date" name="follow_up_date" class="form-control">
          </div>
        </div>

        <div id="medicineContainer">
          <div class="border rounded-3 p-3 mb-3 bg-light medicine-row">
            <div class="row g-2">
              <div class="col-md-6"><label class="form-label small">Medicine Name *</label><input type="text" name="medicine_name[]" class="form-control form-control-sm" required></div>
              <div class="col-md-6"><label class="form-label small">Dosage *</label><input type="text" name="dosage[]" class="form-control form-control-sm" placeholder="e.g. 500 mg" required></div>
              <div class="col-md-6"><label class="form-label small">Frequency *</label><input type="text" name="frequency[]" class="form-control form-control-sm" placeholder="e.g. Twice daily" required></div>
              <div class="col-md-6"><label class="form-label small">Duration *</label><input type="text" name="duration[]" class="form-control form-control-sm" placeholder="e.g. 14 days" required></div>
              <div class="col-12"><label class="form-label small">Instructions</label><input type="text" name="instructions[]" class="form-control form-control-sm" placeholder="Take after meals"></div>
            </div>
          </div>
        </div>

        <button type="button" id="addMedicineBtn" class="btn btn-cc-outline btn-sm mb-3"><i class="bi bi-plus-circle me-1"></i> Add Another Medicine</button>

        <div class="mb-3">
          <label class="form-label">Additional Clinical Notes</label>
          <textarea name="additional_notes" class="form-control" rows="2"></textarea>
        </div>
        <button type="submit" class="btn btn-cc-teal w-100">Authorize &amp; Generate PDF Prescription</button>
      </form>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="cc-card">
      <div class="cc-card-header"><h6 class="cc-card-title">Issued Prescriptions</h6></div>
      <?php if (empty($prescriptions)): ?>
        <p class="text-muted small mb-0">No prescriptions issued yet.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="cc-table">
            <thead><tr><th>Ref</th><th>Patient</th><th>Date</th><th>PDF</th></tr></thead>
            <tbody>
              <?php foreach ($prescriptions as $rx): ?>
                <tr>
                  <td class="small fw-semibold"><?= e($rx['prescription_code']) ?></td>
                  <td><?= e($rx['p_first'] . ' ' . $rx['p_last']) ?></td>
                  <td><?= e($rx['prescription_date']) ?></td>
                  <td>
                    <?php if ($rx['file_uuid']): ?>
                      <a href="/documents/<?= e($rx['file_uuid']) ?>" target="_blank" class="btn btn-cc-outline btn-sm">PDF</a>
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

<script>
document.getElementById('addMedicineBtn')?.addEventListener('click', () => {
  const container = document.getElementById('medicineContainer');
  const first = container.querySelector('.medicine-row');
  const clone = first.cloneNode(true);
  clone.querySelectorAll('input').forEach(i => i.value = '');
  container.appendChild(clone);
});
</script>

