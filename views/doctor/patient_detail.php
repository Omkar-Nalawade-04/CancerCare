<div class="row g-4">
  <div class="col-lg-4">
    <div class="cc-card mb-4">
      <div class="cc-card-header"><h6 class="cc-card-title">Patient Overview</h6></div>
      <div class="small">
        <p class="mb-1"><strong>Code:</strong> <?= e($patient['patient_code']) ?></p>
        <p class="mb-1"><strong>DOB:</strong> <?= e($patient['date_of_birth'] ?: 'Not specified') ?></p>
        <p class="mb-1"><strong>Blood Group:</strong> <?= e($patient['blood_group'] ?: 'Not specified') ?></p>
        <p class="mb-1"><strong>Allergies:</strong> <?= e($patient['allergies'] ?: 'None reported') ?></p>
        <p class="mb-0"><strong>Chronic Conditions:</strong> <?= e($patient['chronic_conditions'] ?: 'None reported') ?></p>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="cc-card mb-4">
      <div class="cc-card-header"><h6 class="cc-card-title">Assessments</h6></div>
      <?php if (empty($assessments)): ?>
        <p class="text-muted small mb-0">No assessments.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="cc-table">
            <thead><tr><th>Ref</th><th>Category</th><th>AI Output (Exp.)</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($assessments as $a): ?>
                <tr>
                  <td class="small fw-semibold"><?= e($a['assessment_code']) ?></td>
                  <td><?= e($a['cancer_name']) ?></td>
                  <td class="small"><?= e($a['predicted_class'] ?? '—') ?></td>
                  <td><span class="cc-badge <?= badge_for_status($a['status']) ?>"><?= e(str_replace('_', ' ', $a['status'])) ?></span></td>
                  <td><a href="/doctor/assessments/review/<?= (int) $a['id'] ?>" class="btn btn-cc-outline btn-sm">Review</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <div class="cc-card">
      <div class="cc-card-header"><h6 class="cc-card-title">Medical Reports &amp; Consultation Notes</h6></div>
      <h6 class="small text-muted text-uppercase">Reports</h6>
      <?php foreach ($reports as $r): ?>
        <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
          <span><?= e($r['report_title']) ?> (<?= e($r['report_date']) ?>)</span>
          <a href="/documents/<?= e($r['file_uuid']) ?>" target="_blank" class="btn btn-cc-outline btn-sm">Open PDF</a>
        </div>
      <?php endforeach; ?>
      <?php if (empty($reports)): ?><p class="small text-muted">No reports.</p><?php endif; ?>

      <h6 class="small text-muted text-uppercase mt-3">Consultation Notes</h6>
      <?php foreach ($notes as $n): ?>
        <div class="p-2 bg-light rounded small mb-2">
          <strong><?= e($n['consultation_date']) ?>:</strong> <?= e($n['doctor_assessment']) ?>
        </div>
      <?php endforeach; ?>
      <?php if (empty($notes)): ?><p class="small text-muted mb-0">No consultation notes.</p><?php endif; ?>
    </div>
  </div>
</div>

