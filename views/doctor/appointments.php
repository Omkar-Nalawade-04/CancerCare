<div class="cc-card">
  <div class="cc-card-header"><h6 class="cc-card-title">Appointment Schedule</h6></div>
  <?php if (empty($appointments)): ?>
    <div class="cc-empty-state"><i class="bi bi-calendar2"></i><p>No appointments found.</p></div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="cc-table">
        <thead><tr><th>Ref</th><th>Patient</th><th>Date &amp; Time</th><th>Reason</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($appointments as $apt): ?>
            <tr>
              <td class="small fw-semibold"><?= e($apt['appointment_code']) ?></td>
              <td><?= e($apt['p_first'] . ' ' . $apt['p_last']) ?> (<?= e($apt['patient_code']) ?>)</td>
              <td class="small"><?= e($apt['appointment_date']) ?> <?= e(substr($apt['appointment_time'], 0, 5)) ?></td>
              <td class="small"><?= e($apt['reason']) ?></td>
              <td><span class="cc-badge <?= badge_for_status($apt['status']) ?>"><?= e(ucfirst($apt['status'])) ?></span></td>
              <td class="d-flex gap-1">
                <?php if ($apt['status'] === 'requested'): ?>
                  <form action="/appointments/<?= (int) $apt['id'] ?>/status" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="status" value="approved">
                    <button class="btn btn-cc-teal btn-sm" type="submit">Approve</button>
                  </form>
                <?php elseif ($apt['status'] === 'approved'): ?>
                  <form action="/appointments/<?= (int) $apt['id'] ?>/status" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="status" value="completed">
                    <button class="btn btn-cc-primary btn-sm" type="submit">Complete</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

