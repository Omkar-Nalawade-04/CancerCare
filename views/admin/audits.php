<?php /** @var array $logs */ ?>
<div class="cc-card">
    <div class="cc-card-header">
        <h6 class="cc-card-title"><i class="bi bi-shield-check me-2"></i>Security &amp; Compliance Audit Logs</h6>
        <span class="text-muted small">Showing latest <?= count($logs ?? []) ?> events</span>
    </div>
    <?php if (empty($logs)): ?>
        <div class="text-center py-5 text-muted">No audit events recorded yet.</div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table cc-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>User</th>
                    <th>Role</th>
                    <th>Action</th>
                    <th>Target</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                <tr>
                    <td class="small text-muted"><?= date('d M Y, H:i:s', strtotime($log['created_at'])) ?></td>
                    <td class="small"><?= e($log['email'] ?? 'System / Guest') ?></td>
                    <td>
                        <?php if (!empty($log['role'])): ?>
                            <span class="cc-badge cc-badge-info"><?= e(ucfirst($log['role'])) ?></span>
                        <?php else: ?>
                            <span class="text-muted small">—</span>
                        <?php endif; ?>
                    </td>
                    <td><code><?= e($log['action'] ?? '') ?></code></td>
                    <td class="small text-muted">
                        <?= e($log['entity_type'] ?? '—') ?><?= !empty($log['entity_id']) ? ' #' . (int) $log['entity_id'] : '' ?>
                    </td>
                    <td class="small text-muted"><code><?= e($log['ip_address'] ?? '—') ?></code></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

