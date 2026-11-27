<div class="cc-card">
  <div class="cc-card-header">
    <h6 class="cc-card-title">My Assigned Patients</h6>
  </div>
  <?php if (empty($patients)): ?>
    <div class="cc-empty-state"><i class="bi bi-people"></i><p>No patients assigned to you yet.</p></div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="cc-table">
        <thead><tr><th>Patient ID</th><th>Name</th><th>Contact</th><th>Last Consultation</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($patients as $p): ?>
            <tr>
              <td class="fw-semibold"><?= e($p['patient_code']) ?></td>
              <td><?= e($p['first_name'] . ' ' . $p['last_name']) ?></td>
              <td class="small"><?= e($p['email']) ?><br><?= e($p['phone']) ?></td>
              <td><?= e($p['last_consultation'] ?: 'No visits yet') ?></td>
              <td><span class="cc-badge <?= badge_for_status($p['user_status']) ?>"><?= e(ucfirst($p['user_status'])) ?></span></td>
              <td><a href="/doctor/patients/<?= (int) $p['id'] ?>" class="btn btn-cc-primary btn-sm">View Record</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

