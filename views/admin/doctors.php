<div class="cc-card">
  <div class="cc-card-header">
    <h6 class="cc-card-title">Doctor Accounts &amp; Verification</h6>
    <div class="d-flex gap-2">
      <a href="/admin/doctors" class="btn btn-cc-outline btn-sm">All</a>
      <a href="/admin/doctors?filter=pending" class="btn btn-cc-primary btn-sm">Pending Only</a>
    </div>
  </div>
  <div class="table-responsive">
    <table class="cc-table">
      <thead><tr><th>Code</th><th>Doctor</th><th>License</th><th>Specialization</th><th>Verification</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($doctors as $d): ?>
          <tr>
            <td class="small fw-semibold"><?= e($d['doctor_code']) ?></td>
            <td>Dr. <?= e($d['first_name'] . ' ' . $d['last_name']) ?><div class="small text-muted"><?= e($d['email']) ?></div></td>
            <td><?= e($d['medical_license_number']) ?></td>
            <td><?= e($d['specialization']) ?></td>
            <td><span class="cc-badge <?= badge_for_status($d['verification_status']) ?>"><?= e(ucfirst($d['verification_status'])) ?></span></td>
            <td class="d-flex gap-1">
              <?php if ($d['verification_status'] === 'pending'): ?>
                <form action="/admin/doctors/<?= (int) $d['id'] ?>/verify" method="POST">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="approve">
                  <button class="btn btn-cc-teal btn-sm" type="submit">Approve</button>
                </form>
                <form action="/admin/doctors/<?= (int) $d['id'] ?>/verify" method="POST">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="reject">
                  <button class="btn btn-outline-danger btn-sm" type="submit">Reject</button>
                </form>
              <?php else: ?>
                <form action="/admin/users/<?= (int) $d['uid'] ?>/status" method="POST">
                  <?= csrf_field() ?>
                  <input type="hidden" name="status" value="<?= $d['user_status'] === 'active' ? 'suspended' : 'active' ?>">
                  <button class="btn btn-cc-outline btn-sm" type="submit"><?= $d['user_status'] === 'active' ? 'Suspend' : 'Activate' ?></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

