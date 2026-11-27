<!-- 1 & 2. Navigation Bar & Branding -->
<nav class="navbar navbar-expand-lg landing-nav sticky-top">
  <div class="container">
    <a class="navbar-brand" href="/">
      <img src="/assets/images/logo.svg" alt="CancerCare AI" height="38">
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#landingNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="landingNav">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-3">
        <li class="nav-item"><a class="nav-link" href="#features">Features</a></li>
        <li class="nav-item"><a class="nav-link" href="#how-it-works">How It Works</a></li>
        <li class="nav-item"><a class="nav-link" href="#categories">AI Categories</a></li>
        <li class="nav-item"><a class="nav-link" href="#security">Privacy & Security</a></li>
        <li class="nav-item ms-lg-2"><a class="btn btn-cc-outline btn-sm" href="/login">Sign In</a></li>
        <li class="nav-item"><a class="btn btn-cc-primary btn-sm" href="/register/patient">Get Started</a></li>
      </ul>
    </div>
  </div>
</nav>

<!-- 3-7. Hero Section -->
<section class="landing-hero">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <div class="hero-eyebrow">
          <i class="bi bi-shield-check"></i> Academic Multi-Cancer AI &amp; Care Platform
        </div>
        <h1 class="hero-title">Smarter Healthcare. Better Patient Experiences.</h1>
        <p class="hero-subtitle">
          CancerCare AI brings together modular multi-cancer image assessment, medical PDF report extraction, digital prescriptions, and structured patient-doctor collaboration in one unified healthcare portal.
        </p>
        <div class="d-flex flex-wrap gap-3">
          <a href="/register/patient" class="btn btn-cc-primary btn-lg">Get Started <i class="bi bi-arrow-right ms-1"></i></a>
          <a href="#features" class="btn btn-cc-outline btn-lg">Explore Features</a>
        </div>
        <div class="mt-4 d-flex flex-wrap gap-4 text-muted small">
          <span><i class="bi bi-check-circle-fill text-success me-1"></i> Role-Based Portals</span>
          <span><i class="bi bi-check-circle-fill text-success me-1"></i> Dedicated Cancer Models</span>
          <span><i class="bi bi-check-circle-fill text-success me-1"></i> Encrypted Private Storage</span>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="cc-card p-4 border-0 shadow-sm" style="background: linear-gradient(145deg, #FFFFFF 0%, #EAF3F8 100%);">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="cc-badge cc-badge-info"><i class="bi bi-cpu"></i> Modular AI Pipeline</span>
            <span class="cc-badge cc-badge-warning">Experimental Research Demo</span>
          </div>
          <div class="row g-3">
            <div class="col-6">
              <div class="bg-white p-3 rounded-3 border">
                <div class="small text-muted">Active Cancer Models</div>
                <div class="fs-4 fw-bold text-primary" style="color:var(--cc-navy)!important;">5 Modalities</div>
                <div class="small text-success"><i class="bi bi-graph-up"></i> Independent Pipelines</div>
              </div>
            </div>
            <div class="col-6">
              <div class="bg-white p-3 rounded-3 border">
                <div class="small text-muted">Clinical Review</div>
                <div class="fs-4 fw-bold" style="color:var(--cc-teal);">Doctor-Led</div>
                <div class="small text-muted">Verified Physicians Only</div>
              </div>
            </div>
            <div class="col-12">
              <div class="bg-white p-3 rounded-3 border d-flex align-items-center justify-content-between">
                <div>
                  <div class="fw-semibold small">PDF Reports &amp; Digital Prescriptions</div>
                  <div class="text-muted" style="font-size:0.8rem;">PyMuPDF extraction + authenticated PDF downloads</div>
                </div>
                <i class="bi bi-file-earmark-medical fs-2" style="color:var(--cc-blue);"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- 8. Platform Features -->
<section id="features" class="section-pad bg-white">
  <div class="container">
    <div class="text-center mb-5">
      <h2 class="fw-bold">Comprehensive Care &amp; Assessment Capabilities</h2>
      <p class="text-muted mx-auto" style="max-width:620px;">Designed for clarity, clinical accountability, and seamless collaboration between patients and verified medical specialists.</p>
    </div>
    <div class="row g-4">
      <div class="col-md-4">
        <div class="cc-card h-100">
          <div class="feature-icon-box"><i class="bi bi-layers"></i></div>
          <h5>Modular Multi-Cancer AI</h5>
          <p class="text-muted small mb-0">Separate models trained per cancer type and imaging modality—never a single generic classifier.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="cc-card h-100">
          <div class="feature-icon-box"><i class="bi bi-file-earmark-pdf"></i></div>
          <h5>Medical Document Vault</h5>
          <p class="text-muted small mb-0">Upload PDF reports with automated text extraction, version history, and private authenticated access.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="cc-card h-100">
          <div class="feature-icon-box"><i class="bi bi-clipboard2-pulse"></i></div>
          <h5>Doctor-Verified Workflows</h5>
          <p class="text-muted small mb-0">Verified physicians review experimental AI findings, add clinical notes, and issue branded prescriptions.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- 9. How It Works -->
<section id="how-it-works" class="section-pad">
  <div class="container">
    <div class="text-center mb-5">
      <h2 class="fw-bold">How CancerCare AI Works</h2>
      <p class="text-muted">A simple, guided workflow from image upload to physician consultation.</p>
    </div>
    <div class="row g-4">
      <div class="col-md-3">
        <div class="cc-card h-100 text-center">
          <div class="badge bg-primary rounded-pill mb-3 px-3 py-2" style="background:var(--cc-navy)!important;">Step 1</div>
          <h6>Select Category &amp; Upload</h6>
          <p class="small text-muted mb-0">Choose the cancer assessment category and upload a validated medical image.</p>
        </div>
      </div>
      <div class="col-md-3">
        <div class="cc-card h-100 text-center">
          <div class="badge bg-primary rounded-pill mb-3 px-3 py-2" style="background:var(--cc-blue)!important;">Step 2</div>
          <h6>AI Model Inference</h6>
          <p class="small text-muted mb-0">Our Python FastAPI service runs the dedicated model and outputs experimental probabilities.</p>
        </div>
      </div>
      <div class="col-md-3">
        <div class="cc-card h-100 text-center">
          <div class="badge rounded-pill mb-3 px-3 py-2 text-white" style="background:var(--cc-teal);">Step 3</div>
          <h6>Specialist Review</h6>
          <p class="small text-muted mb-0">An assigned verified doctor reviews your image, AI output, and medical history.</p>
        </div>
      </div>
      <div class="col-md-3">
        <div class="cc-card h-100 text-center">
          <div class="badge bg-success rounded-pill mb-3 px-3 py-2">Step 4</div>
          <h6>Reports &amp; Consultation</h6>
          <p class="small text-muted mb-0">Book appointments, download official PDF reports, and access authorized prescriptions.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- 10. Supported AI Assessment Categories -->
<section id="categories" class="section-pad bg-white">
  <div class="container">
    <div class="text-center mb-5">
      <h2 class="fw-bold">Supported AI Assessment Categories</h2>
      <p class="text-muted">Each category is backed by its own dataset, preprocessing pipeline, and evaluation metrics.</p>
    </div>
    <div class="row g-4">
      <?php foreach ($cancerTypes as $ct): ?>
        <div class="col-md-6 col-lg-4">
          <div class="modality-card">
            <span class="cc-badge cc-badge-info mb-2"><?= e($ct['supported_modality']) ?></span>
            <h5 class="mb-2"><?= e($ct['name']) ?></h5>
            <p class="text-muted small mb-0"><?= e($ct['description']) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 11 & 12. Patient/Doctor Portals & Document Management -->
<section class="section-pad">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-6">
        <div class="cc-card h-100">
          <span class="cc-badge cc-badge-success mb-2">Patient Portal</span>
          <h4>Guided Experience for Patients</h4>
          <p class="text-muted small">Track assessments, upload prior medical PDFs, view doctor-issued prescriptions, and schedule consultations with verified specialists.</p>
          <a href="/register/patient" class="btn btn-cc-teal btn-sm">Create Patient Account</a>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="cc-card h-100">
          <span class="cc-badge cc-badge-info mb-2">Doctor Portal</span>
          <h4>Clinical Review &amp; Prescription Tools</h4>
          <p class="text-muted small">Inspect high-resolution patient images alongside experimental AI confidence distributions, author SOAP consultation notes, and issue PDF prescriptions.</p>
          <a href="/register/doctor" class="btn btn-cc-primary btn-sm">Register as Specialist</a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- 13 & 14. Privacy, Security & Medical Disclaimer -->
<section id="security" class="section-pad bg-white border-top">
  <div class="container">
    <div class="row g-4 align-items-center">
      <div class="col-lg-6">
        <h3>Privacy, Security &amp; Data Protection</h3>
        <p class="text-muted">Medical records are stored outside the public web root using randomized cryptographic filenames, strict MIME validation, role-based access control, CSRF protection, and comprehensive audit logging.</p>
      </div>
      <div class="col-lg-6">
        <div class="cc-disclaimer-banner is-experimental">
          <h6 class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Important Academic Medical Disclaimer</h6>
          <p class="mb-0 small">
            CancerCare AI is an academic AI research demonstration and is <strong>not</strong> a clinically validated medical diagnostic device. All AI results are experimental. AI predictions never confirm or rule out cancer. All clinical diagnoses and treatment decisions belong strictly to qualified healthcare professionals.
          </p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- 15. Footer -->
<footer class="landing-footer">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-5">
        <h5 class="text-white mb-2">CancerCare <span style="color:var(--cc-teal);">AI</span></h5>
        <p class="small mb-0">Intelligent Multi-Cancer Assessment and Healthcare Management System.</p>
      </div>
      <div class="col-md-3">
        <h6 class="text-white small text-uppercase">Portals</h6>
        <ul class="list-unstyled small">
          <li><a href="/login?role=patient">Patient Login</a></li>
          <li><a href="/login?role=doctor">Doctor Login</a></li>
          <li><a href="/login?role=admin">Administrator Login</a></li>
        </ul>
      </div>
      <div class="col-md-4">
        <h6 class="text-white small text-uppercase">Registration</h6>
        <ul class="list-unstyled small">
          <li><a href="/register/patient">Patient Registration</a></li>
          <li><a href="/register/doctor">Doctor Registration (Verification Required)</a></li>
        </ul>
      </div>
    </div>
    <hr class="border-secondary my-4">
    <div class="text-center small text-secondary">
      &copy; <?= date('Y') ?> CancerCare AI Academic Research Project. Experimental Demonstration Only.
    </div>
  </div>
</footer>

