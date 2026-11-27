<div class="wizard-steps">
  <div class="wizard-step active">1. Category</div>
  <div class="wizard-step">2. Modality</div>
  <div class="wizard-step">3. Upload Image</div>
  <div class="wizard-step">4. Validate</div>
  <div class="wizard-step">5. Confirm</div>
  <div class="wizard-step">6. AI Processing</div>
  <div class="wizard-step">7. Report</div>
</div>

<div class="cc-card" style="max-width:860px;">
  <div class="cc-card-header">
    <h6 class="cc-card-title">Guided Multi-Cancer Image Assessment</h6>
    <span class="cc-badge cc-badge-warning">Experimental AI Research</span>
  </div>

  <div class="alert alert-danger d-none" id="uploadErrorAlert"></div>

  <form id="assessmentWizardForm" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="row g-3 mb-4">
      <div class="col-md-7">
        <label class="form-label">Step 1: Select Cancer Assessment Category *</label>
        <select name="cancer_type_id" id="cancerTypeSelect" class="form-select" required>
          <option value="">-- Choose supported cancer category --</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['id'] ?>" data-modality="<?= e($cat['supported_modality']) ?>">
              <?= e($cat['name']) ?> (<?= e($cat['model_name']) ?> v<?= e($cat['model_version']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-5">
        <label class="form-label">Step 2: Supported Image Modality</label>
        <input type="text" name="image_modality" id="imageModalityInput" class="form-control bg-light" readonly placeholder="Auto-selected from category">
      </div>
    </div>

    <div class="mb-4">
      <label class="form-label">Step 3: Upload Medical Image (JPEG or PNG, max 10 MB) *</label>
      <div class="upload-dropzone" id="imageDropzone">
        <i class="bi bi-cloud-arrow-up fs-1 text-primary mb-2 d-block"></i>
        <div class="fw-semibold">Drag and drop your medical image here, or click to browse</div>
        <div class="small text-muted mt-1">Only anonymized JPEG/PNG scans matching the selected modality are accepted.</div>
        <input type="file" name="medical_image" id="medicalImageInput" class="d-none" accept="image/jpeg,image/png">
      </div>
    </div>

    <div class="mb-4 d-none" id="imagePreviewBox">
      <label class="form-label">Step 4: Image Validation &amp; Preview</label>
      <div class="p-3 border rounded-3 bg-light d-flex align-items-center gap-3">
        <img id="imagePreviewImg" src="" alt="Preview" style="max-height:140px; border-radius:8px; border:1px solid var(--cc-border);">
        <div>
          <div class="fw-semibold text-success"><i class="bi bi-check-circle-fill me-1"></i> Validated Format</div>
          <div class="small text-muted" id="imageFileMeta"></div>
        </div>
      </div>
    </div>

    <div class="mb-4">
      <label class="form-label">Optional Clinical Context / Notes for Doctor</label>
      <textarea name="patient_notes" class="form-control" rows="2" placeholder="Describe lesion duration, symptoms, or relevant context..."></textarea>
    </div>

    <div class="cc-disclaimer-banner is-experimental mb-4">
      <strong>Step 5 Confirmation:</strong> I understand this AI assessment is an experimental academic demonstration and does not replace evaluation by a licensed physician.
    </div>

    <div class="d-none alert alert-info" id="processingStatusBox">
      <div class="d-flex align-items-center gap-2">
        <div class="spinner-border spinner-border-sm"></div>
        <span>Step 6: Running dedicated AI model inference... Please wait.</span>
      </div>
    </div>

    <button type="submit" id="submitAssessmentBtn" class="btn btn-cc-teal btn-lg" disabled>
      <i class="bi bi-cpu me-2"></i>Confirm &amp; Run Experimental Assessment
    </button>
  </form>
</div>

<script src="/assets/js/assessment-upload.js"></script>

