<div class="cc-card" style="max-width:760px;">
  <div class="cc-card-header"><h6 class="cc-card-title">Publish Official Medical Report</h6></div>
  <form action="/doctor/reports/new" method="POST" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Select Assigned Patient *</label>
        <select name="patient_id" class="form-select" required>
          <option value="">-- Select Patient --</option>
          <?php foreach ($patients as $p): ?>
            <option value="<?= (int) $p['id'] ?>"><?= e($p['first_name'] . ' ' . $p['last_name']) ?> (<?= e($p['patient_code']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Report Date *</label>
        <input type="date" name="report_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
      </div>
      <div class="col-md-8">
        <label class="form-label">Report Title *</label>
        <input type="text" name="report_title" class="form-control" required placeholder="e.g. Histopathology Diagnostic Summary">
      </div>
      <div class="col-md-4">
        <label class="form-label">Category *</label>
        <select name="report_category" class="form-select">
          <option value="Clinical Report">Clinical Report</option>
          <option value="Pathology Report">Pathology Report</option>
          <option value="Radiology Summary">Radiology Summary</option>
          <option value="Discharge Summary">Discharge Summary</option>
        </select>
      </div>
      <div class="col-md-8">
        <label class="form-label">PDF Attachment * (max 15 MB)</label>
        <input type="file" name="report_pdf" class="form-control" accept="application/pdf" required>
      </div>
      <div class="col-md-4">
        <label class="form-label">Publication Status</label>
        <select name="status" class="form-select">
          <option value="published">Published (Visible to Patient)</option>
          <option value="draft">Draft</option>
        </select>
      </div>
      <div class="col-12">
        <label class="form-label">Doctor Notes</label>
        <textarea name="doctor_notes" class="form-control" rows="3"></textarea>
      </div>
    </div>
    <button type="submit" class="btn btn-cc-primary mt-4">Publish Medical Report</button>
  </form>
</div>

