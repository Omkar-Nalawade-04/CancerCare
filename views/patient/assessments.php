<div class="cc-card">
  <div class="cc-card-header">
    <h6 class="cc-card-title">My AI Cancer Assessments</h6>
    <a href="/patient/assessment/new" class="btn btn-cc-teal btn-sm"><i class="bi bi-plus-lg me-1"></i> New Assessment</a>
  </div>
  <?php if (empty($assessments)): ?>
    <div class="cc-empty-state">
      <i class="bi bi-clipboard2-pulse"></i>
      <p>You have not submitted any medical image assessments yet.</p>
      <a href="/patient/assessment/new" class="btn btn-cc-primary btn-sm">Start Assessment</a>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="cc-table">
        <thead>
          <tr>
            <th>Assessment ID</th>
            <th>Category</th>
            <th>Model Used</th>
            <th>Predicted Class (Experimental)</th>
            <th>Date</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($assessments as $a): ?>
            <tr>
              <td class="fw-semibold"><?= e($a['assessment_code']) ?></td>
              <td><?= e($a['cancer_name']) ?></td>
              <td class="small text-muted"><?= e($a['model_name']) ?></td>
              <td>
                <?php if ($a['predicted_class']): ?>
                  <span class="fw-medium"><?= e($a['predicted_class']) ?></span>
                  <span class="text-muted small">(<?= round(((float) $a['confidence_score']) * 100, 1) ?>%)</span>
                <?php else: ?>
                  <span class="text-muted">—</span>
                <?php endif; ?>
              </td>
              <td><?= e(date('M d, Y', strtotime($a['created_at']))) ?></td>
              <td><span class="cc-badge <?= badge_for_status($a['status']) ?>"><?= e(str_replace('_', ' ', $a['status'])) ?></span></td>
              <td><a href="/patient/assessments/<?= (int) $a['id'] ?>" class="btn btn-cc-outline btn-sm">View Report</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

