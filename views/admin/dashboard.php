<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="metric-card">
      <div><div class="metric-label">Registered Patients</div><div class="metric-value"><?= $stats['patients'] ?></div></div>
      <div class="metric-icon blue"><i class="bi bi-people"></i></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="metric-card">
      <div><div class="metric-label">Verified Doctors</div><div class="metric-value"><?= $stats['doctors'] ?></div></div>
      <div class="metric-icon teal"><i class="bi bi-person-check"></i></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="metric-card">
      <div><div class="metric-label">Pending Verifications</div><div class="metric-value"><?= $stats['pending_doctors'] ?></div></div>
      <div class="metric-icon warn"><i class="bi bi-shield-exclamation"></i></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="metric-card">
      <div><div class="metric-label">Total AI Assessments</div><div class="metric-value"><?= $stats['assessments'] ?></div></div>
      <div class="metric-icon blue"><i class="bi bi-cpu"></i></div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="cc-card">
      <div class="cc-card-header"><h6 class="cc-card-title">Assessments by Cancer Category</h6></div>
      <canvas id="adminCategoryChart" height="120"></canvas>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="cc-card h-100">
      <div class="cc-card-header"><h6 class="cc-card-title">Quick Governance</h6></div>
      <div class="d-grid gap-2">
        <a href="/admin/doctors?filter=pending" class="btn btn-cc-primary">Review Pending Doctors (<?= $stats['pending_doctors'] ?>)</a>
        <a href="/admin/models" class="btn btn-cc-outline">Manage AI Model Registry</a>
        <a href="/admin/audits" class="btn btn-cc-outline">Inspect Security Audit Logs</a>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const ctx = document.getElementById('adminCategoryChart');
  if (!ctx || typeof Chart === 'undefined') return;
  const labels = <?= json_encode(array_column($categoryChart, 'name')) ?>;
  const counts = <?= json_encode(array_map('intval', array_column($categoryChart, 'total'))) ?>;
  new Chart(ctx, {
    type: 'bar',
    data: {
      labels,
      datasets: [{ label: 'Assessments', data: counts, backgroundColor: '#2878A5', borderRadius: 6 }]
    },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
  });
});
</script>

