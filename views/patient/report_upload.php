<div class="cc-card" style="max-width:720px;">
  <div class="cc-card-header">
    <h6 class="cc-card-title">Upload Medical PDF Report</h6>
  </div>
  <p class="text-muted small">Upload lab results, radiology summaries, or biopsy reports in PDF format. Text-based and scanned PDFs are automatically indexed for your physician's review.</p>

  <form action="/patient/reports/upload" method="POST" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="mb-3">
      <label class="form-label">Report Title *</label>
      <input type="text" name="report_title" class="form-control" required placeholder="e.g. Complete Blood Count & Oncology Panel">
    </div>
    <div class="row g-3 mb-3">
      <div class="col-md-6">
        <label class="form-label">Report Category *</label>
        <select name="report_category" class="form-select" required>
          <option value="Pathology / Biopsy">Pathology / Biopsy</option>
          <option value="Radiology / Imaging">Radiology / Imaging</option>
          <option value="Laboratory Blood Test">Laboratory Blood Test</option>
          <option value="Clinical Discharge Summary">Clinical Discharge Summary</option>
          <option value="Other Medical Document">Other Medical Document</option>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Report Date *</label>
        <input type="date" name="report_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
      </div>
    </div>
    <div class="mb-3">
      <label class="form-label">PDF Document * (max 15 MB)</label>
      <input type="file" name="report_pdf" class="form-control" accept="application/pdf" required>
    </div>
    <div class="mb-4">
      <label class="form-label">Optional Description / Notes</label>
      <textarea name="description" class="form-control" rows="3" placeholder="Add any context for your doctor..."></textarea>
    </div>
    <button type="submit" class="btn btn-cc-primary">Submit Report for Doctor Review</button>
  </form>
</div>

