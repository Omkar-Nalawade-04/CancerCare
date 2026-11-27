<div class="row g-4">
  <div class="col-lg-6">
    <div class="cc-card h-100">
      <div class="cc-card-header">
        <h6 class="cc-card-title">Consultation Notes from Doctors</h6>
      </div>
      <?php if (empty($notes)): ?>
        <p class="text-muted small mb-0">No consultation notes recorded yet.</p>
      <?php else: ?>
        <?php foreach ($notes as $n): ?>
          <div class="border rounded-3 p-3 mb-3">
            <div class="d-flex justify-content-between small mb-2">
              <strong>Dr. <?= e($n['doc_first'] . ' ' . $n['doc_last']) ?></strong>
              <span class="text-muted"><?= e($n['consultation_date']) ?></span>
            </div>
            <div class="small"><strong>Assessment:</strong> <?= e($n['doctor_assessment']) ?></div>
            <?php if ($n['recommended_followup']): ?>
              <div class="small text-muted mt-1"><strong>Follow-up:</strong> <?= e($n['recommended_followup']) ?></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="cc-card h-100">
      <div class="cc-card-header">
        <h6 class="cc-card-title">Medical Timeline</h6>
      </div>
      <?php if (empty($records)): ?>
        <p class="text-muted small mb-0">No medical timeline events yet.</p>
      <?php else: ?>
        <ul class="list-unstyled mb-0">
          <?php foreach ($records as $rec): ?>
            <li class="py-2 border-bottom">
              <div class="d-flex justify-content-between">
                <strong class="small"><?= e($rec['title']) ?></strong>
                <span class="small text-muted"><?= e($rec['record_date']) ?></span>
              </div>
              <div class="small text-muted"><?= e($rec['summary']) ?></div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</div>

