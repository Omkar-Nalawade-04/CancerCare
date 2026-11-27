<?php
$probs = json_decode($assessment['class_probabilities_json'] ?? '{}', true) ?: [];
?>
<div class="cc-disclaimer-banner is-experimental mb-4">
  <strong>EXPERIMENTAL AI OUTPUT:</strong> <?= e($assessment['experimental_disclaimer'] ?: 'This assessment is an academic demonstration only and does not confirm or rule out cancer.') ?>
</div>

<div class="row g-4">
  <div class="col-lg-5">
    <div class="cc-card mb-4">
      <div class="cc-card-header">
        <h6 class="cc-card-title">Submitted Medical Image</h6>
        <span class="cc-badge <?= badge_for_status($assessment['status']) ?>"><?= e(str_replace('_', ' ', $assessment['status'])) ?></span>
      </div>
      <img src="/documents/<?= e($assessment['file_uuid']) ?>" alt="Medical Scan" class="img-fluid rounded-3 border mb-3" style="max-height:320px; width:100%; object-fit:contain; background:#102A3F;">
      <div class="small text-muted">
        <div><strong>Reference:</strong> <?= e($assessment['assessment_code']) ?></div>
        <div><strong>Category:</strong> <?= e($assessment['cancer_name']) ?></div>
        <div><strong>Modality:</strong> <?= e($assessment['image_modality']) ?></div>
        <div><strong>Model:</strong> <?= e($assessment['model_name']) ?> (v<?= e($assessment['model_version']) ?>)</div>
      </div>
      <a href="/patient/assessments/<?= (int) $assessment['id'] ?>/pdf" class="btn btn-cc-primary btn-sm w-100 mt-3">
        <i class="bi bi-file-earmark-pdf me-1"></i> Download Branded PDF Summary
      </a>
    </div>

    <div class="cc-card mb-4">
      <div class="cc-card-header">
        <h6 class="cc-card-title">Patient Medical Credentials</h6>
        <span class="cc-badge cc-badge-info"><?= e($patient['patient_code'] ?? '') ?></span>
      </div>
      <div class="row g-2 small">
        <div class="col-6"><strong>Name:</strong> <?= e(($patient['first_name'] ?? '') . ' ' . ($patient['last_name'] ?? '')) ?></div>
        <div class="col-6"><strong>Gender:</strong> <?= e(ucfirst(str_replace('_', ' ', (string) ($patient['gender'] ?? 'N/A')))) ?></div>
        <div class="col-6"><strong>DOB:</strong> <?= e($patient['date_of_birth'] ?: 'Not set') ?></div>
        <div class="col-6"><strong>Blood Group:</strong> <span class="fw-semibold text-danger"><?= e($patient['blood_group'] ?: 'Not set') ?></span></div>
        <div class="col-6"><strong>Height:</strong> <?= !empty($patient['height_cm']) ? e((string) $patient['height_cm']) . ' cm' : 'Not set' ?></div>
        <div class="col-6"><strong>Weight:</strong> <?= !empty($patient['weight_kg']) ? e((string) $patient['weight_kg']) . ' kg' : 'Not set' ?></div>
        <div class="col-6"><strong>Blood Sugar:</strong> <?= e($patient['blood_sugar'] ?: 'Not set') ?></div>
        <div class="col-6"><strong>Blood Pressure:</strong> <?= e($patient['blood_pressure'] ?: 'Not set') ?></div>
        <div class="col-12 mt-2 pt-2 border-top"><strong>Allergies:</strong> <?= e($patient['allergies'] ?: 'None reported') ?></div>
        <div class="col-12"><strong>Chronic Conditions:</strong> <?= e($patient['chronic_conditions'] ?: 'None reported') ?></div>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="cc-card mb-4">
      <div class="cc-card-header">
        <h6 class="cc-card-title">Experimental Model Output</h6>
      </div>
      <?php if ($assessment['predicted_class']): ?>
        <div class="p-3 rounded-3 bg-light border mb-3 d-flex justify-content-between align-items-center">
          <div>
            <div class="small text-muted">Top Predicted Dataset Class</div>
            <div class="fs-5 fw-bold text-primary" style="color:var(--cc-navy)!important;"><?= e($assessment['predicted_class']) ?></div>
          </div>
          <div class="text-end">
            <div class="small text-muted">Model Confidence</div>
            <div class="fs-5 fw-bold" style="color:var(--cc-teal);"><?= round(((float) $assessment['confidence_score']) * 100, 2) ?>%</div>
          </div>
        </div>

        <h6 class="small text-uppercase text-muted mb-2">Class Probability Distribution</h6>
        <?php foreach ($probs as $cls => $score): ?>
          <div class="mb-2">
            <div class="d-flex justify-content-between small mb-1">
              <span><?= e((string) $cls) ?></span>
              <span><?= round(((float) $score) * 100, 2) ?>%</span>
            </div>
            <div class="progress" style="height:7px;">
              <div class="progress-bar" style="width:<?= round(((float) $score) * 100, 1) ?>%; background:var(--cc-blue);"></div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <p class="text-muted mb-0">Model inference results are not available.</p>
      <?php endif; ?>
      <div class="mt-3 p-2 bg-light rounded small text-muted">
        <strong>Model Limitations:</strong> <?= e($assessment['limitations']) ?>
      </div>
    </div>

    <div class="cc-card">
      <div class="cc-card-header">
        <h6 class="cc-card-title">Doctor Clinical Review</h6>
      </div>
      <?php if ($assessment['doctor_clinical_assessment']): ?>
        <div class="mb-2"><strong>Reviewed by:</strong> Dr. <?= e($assessment['doc_first'] . ' ' . $assessment['doc_last']) ?></div>
        <p class="mb-2"><?= nl2br(e($assessment['doctor_clinical_assessment'])) ?></p>
        <?php if ($assessment['doctor_review_notes']): ?>
          <div class="small text-muted">Notes: <?= nl2br(e($assessment['doctor_review_notes'])) ?></div>
        <?php endif; ?>
      <?php elseif ($assessment['doctor_id']): ?>
        <div class="alert alert-info small mb-0">
          Assigned to <strong>Dr. <?= e($assessment['doc_first'] . ' ' . $assessment['doc_last']) ?></strong>. Clinical review is currently pending.
        </div>
      <?php else: ?>
        <form action="/patient/assessments/<?= (int) $assessment['id'] ?>/request-review" method="POST" class="row g-2 align-items-end">
          <?= csrf_field() ?>
          <div class="col-md-8">
            <label class="form-label">Request Specialist Clinical Review</label>
            <select name="doctor_id" class="form-select" required>
              <option value="">-- Select a verified doctor --</option>
              <?php foreach ($doctors as $doc): ?>
                <option value="<?= (int) $doc['id'] ?>">Dr. <?= e($doc['first_name'] . ' ' . $doc['last_name']) ?> — <?= e($doc['specialization']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <button type="submit" class="btn btn-cc-teal w-100">Request Review</button>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>

