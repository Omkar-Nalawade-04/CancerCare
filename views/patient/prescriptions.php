<div class="cc-card">
  <div class="cc-card-header">
    <h6 class="cc-card-title">My Authorized Prescriptions</h6>
  </div>
  <?php if (empty($prescriptions)): ?>
    <div class="cc-empty-state">
      <i class="bi bi-capsule"></i>
      <p>No prescriptions have been issued by your doctors yet.</p>
    </div>
  <?php else: ?>
    <div class="row g-4">
      <?php foreach ($prescriptions as $rx): ?>
        <div class="col-lg-6">
          <div class="border rounded-3 p-4 h-100 bg-white">
            <div class="d-flex justify-content-between align-items-start mb-3">
              <div>
                <div class="fw-bold text-primary" style="color:var(--cc-navy)!important;"><?= e($rx['prescription_code']) ?></div>
                <div class="small text-muted">Dr. <?= e($rx['doc_first'] . ' ' . $rx['doc_last']) ?> (<?= e($rx['specialization']) ?>)</div>
              </div>
              <span class="cc-badge <?= badge_for_status($rx['status']) ?>"><?= e(ucfirst($rx['status'])) ?></span>
            </div>
            <div class="small mb-3">
              <strong>Date:</strong> <?= e($rx['prescription_date']) ?>
              <?php if ($rx['follow_up_date']): ?>
                &nbsp;|&nbsp; <strong>Follow-up:</strong> <?= e($rx['follow_up_date']) ?>
              <?php endif; ?>
            </div>
            <table class="table table-sm table-bordered small mb-3">
              <thead class="table-light">
                <tr><th>Medicine</th><th>Dosage</th><th>Frequency</th><th>Duration</th></tr>
              </thead>
              <tbody>
                <?php foreach ($rx['items'] as $item): ?>
                  <tr>
                    <td class="fw-medium"><?= e($item['medicine_name']) ?></td>
                    <td><?= e($item['dosage']) ?></td>
                    <td><?= e($item['frequency']) ?></td>
                    <td><?= e($item['duration']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php if ($rx['additional_notes']): ?>
              <p class="small text-muted mb-3"><strong>Doctor Notes:</strong> <?= e($rx['additional_notes']) ?></p>
            <?php endif; ?>
            <?php if ($rx['file_uuid']): ?>
              <a href="/documents/<?= e($rx['file_uuid']) ?>?download=1" class="btn btn-cc-primary btn-sm">
                <i class="bi bi-file-earmark-pdf me-1"></i> Download Official PDF
              </a>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

