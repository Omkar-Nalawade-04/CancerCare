<div class="cc-card">
  <div class="cc-card-header"><h6 class="cc-card-title">AI Assessment Reviews</h6></div>
  <?php if (empty($assessments)): ?>
    <div class="cc-empty-state"><i class="bi bi-cpu"></i><p>No assessments assigned for review.</p></div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="cc-table">
        <thead><tr><th>Ref</th><th>Patient</th><th>Category</th><th>Experimental Prediction</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($assessments as $a): ?>
            <tr>
              <td class="fw-semibold"><?= e($a['assessment_code']) ?></td>
              <td><?= e($a['first_name'] . ' ' . $a['last_name']) ?> (<?= e($a['patient_code']) ?>)</td>
              <td><?= e($a['cancer_name']) ?></td>
              <td class="small"><?= e($a['predicted_class'] ?? '—') ?> (<?= round(((float) ($a['confidence_score'] ?? 0)) * 100, 1) ?>%)</td>
              <td><span class="cc-badge <?= badge_for_status($a['status']) ?>"><?= e(str_replace('_', ' ', $a['status'])) ?></span></td>
              <td><a href="/doctor/assessments/review/<?= (int) $a['id'] ?>" class="btn btn-cc-primary btn-sm">Open Review</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

