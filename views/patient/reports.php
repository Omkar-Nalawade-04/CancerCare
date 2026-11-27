<div class="cc-card">
  <div class="cc-card-header">
    <h6 class="cc-card-title">My Medical Reports &amp; Clinical Documents</h6>
    <a href="/patient/reports/upload" class="btn btn-cc-primary btn-sm"><i class="bi bi-upload me-1"></i> Upload PDF Report</a>
  </div>

  <?php if (empty($reports)): ?>
    <div class="cc-empty-state">
      <i class="bi bi-file-earmark-pdf"></i>
      <p>No medical reports available yet.</p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="cc-table">
        <thead>
          <tr>
            <th>Ref</th>
            <th>Report Title</th>
            <th>Category</th>
            <th>Report Date</th>
            <th>Uploaded / Issued By</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($reports as $rep): ?>
            <tr>
              <td class="small fw-semibold"><?= e($rep['report_code']) ?></td>
              <td>
                <div class="fw-medium"><?= e($rep['report_title']) ?></div>
                <?php if ($rep['doctor_notes']): ?>
                  <div class="small text-muted">Doctor note: <?= e(substr($rep['doctor_notes'], 0, 80)) ?>...</div>
                <?php endif; ?>
              </td>
              <td><?= e($rep['report_category']) ?></td>
              <td><?= e($rep['report_date']) ?></td>
              <td class="small">
                <?= e($rep['up_first'] . ' ' . $rep['up_last']) ?>
                <span class="text-muted">(<?= e(ucfirst($rep['up_role'])) ?>)</span>
              </td>
              <td><span class="cc-badge <?= badge_for_status($rep['status']) ?>"><?= e(str_replace('_', ' ', $rep['status'])) ?></span></td>
              <td class="d-flex gap-2">
                <a href="/documents/<?= e($rep['file_uuid']) ?>" target="_blank" class="btn btn-cc-outline btn-sm"><i class="bi bi-eye"></i> Preview</a>
                <a href="/documents/<?= e($rep['file_uuid']) ?>?download=1" class="btn btn-cc-secondary btn-sm"><i class="bi bi-download"></i></a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

