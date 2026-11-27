<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="metric-card">
      <div>
        <div class="metric-label">Profile Completion</div>
        <div class="metric-value"><?= $completion ?>%</div>
      </div>
      <div class="metric-icon teal"><i class="bi bi-person-check"></i></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="metric-card">
      <div>
        <div class="metric-label">Total Assessments</div>
        <div class="metric-value"><?= $totalAssessments ?></div>
      </div>
      <div class="metric-icon blue"><i class="bi bi-cpu"></i></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="metric-card">
      <div>
        <div class="metric-label">Pending Doctor Reviews</div>
        <div class="metric-value"><?= $pendingReviews ?></div>
      </div>
      <div class="metric-icon warn"><i class="bi bi-hourglass-split"></i></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="metric-card">
      <div>
        <div class="metric-label">Upcoming Appointments</div>
        <div class="metric-value"><?= $upcomingAppts ?></div>
      </div>
      <div class="metric-icon blue"><i class="bi bi-calendar2-check"></i></div>
    </div>
  </div>
</div>

<div class="cc-disclaimer-banner is-experimental mb-4">
  <strong>Academic Research Notice:</strong> AI image assessments provided on this platform are strictly experimental. Please request a verified doctor's clinical review for all uploaded scans.
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="cc-card h-100">
      <div class="cc-card-header">
        <h6 class="cc-card-title">Latest Medical Reports</h6>
        <a href="/patient/reports/upload" class="btn btn-cc-outline btn-sm"><i class="bi bi-upload me-1"></i> Upload PDF</a>
      </div>
      <?php if (empty($latestReports)): ?>
        <div class="cc-empty-state py-4">
          <i class="bi bi-file-earmark-medical"></i>
          <p class="mb-2">No medical reports uploaded yet.</p>
          <a href="/patient/reports/upload" class="btn btn-cc-primary btn-sm">Upload First Report</a>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="cc-table">
            <thead><tr><th>Title</th><th>Category</th><th>Date</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($latestReports as $rep): ?>
                <tr>
                  <td class="fw-medium"><?= e($rep['report_title']) ?></td>
                  <td class="text-muted"><?= e($rep['report_category']) ?></td>
                  <td><?= e($rep['report_date']) ?></td>
                  <td><span class="cc-badge <?= badge_for_status($rep['status']) ?>"><?= e(str_replace('_', ' ', $rep['status'])) ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="cc-card mb-4">
      <div class="cc-card-header">
        <h6 class="cc-card-title">Quick Actions</h6>
      </div>
      <div class="d-grid gap-2">
        <a href="/patient/assessment/new" class="btn btn-cc-teal"><i class="bi bi-plus-circle me-2"></i>Start New Cancer Assessment</a>
        <a href="/patient/appointments" class="btn btn-cc-outline"><i class="bi bi-calendar-plus me-2"></i>Book Doctor Appointment</a>
        <a href="/patient/prescriptions" class="btn btn-cc-outline"><i class="bi bi-capsule me-2"></i>View My Prescriptions</a>
      </div>
    </div>

    <div class="cc-card">
      <div class="cc-card-header">
        <h6 class="cc-card-title">Recent Activity</h6>
      </div>
      <?php if (empty($recentActivity)): ?>
        <p class="text-muted small mb-0">No recent medical activity recorded.</p>
      <?php else: ?>
        <ul class="list-unstyled mb-0">
          <?php foreach ($recentActivity as $act): ?>
            <li class="py-2 border-bottom small">
              <div class="fw-semibold"><?= e($act['title']) ?></div>
              <div class="text-muted"><?= e($act['record_date']) ?> &bull; <?= e(ucfirst($act['record_type'])) ?></div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</div>

