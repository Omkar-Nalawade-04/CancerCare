<?php /** @var array $models */ ?>
<div class="cc-disclaimer-banner is-experimental mb-4">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    <strong>EXPERIMENTAL RESEARCH SYSTEM:</strong> AI models are for academic demonstration only. All predictions require qualified clinical review. Never use AI output as a sole diagnostic basis.
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="cc-metric-card">
            <div class="cc-metric-icon is-blue"><i class="bi bi-cpu"></i></div>
            <div>
                <div class="cc-metric-value"><?= count($models ?? []) ?></div>
                <div class="cc-metric-label">Total Registered Models</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="cc-metric-card">
            <div class="cc-metric-icon is-teal"><i class="bi bi-check-circle"></i></div>
            <div>
                <div class="cc-metric-value"><?= count(array_filter($models ?? [], fn($m) => !empty($m['is_active']))) ?></div>
                <div class="cc-metric-label">Active Models</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="cc-metric-card">
            <div class="cc-metric-icon is-navy"><i class="bi bi-layers"></i></div>
            <div>
                <div class="cc-metric-value"><?= count(array_unique(array_column($models ?? [], 'architecture'))) ?></div>
                <div class="cc-metric-label">Architectures</div>
            </div>
        </div>
    </div>
</div>

<div class="cc-card">
    <div class="cc-card-header">
        <h6 class="cc-card-title"><i class="bi bi-cpu me-2"></i>Registered AI Models</h6>
        <span class="text-muted small">Transfer learning models trained on open-access cancer imaging datasets</span>
    </div>
    <?php if (empty($models)): ?>
        <div class="text-center py-5 text-muted">No AI models registered yet.</div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table cc-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Model Name</th>
                    <th>Cancer Category</th>
                    <th>Architecture</th>
                    <th>Dataset</th>
                    <th>Version</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($models as $m): ?>
                <tr>
                    <td>
                        <div class="fw-semibold"><?= e($m['name'] ?? '') ?></div>
                        <div class="small text-muted"><code><?= e($m['model_key'] ?? '') ?></code></div>
                    </td>
                    <td><span class="cc-badge cc-badge-info"><?= e($m['cancer_name'] ?? 'General') ?></span></td>
                    <td><code class="small"><?= e($m['architecture'] ?? '—') ?></code></td>
                    <td class="small text-muted"><?= e($m['dataset_name'] ?? '—') ?></td>
                    <td class="small"><?= e($m['version'] ?? '1.0.0') ?></td>
                    <td>
                        <?php if (!empty($m['is_active'])): ?>
                            <span class="cc-badge cc-badge-success">Active</span>
                        <?php else: ?>
                            <span class="cc-badge cc-badge-danger">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="POST" action="/admin/models/<?= (int) $m['id'] ?>/toggle" class="d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm <?= !empty($m['is_active']) ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                                <?= !empty($m['is_active']) ? 'Deactivate' : 'Activate' ?>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
