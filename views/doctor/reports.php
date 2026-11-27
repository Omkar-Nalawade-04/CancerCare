<div class="cc-card">
  <div class="cc-card-header">
    <h6 class="cc-card-title">Patient Medical Reports</h6>
    <a href="/doctor/reports/new" class="btn btn-cc-primary btn-sm"><i class="bi bi-file-earmark-plus me-1"></i> Publish Report</a>
  </div>
  <?php if (empty($reports)): ?>
    <div class="cc-empty-state"><i class="bi bi-file-earmark-medical"></i><p>No medical reports found for your assigned patients.</p></div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="cc-table">
        <thead><tr><th>Ref</th><th>Patient</th><th>Title</th><th>Category</th><th>Date</th><th>Status</th><th>PDF</th></tr></thead>
        <tbody>
          <?php foreach ($reports as $r): ?>
            <tr>
              <td class="small fw-semibold"><?= e($r['report_code']) ?></td>
              <td><?= e($r['p_first'] . ' ' . $r['p_last']) ?> (<?= e($r['patient_code']) ?>)</td>
              <td><?= e($r['report_title']) ?></td>
              <td><?= e($r['report_category']) ?></td>
              <td><?= e($r['report_date']) ?></td>
              <td><span class="cc-badge <?= badge_for_status($r['status']) ?>"><?= e(str_replace('_', ' ', $r['status'])) ?></span></td>
              <td><a href="/documents/<?= e($r['file_uuid']) ?>" target="_blank" class="btn btn-cc-outline btn-sm">View PDF</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

