<div class="cc-card">
  <div class="cc-card-header">
    <h6 class="cc-card-title">In-App Notifications</h6>
    <form action="/notifications/mark-read" method="POST">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn-cc-outline btn-sm">Mark All as Read</button>
    </form>
  </div>
  <?php if (empty($notifications)): ?>
    <div class="cc-empty-state"><i class="bi bi-bell-slash"></i><p>No notifications yet.</p></div>
  <?php else: ?>
    <div class="list-group list-group-flush">
      <?php foreach ($notifications as $n): ?>
        <a href="<?= e($n['link_url'] ?: '#') ?>" class="list-group-item list-group-item-action py-3 <?= !$n['is_read'] ? 'bg-light' : '' ?>">
          <div class="d-flex justify-content-between">
            <strong class="small"><?= e($n['title']) ?></strong>
            <span class="text-muted small"><?= e($n['created_at']) ?></span>
          </div>
          <div class="small text-muted mt-1"><?= e($n['message']) ?></div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

