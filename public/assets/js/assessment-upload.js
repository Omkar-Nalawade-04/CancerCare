// CancerCare AI — 7-Step Guided Cancer Assessment Wizard
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('assessmentWizardForm');
  if (!form) return;

  const categorySelect = document.getElementById('cancerTypeSelect');
  const modalityInput  = document.getElementById('imageModalityInput');
  const dropzone       = document.getElementById('imageDropzone');
  const fileInput      = document.getElementById('medicalImageInput');
  const previewBox     = document.getElementById('imagePreviewBox');
  const previewImg     = document.getElementById('imagePreviewImg');
  const fileMeta       = document.getElementById('imageFileMeta');
  const errorBox       = document.getElementById('uploadErrorAlert');
  const submitBtn      = document.getElementById('submitAssessmentBtn');
  const statusBox      = document.getElementById('processingStatusBox');
  const stepIndicators = document.querySelectorAll('.wizard-step');

  function setStep(stepNum) {
    stepIndicators.forEach((el, idx) => {
      el.classList.remove('active', 'completed');
      if (idx + 1 < stepNum) el.classList.add('completed');
      if (idx + 1 === stepNum) el.classList.add('active');
    });
  }

  function showError(msg) {
    errorBox.textContent = msg;
    errorBox.classList.remove('d-none');
  }

  function clearError() {
    errorBox.classList.add('d-none');
    errorBox.textContent = '';
  }

  categorySelect.addEventListener('change', () => {
    const opt = categorySelect.options[categorySelect.selectedIndex];
    if (opt && opt.dataset.modality) {
      modalityInput.value = opt.dataset.modality;
      setStep(3);
    }
  });

  function handleFile(file) {
    clearError();
    if (!file) return;
    if (!['image/jpeg', 'image/png'].includes(file.type)) {
      showError('Unsupported file format. Please upload a valid JPEG or PNG medical image.');
      fileInput.value = '';
      return;
    }
    if (file.size > 10 * 1024 * 1024) {
      showError('File exceeds maximum allowed size of 10 MB.');
      fileInput.value = '';
      return;
    }

    const reader = new FileReader();
    reader.onload = (e) => {
      previewImg.src = e.target.result;
      fileMeta.textContent = `${file.name} (${(file.size / 1024).toFixed(1)} KB)`;
      previewBox.classList.remove('d-none');
      submitBtn.disabled = false;
      setStep(5);
    };
    reader.readAsDataURL(file);
  }

  dropzone.addEventListener('click', () => fileInput.click());
  dropzone.addEventListener('dragover', (e) => {
    e.preventDefault();
    dropzone.classList.add('dragover');
  });
  dropzone.addEventListener('dragleave', () => dropzone.classList.remove('dragover'));
  dropzone.addEventListener('drop', (e) => {
    e.preventDefault();
    dropzone.classList.remove('dragover');
    if (e.dataTransfer.files.length) {
      fileInput.files = e.dataTransfer.files;
      handleFile(e.dataTransfer.files[0]);
    }
  });
  fileInput.addEventListener('change', () => {
    if (fileInput.files.length) handleFile(fileInput.files[0]);
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    clearError();
    setStep(6);
    submitBtn.disabled = true;
    statusBox.classList.remove('d-none');

    try {
      const formData = new FormData(form);
      const res = await fetch('/api/patient/assessments', {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        throw new Error(data.error || 'Assessment processing failed.');
      }
      setStep(7);
      window.location.href = data.redirect_url;
    } catch (err) {
      statusBox.classList.add('d-none');
      submitBtn.disabled = false;
      showError(err.message);
    }
  });
});

