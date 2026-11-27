<?php /** @var array $assessments */ ?>
<div class="cc-disclaimer-banner is-experimental mb-4">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    <strong>EXPERIMENTAL — RESEARCH ONLY:</strong> AI assessments are not clinical diagnoses. All results require review by a licensed physician.
</div>

<div class="cc-card">
    <div class="cc-card-header">
        <h6 class="cc-card-title"><i class="bi bi-clipboard2-pulse me-2"></i>System-Wide Assessment Records</h6>
        <span class="text-muted small"><?= count($assessments ?? []) ?> records</span>
    </div>
    <?php if (empty($assessments)): ?>
        <div class="text-center py-5 text-muted">No assessment records found.</div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table cc-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Patient</th>
                    <th>Cancer Category</th>
                    <th>Modality</th>
                    <th>Top Prediction</th>
                    <th>Confidence</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($assessments as $a): ?>
                <tr>
                    <td><code><?= e($a['assessment_code'] ?? ('#' . (int) $a['id'])) ?></code></td>
                    <td class="fw-medium"><?= e(trim(($a['p_first'] ?? '') . ' ' . ($a['p_last'] ?? ''))) ?></td>
                    <td><span class="cc-badge cc-badge-info"><?= e($a['cancer_name'] ?? 'Unknown') ?></span></td>
                    <td class="small text-muted"><?= e($a['image_modality'] ?? '—') ?></td>
                    <td>
                        <?php if (!empty($a['predicted_class']) && $a['predicted_class'] !== 'model_not_trained'): ?>
                            <span class="fw-semibold"><?= e($a['predicted_class']) ?></span>
                        <?php elseif (($a['predicted_class'] ?? '') === 'model_not_trained'): ?>
                            <span class="text-warning small">Model not trained</span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($a['confidence_score']) && (float) $a['confidence_score'] > 0): ?>
                            <span class="fw-semibold"><?= round(((float) $a['confidence_score']) * 100, 1) ?>%</span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="cc-badge <?= badge_for_status((string) ($a['status'] ?? 'pending')) ?>">
                            <?= e(str_replace('_', ' ', (string) ($a['status'] ?? 'pending'))) ?>
                        </span>
                    </td>
                    <td class="small text-muted"><?= date('d M Y, H:i', strtotime($a['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
