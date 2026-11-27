<div class="row g-4">
  <div class="col-lg-5">
    <div class="cc-card">
      <div class="cc-card-header"><h6 class="cc-card-title">Record Consultation Notes</h6></div>
      <form action="/doctor/consultations" method="POST">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label">Patient *</label>
          <select name="patient_id" class="form-select" required>
            <option value="">-- Select Patient --</option>
            <?php foreach ($patients as $p): ?>
              <option value="<?= (int) $p['id'] ?>"><?= e($p['first_name'] . ' ' . $p['last_name']) ?> (<?= e($p['patient_code']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Consultation Date *</label>
          <input type="date" name="consultation_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Patient Concerns *</label>
          <textarea name="patient_concerns" class="form-control" rows="2" required></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label">Clinical Observations *</label>
          <textarea name="clinical_observations" class="form-control" rows="2" required></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label">Doctor's Assessment *</label>
          <textarea name="doctor_assessment" class="form-control" rows="2" required></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label">Recommended Follow-up</label>
          <textarea name="recommended_followup" class="form-control" rows="2"></textarea>
        </div>
        <button type="submit" class="btn btn-cc-primary w-100">Save Consultation Note</button>
      </form>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="cc-card">
      <div class="cc-card-header"><h6 class="cc-card-title">Consultation History</h6></div>
      <?php if (empty($notes)): ?>
        <p class="text-muted small mb-0">No consultation notes recorded.</p>
      <?php else: ?>
        <?php foreach ($notes as $n): ?>
          <div class="border rounded-3 p-3 mb-3">
            <div class="d-flex justify-content-between small mb-2">
              <strong><?= e($n['p_first'] . ' ' . $n['p_last']) ?> (<?= e($n['patient_code']) ?>)</strong>
              <span class="text-muted"><?= e($n['consultation_date']) ?></span>
            </div>
            <div class="small mb-1"><strong>Concerns:</strong> <?= e($n['patient_concerns']) ?></div>
            <div class="small mb-1"><strong>Observations:</strong> <?= e($n['clinical_observations']) ?></div>
            <div class="small mb-1"><strong>Assessment:</strong> <?= e($n['doctor_assessment']) ?></div>
            <?php if ($n['recommended_followup']): ?>
              <div class="small text-muted"><strong>Follow-up:</strong> <?= e($n['recommended_followup']) ?></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

