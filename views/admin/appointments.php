<div class="cc-card">
  <div class="cc-card-header"><h6 class="cc-card-title">System Appointments</h6></div>
  <div class="table-responsive">
    <table class="cc-table">
      <thead><tr><th>Ref</th><th>Patient</th><th>Doctor</th><th>Date &amp; Time</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($appointments as $a): ?>
          <tr>
            <td class="small fw-semibold"><?= e($a['appointment_code']) ?></td>
            <td><?= e($a['p_first'] . ' ' . $a['p_last']) ?></td>
            <td>Dr. <?= e($a['d_first'] . ' ' . $a['d_last']) ?></td>
            <td class="small"><?= e($a['appointment_date']) ?> <?= e(substr($a['appointment_time'], 0, 5)) ?></td>
            <td><span class="cc-badge <?= badge_for_status($a['status']) ?>"><?= e(ucfirst($a['status'])) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

