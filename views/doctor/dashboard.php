<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="metric-card">
      <div><div class="metric-label">Assigned Patients</div><div class="metric-value"><?= $totalPatients ?></div></div>
      <div class="metric-icon blue"><i class="bi bi-people"></i></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="metric-card">
      <div><div class="metric-label">Today's Appointments</div><div class="metric-value"><?= $todayAppts ?></div></div>
      <div class="metric-icon teal"><i class="bi bi-calendar2-check"></i></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="metric-card">
      <div><div class="metric-label">Pending AI Reviews</div><div class="metric-value"><?= $pendingReview ?></div></div>
      <div class="metric-icon warn"><i class="bi bi-hourglass-split"></i></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="metric-card">
      <div><div class="metric-label">Completed Consultations</div><div class="metric-value"><?= $completedCons ?></div></div>
      <div class="metric-icon teal"><i class="bi bi-check2-circle"></i></div>
    </div>
  </div>
</div>

<div class="cc-card">
  <div class="cc-card-header">
    <h6 class="cc-card-title">Recent Patient AI Assessments Assigned to You</h6>
    <a href="/doctor/assessments" class="btn btn-cc-outline btn-sm">View All</a>
  </div>
  <?php if (empty($recentAssessments)): ?>
    <div class="cc-empty-state py-4"><i class="bi bi-cpu"></i><p>No AI assessments currently awaiting your review.</p></div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="cc-table">
        <thead><tr><th>Ref</th><th>Patient</th><th>Category</th><th>Experimental AI Output</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($recentAssessments as $a): ?>
            <tr>
              <td class="fw-semibold"><?= e($a['assessment_code']) ?></td>
              <td><?= e($a['first_name'] . ' ' . $a['last_name']) ?></td>
              <td><?= e($a['cancer_name']) ?></td>
              <td class="small"><?= e($a['predicted_class'] ?? '—') ?> (<?= round(((float) ($a['confidence_score'] ?? 0)) * 100, 1) ?>%)</td>
              <td><span class="cc-badge <?= badge_for_status($a['status']) ?>"><?= e(str_replace('_', ' ', $a['status'])) ?></span></td>
              <td><a href="/doctor/assessments/review/<?= (int) $a['id'] ?>" class="btn btn-cc-primary btn-sm">Review</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

