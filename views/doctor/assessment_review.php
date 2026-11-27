<?php $probs = json_decode($assessment['class_probabilities_json'] ?? '{}', true) ?: []; ?>
<div class="cc-disclaimer-banner is-experimental mb-4">
  <strong>Clinician Reminder:</strong> AI outputs below are experimental research predictions only. Do not adopt AI outputs automatically as a clinical diagnosis. Record your independent medical assessment.
</div>

<div class="row g-4">
  <div class="col-lg-5">
    <div class="cc-card mb-4">
      <div class="cc-card-header">
        <h6 class="cc-card-title">Patient Medical Image</h6>
        <span class="cc-badge <?= badge_for_status($assessment['status']) ?>"><?= e(str_replace('_', ' ', $assessment['status'])) ?></span>
      </div>
      <img src="/documents/<?= e($assessment['file_uuid']) ?>" alt="Patient Image" class="img-fluid rounded-3 border mb-3" style="width:100%; max-height:340px; object-fit:contain; background:#102A3F;">
      <div class="small">
        <div><strong>Patient:</strong> <?= e($assessment['p_first'] . ' ' . $assessment['p_last']) ?> (<?= e($assessment['patient_code']) ?>)</div>
        <div><strong>Category:</strong> <?= e($assessment['cancer_name']) ?> (<?= e($assessment['image_modality']) ?>)</div>
        <div><strong>Patient Notes:</strong> <?= e($assessment['patient_notes'] ?: 'None provided') ?></div>
      </div>
      <div class="mt-3 pt-3 border-top row g-2 small">
        <div class="col-6"><strong>DOB:</strong> <?= e($assessment['date_of_birth'] ?: 'Not set') ?></div>
        <div class="col-6"><strong>Gender:</strong> <?= e(ucfirst(str_replace('_', ' ', (string) ($assessment['gender'] ?? 'N/A')))) ?></div>
        <div class="col-6"><strong>Blood Group:</strong> <span class="fw-semibold text-danger"><?= e($assessment['blood_group'] ?: 'Not set') ?></span></div>
        <div class="col-6"><strong>Height / Weight:</strong> <?= !empty($assessment['height_cm']) ? e((string) $assessment['height_cm']) . ' cm' : '—' ?> / <?= !empty($assessment['weight_kg']) ? e((string) $assessment['weight_kg']) . ' kg' : '—' ?></div>
        <div class="col-6"><strong>Blood Sugar:</strong> <?= e($assessment['blood_sugar'] ?: 'Not set') ?></div>
        <div class="col-6"><strong>Blood Pressure:</strong> <?= e($assessment['blood_pressure'] ?: 'Not set') ?></div>
        <div class="col-12"><strong>Allergies:</strong> <?= e($assessment['allergies'] ?: 'None reported') ?></div>
        <div class="col-12"><strong>Chronic Conditions:</strong> <?= e($assessment['chronic_conditions'] ?: 'None reported') ?></div>
      </div>
    </div>

    <div class="cc-card">
      <div class="cc-card-header"><h6 class="cc-card-title">Experimental Model Output</h6></div>
      <div class="small text-muted mb-3">
        <div><strong>Reference:</strong> <?= e($assessment['assessment_code']) ?></div>
        <div><strong>Model:</strong> <?= e($assessment['model_name']) ?> (v<?= e($assessment['version']) ?>)</div>
      </div>
      <?php if (!empty($assessment['predicted_class'])): ?>
        <div class="p-3 rounded-3 bg-light border mb-3 d-flex justify-content-between align-items-center">
          <div>
            <div class="small text-muted">Top Predicted Dataset Class</div>
            <div class="fs-5 fw-bold" style="color:var(--cc-navy);"><?= e($assessment['predicted_class']) ?></div>
          </div>
          <div class="text-end">
            <div class="small text-muted">Model Confidence</div>
            <div class="fs-5 fw-bold" style="color:var(--cc-teal);"><?= round(((float) ($assessment['confidence_score'] ?? 0)) * 100, 2) ?>%</div>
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
  </div>

  <div class="col-lg-7">
    <div class="cc-card">
      <div class="cc-card-header"><h6 class="cc-card-title">Independent Clinical Assessment</h6></div>
      <form action="/doctor/assessments/review/<?= (int) $assessment['id'] ?>" method="POST">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label">Doctor's Clinical Assessment *</label>
          <textarea name="doctor_clinical_assessment" class="form-control" rows="5" required placeholder="Enter your independent clinical evaluation and recommended next diagnostic steps..."><?= e($assessment['doctor_clinical_assessment']) ?></textarea>
        </div>
        <div class="mb-4">
          <label class="form-label">Additional Review Notes / Information Requested</label>
          <textarea name="doctor_review_notes" class="form-control" rows="3" placeholder="Any notes for the patient or follow-up instructions..."><?= e($assessment['doctor_review_notes']) ?></textarea>
        </div>
        <button type="submit" class="btn btn-cc-teal">Mark Review Complete &amp; Notify Patient</button>
      </form>
    </div>
  </div>
</div>

