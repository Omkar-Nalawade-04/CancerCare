<div class="cc-card">
  <div class="cc-card-header"><h6 class="cc-card-title">Supported Cancer Categories</h6></div>
  <div class="table-responsive">
    <table class="cc-table">
      <thead><tr><th>Code</th><th>Name</th><th>Modality</th><th>Allowed MIMEs</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($categories as $c): ?>
          <tr>
            <td class="small fw-semibold"><?= e($c['code']) ?></td>
            <td><?= e($c['name']) ?></td>
            <td><?= e($c['supported_modality']) ?></td>
            <td class="small text-muted"><?= e($c['allowed_mime_types']) ?></td>
            <td><span class="cc-badge <?= $c['is_active'] ? 'cc-badge-success' : 'cc-badge-neutral' ?>"><?= $c['is_active'] ? 'Active' : 'Inactive' ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

