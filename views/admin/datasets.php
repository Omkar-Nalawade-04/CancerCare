<?php /** @var array $data */ ?>
<div class="page-header mb-4">
    <div class="d-flex align-items-center justify-content-between">
        <div>
            <h1 class="page-title"><i class="bi bi-database me-2"></i>Training Datasets</h1>
            <p class="page-subtitle">Open-access medical imaging datasets used to train the AI models.</p>
        </div>
    </div>
</div>

<div class="disclaimer-banner mb-4">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    <strong>RESEARCH USE ONLY:</strong> All datasets are publicly available for academic research. Models trained on these datasets are for educational demonstration. Do not use in clinical settings.
</div>

<!-- Dataset Cards -->
<div class="row g-3 mb-4">

    <!-- HAM10000 -->
    <div class="col-md-6">
        <div class="cc-card h-100">
            <div class="cc-card-header">
                <h6 class="mb-0"><i class="bi bi-image me-2"></i>HAM10000</h6>
                <span class="status-badge status-confirmed">Available</span>
            </div>
            <div class="cc-card-body">
                <table class="table table-sm table-borderless mb-2">
                    <tr><td class="text-secondary fw-medium" style="width:35%">Full Name</td><td>Human Against Machine with 10000 training images</td></tr>
                    <tr><td class="text-secondary fw-medium">Cancer Type</td><td>Skin Cancer (Dermoscopy)</td></tr>
                    <tr><td class="text-secondary fw-medium">Images</td><td>10,015</td></tr>
                    <tr><td class="text-secondary fw-medium">Classes</td><td>7 (mel, nv, bcc, akiec, bkl, df, vasc)</td></tr>
                    <tr><td class="text-secondary fw-medium">Source</td><td><a href="https://www.kaggle.com/kmader/skin-lesion-analysis-toward-melanoma-detection" target="_blank" rel="noopener">Kaggle</a> / ISIC Archive</td></tr>
                    <tr><td class="text-secondary fw-medium">Model</td><td>MobileNetV2</td></tr>
                    <tr><td class="text-secondary fw-medium">License</td><td>CC BY-NC 4.0</td></tr>
                </table>
                <div class="bg-light rounded p-2 small">
                    <code>ai_service/datasets/raw/HAM10000/</code>
                </div>
            </div>
        </div>
    </div>

    <!-- LC25000 -->
    <div class="col-md-6">
        <div class="cc-card h-100">
            <div class="cc-card-header">
                <h6 class="mb-0"><i class="bi bi-layers me-2"></i>LC25000</h6>
                <span class="status-badge status-confirmed">Available</span>
            </div>
            <div class="cc-card-body">
                <table class="table table-sm table-borderless mb-2">
                    <tr><td class="text-secondary fw-medium" style="width:35%">Full Name</td><td>Lung and Colon Cancer Histopathological Image Dataset</td></tr>
                    <tr><td class="text-secondary fw-medium">Cancer Type</td><td>Lung & Colon (Histopathology)</td></tr>
                    <tr><td class="text-secondary fw-medium">Images</td><td>25,000</td></tr>
                    <tr><td class="text-secondary fw-medium">Classes</td><td>5 (lung_aca, lung_scc, lung_n, colon_aca, colon_n)</td></tr>
                    <tr><td class="text-secondary fw-medium">Source</td><td><a href="https://www.kaggle.com/andrewmvd/lung-and-colon-cancer-histopathological-images" target="_blank" rel="noopener">Kaggle</a></td></tr>
                    <tr><td class="text-secondary fw-medium">Model</td><td>EfficientNetB0</td></tr>
                    <tr><td class="text-secondary fw-medium">License</td><td>CC BY 4.0</td></tr>
                </table>
                <div class="bg-light rounded p-2 small">
                    <code>ai_service/datasets/raw/LC25000/</code>
                </div>
            </div>
        </div>
    </div>

    <!-- BUSI -->
    <div class="col-md-6">
        <div class="cc-card h-100">
            <div class="cc-card-header">
                <h6 class="mb-0"><i class="bi bi-activity me-2"></i>BUSI</h6>
                <span class="status-badge status-confirmed">Available</span>
            </div>
            <div class="cc-card-body">
                <table class="table table-sm table-borderless mb-2">
                    <tr><td class="text-secondary fw-medium" style="width:35%">Full Name</td><td>Breast Ultrasound Images Dataset</td></tr>
                    <tr><td class="text-secondary fw-medium">Cancer Type</td><td>Breast Cancer (Ultrasound)</td></tr>
                    <tr><td class="text-secondary fw-medium">Images</td><td>780</td></tr>
                    <tr><td class="text-secondary fw-medium">Classes</td><td>3 (normal, benign, malignant)</td></tr>
                    <tr><td class="text-secondary fw-medium">Source</td><td><a href="https://www.kaggle.com/aryashah2k/breast-ultrasound-images-dataset" target="_blank" rel="noopener">Kaggle</a></td></tr>
                    <tr><td class="text-secondary fw-medium">Model</td><td>MobileNetV2</td></tr>
                    <tr><td class="text-secondary fw-medium">License</td><td>CC BY 4.0</td></tr>
                </table>
                <div class="bg-light rounded p-2 small">
                    <code>ai_service/datasets/raw/BUSI/</code>
                </div>
            </div>
        </div>
    </div>

    <!-- BreakHis -->
    <div class="col-md-6">
        <div class="cc-card h-100">
            <div class="cc-card-header">
                <h6 class="mb-0"><i class="bi bi-eyedropper me-2"></i>BreakHis</h6>
                <span class="status-badge status-confirmed">Available</span>
            </div>
            <div class="cc-card-body">
                <table class="table table-sm table-borderless mb-2">
                    <tr><td class="text-secondary fw-medium" style="width:35%">Full Name</td><td>Breast Cancer Histopathological Database</td></tr>
                    <tr><td class="text-secondary fw-medium">Cancer Type</td><td>Breast Cancer (Histopathology)</td></tr>
                    <tr><td class="text-secondary fw-medium">Images</td><td>7,909</td></tr>
                    <tr><td class="text-secondary fw-medium">Classes</td><td>2 binary (benign/malignant) × 8 subtypes</td></tr>
                    <tr><td class="text-secondary fw-medium">Source</td><td><a href="https://www.kaggle.com/ambarish/breakhis" target="_blank" rel="noopener">Kaggle</a></td></tr>
                    <tr><td class="text-secondary fw-medium">Model</td><td>EfficientNetB0</td></tr>
                    <tr><td class="text-secondary fw-medium">License</td><td>Academic use</td></tr>
                </table>
                <div class="bg-light rounded p-2 small">
                    <code>ai_service/datasets/raw/BreakHis/</code>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Download Guide -->
<div class="cc-card">
    <div class="cc-card-header">
        <h6 class="mb-0"><i class="bi bi-cloud-download me-2"></i>Dataset Download Guide</h6>
    </div>
    <div class="cc-card-body">
        <p class="text-secondary small mb-3">Use the Kaggle CLI to download datasets. Requires a free Kaggle account and API key (<code>~/.kaggle/kaggle.json</code>).</p>
        <pre class="bg-light p-3 rounded small"><code># Install Kaggle CLI
pip install kaggle

# Download HAM10000
kaggle datasets download -d kmader/skin-lesion-analysis-toward-melanoma-detection -p ai_service/datasets/raw/HAM10000 --unzip

# Download LC25000
kaggle datasets download -d andrewmvd/lung-and-colon-cancer-histopathological-images -p ai_service/datasets/raw/LC25000 --unzip

# Download BUSI
kaggle datasets download -d aryashah2k/breast-ultrasound-images-dataset -p ai_service/datasets/raw/BUSI --unzip

# Download BreakHis
kaggle datasets download -d ambarish/breakhis -p ai_service/datasets/raw/BreakHis --unzip</code></pre>
        <div class="alert alert-info small mb-0 mt-2 py-2">
            <i class="bi bi-info-circle me-1"></i>After downloading, run the corresponding training script from <code>ai_service/training/</code> to train and save each model.
        </div>
    </div>
</div>

