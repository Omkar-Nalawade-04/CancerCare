# CancerCare AI
## Intelligent Multi-Cancer Assessment and Healthcare Management System

> **Academic Research Demonstration** — Not a clinically validated medical device. All AI outputs are labelled EXPERIMENTAL and must be reviewed by qualified healthcare professionals.

---

## Table of Contents

1. [Project Overview](#1-project-overview)
2. [Prerequisites](#2-prerequisites)
3. [Local Setup — Step by Step](#3-local-setup--step-by-step)
   - [3.1 Clone the Repository](#31-clone-the-repository)
   - [3.2 Configure Environment](#32-configure-environment)
   - [3.3 Enable PHP Extensions](#33-enable-php-extensions)
   - [3.4 Set Up the Database](#34-set-up-the-database)
   - [3.5 Start the PHP Dev Server](#35-start-the-php-dev-server)
   - [3.6 Start the Python AI Service](#36-start-the-python-ai-service)
4. [Default Test Accounts](#4-default-test-accounts)
5. [AI Model Training](#5-ai-model-training)
6. [Docker (Local Containerised Run)](#6-docker-local-containerised-run)
7. [Deployment — Railway](#7-deployment--railway)
8. [Project Structure](#8-project-structure)
9. [Technology Stack](#9-technology-stack)
10. [Security Notes](#10-security-notes)
11. [Medical Disclaimer](#11-medical-disclaimer)

---

## 1. Project Overview

CancerCare AI is a full-stack academic healthcare web application combining:

- **Multi-role portal** — Patient, Doctor, Administrator dashboards
- **AI-assisted cancer image assessment** — Skin, Lung, Colon, Breast (histopathology & ultrasound)
- **Medical report management** — Upload, generate PDF, doctor review
- **Prescription & appointment system** — Full workflow from booking to notes
- **Secure document storage** — Auth-gated private file serving
- **Audit log** — Every action tracked for academic review

---

## 2. Prerequisites

| Tool | Version | Notes |
|------|---------|-------|
| PHP | 8.3 | Extensions: `pdo_mysql`, `gd`, `curl`, `openssl`, `bcmath`, `zip` |
| MySQL | 8.0 | Running as a service |
| Python | 3.10+ | 3.11 recommended for TensorFlow |
| pip packages | see below | FastAPI, TensorFlow, PyMuPDF, etc. |
| Git | any | For version control |
| Docker (optional) | 20+ | For containerised run |

---

## 3. Local Setup — Step by Step

### 3.1 Clone the Repository

```bash
git clone https://github.com/YOUR_USERNAME/cancercare-ai.git
cd cancercare-ai
```

### 3.2 Configure Environment

```powershell
# Windows PowerShell
Copy-Item .env.example .env
notepad .env
```

Edit `.env` and set your MySQL password:

```
DB_PASSWORD=your_mysql_root_password
```

> All other defaults work for local development.

### 3.3 Enable PHP Extensions

**Windows (winget install of PHP 8.3):**

```powershell
$phpDir = "C:\Users\$env:USERNAME\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe"

# If php.ini doesn't exist yet:
Copy-Item "$phpDir\php.ini-development" "$phpDir\php.ini"

# Enable required extensions (uncomment the lines):
(Get-Content "$phpDir\php.ini") `
  -replace ';extension=pdo_mysql',  'extension=pdo_mysql'  `
  -replace ';extension=openssl',    'extension=openssl'    `
  -replace ';extension=curl',       'extension=curl'       `
  -replace ';extension=gd',         'extension=gd'         `
  -replace ';extension=zip',        'extension=zip'        `
  -replace ';extension=bcmath',     'extension=bcmath'     `
  | Set-Content "$phpDir\php.ini"
```

Verify:

```powershell
& "$phpDir\php.exe" -m | Select-String "pdo_mysql","gd","curl","openssl"
```

### 3.4 Set Up the Database

```powershell
$mysql = "C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe"
$pass  = "your_mysql_root_password"

# Create database and schema
& $mysql -u root -p"$pass" -e "CREATE DATABASE IF NOT EXISTS cancercare_ai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
& $mysql -u root -p"$pass" cancercare_ai < "database\schema.sql"

# Insert seed data (admin, doctors, patients)
& $mysql -u root -p"$pass" cancercare_ai < "database\seed.sql"
```

### 3.5 Start the PHP Dev Server

```powershell
$php = "C:\Users\$env:USERNAME\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe"

cd "public"
& $php -S 127.0.0.1:8080
```

Open **http://127.0.0.1:8080** in your browser.

### 3.6 Start the Python AI Service

Open a **second terminal** window:

```powershell
cd "ai_service"
python -m pip install -r requirements.txt    # first time only

python -m uvicorn main:app --host 127.0.0.1 --port 8000 --reload
```

Verify at **http://127.0.0.1:8000/health** — you should see `{"status": "ok"}`.

> **Note:** Without trained model weights the API returns `model_weights_unavailable` gracefully. See Section 5 to train models.

---

## 4. Default Test Accounts

All accounts use the password: **`Password@123`**

| Role | Email | Notes |
|------|-------|-------|
| Admin | `admin@cancercare.local` | Full system access |
| Doctor | `dr.elena@cancercare.local` | Dermatologic Oncology, verified |
| Doctor | `dr.marcus@cancercare.local` | Pulmonary & Breast, verified |
| Patient | `patient.john@cancercare.local` | Assigned to both doctors |
| Patient | `patient.sarah@cancercare.local` | Assigned to Dr. Elena |

> Change all passwords immediately in any shared or deployed environment.

---

## 5. AI Model Training

Training requires TensorFlow and the corresponding datasets.

### Install TensorFlow

```bash
pip install tensorflow
```

### Download Datasets (Kaggle CLI required)

```bash
pip install kaggle
# Place your Kaggle API key at ~/.kaggle/kaggle.json

# HAM10000 — Skin lesion
kaggle datasets download -d kmader/skin-lesion-analysis-toward-melanoma-detection \
  -p ai_service/datasets/raw/HAM10000 --unzip

# LC25000 — Lung & colon histopathology
kaggle datasets download -d andrewmvd/lung-and-colon-cancer-histopathological-images \
  -p ai_service/datasets/raw/LC25000 --unzip

# BUSI — Breast ultrasound
kaggle datasets download -d aryashah2k/breast-ultrasound-images-dataset \
  -p ai_service/datasets/raw/BUSI --unzip

# BreakHis — Breast histopathology
kaggle datasets download -d ambarish/breakhis \
  -p ai_service/datasets/raw/BreakHis --unzip
```

### Train Each Model

```bash
cd ai_service

python training/train_ham10000.py    # Skin — MobileNetV2
python training/train_lc25000.py     # Lung/Colon — EfficientNetB0
python training/train_busi.py        # Breast ultrasound — MobileNetV2
python training/train_breakhis.py    # Breast histopathology — EfficientNetB0
```

Trained models are saved to `ai_service/saved_models/<model_name>/`.

### Run AI Service Tests

```bash
cd ai_service
python -m pytest tests/ -v
```

---

## 6. Docker (Local Containerised Run)

```bash
# Build and start all services (PHP + Python + MySQL)
docker compose up --build

# App:        http://localhost
# AI service: http://localhost:8000
# MySQL:      localhost:3306
```

Stop with `Ctrl+C`, then:

```bash
docker compose down
```

> Database data persists in the `mysql_data` Docker volume.

---

## 7. Deployment — Railway

### Services to Deploy

Deploy as **two separate Railway services** from the same repository:

#### Service 1 — PHP App

- **Source:** Root of repo
- **Dockerfile:** `Dockerfile.php`
- **Port:** 80

#### Service 2 — Python AI

- **Source:** Root of repo
- **Dockerfile:** `Dockerfile.python`
- **Port:** 8000

#### Database

Use **Railway MySQL Plugin** (provisioned automatically).

### Environment Variables (Railway)

Set these in each service's Railway environment settings:

**PHP App Service:**

```
APP_ENV=production
APP_DEBUG=false
APP_SECRET=<generate a strong random secret>
APP_URL=https://<your-railway-php-domain>

DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}

AI_SERVICE_URL=https://<your-railway-python-domain>
AI_SERVICE_SECRET=<same value as Python service>
STORAGE_PATH=/var/www/storage/private
```

**Python AI Service:**

```
AI_SERVICE_SECRET=<strong shared secret — same as PHP service>
```

### After Deploy

Run the schema and seed on Railway MySQL:

```bash
# Using Railway CLI
railway run --service cancercare-php -- \
  mysql -h $MYSQLHOST -u $MYSQLUSER -p$MYSQLPASSWORD $MYSQLDATABASE < database/schema.sql
railway run --service cancercare-php -- \
  mysql -h $MYSQLHOST -u $MYSQLUSER -p$MYSQLPASSWORD $MYSQLDATABASE < database/seed.sql
```

---

## 8. Project Structure

```
cancercare-ai/
├── public/                   # Web root (Apache/PHP built-in server points here)
│   ├── index.php             # Front controller — all requests enter here
│   ├── .htaccess             # mod_rewrite + security headers
│   └── assets/
│       ├── css/
│       │   ├── design-system.css
│       │   ├── dashboard.css
│       │   └── landing.css
│       ├── js/
│       │   ├── app.js
│       │   ├── auth.js
│       │   └── assessment-upload.js
│       └── images/
│           └── logo.svg
│
├── src/                      # PHP application source
│   ├── Config/               # AppConfig, Database (PDO singleton)
│   ├── Controllers/          # AuthController, PatientController, DoctorController,
│   │                         # AdminController, AssessmentController, etc.
│   ├── Core/                 # Router, Request, Response, Session, View, helpers
│   ├── Middleware/           # AuthMiddleware, CsrfMiddleware, RateLimiter
│   └── Services/             # AuditLogger, FileStorageService, AIServiceClient,
│                             # NotificationService, PDFReportGenerator
│
├── views/                    # PHP view templates
│   ├── layouts/              # base.php, auth.php, portal.php
│   ├── landing/              # index.php
│   ├── auth/                 # login.php, register_patient.php, register_doctor.php
│   ├── patient/              # dashboard, assessments, reports, prescriptions, ...
│   ├── doctor/               # dashboard, patients, assessments, reports, ...
│   ├── admin/                # dashboard, doctors, patients, models, datasets, ...
│   └── shared/               # notifications.php
│
├── ai_service/               # Python FastAPI microservice
│   ├── main.py               # FastAPI app — /health, /models, /assess, /parse-pdf
│   ├── requirements.txt
│   ├── training/
│   │   ├── train_ham10000.py
│   │   ├── train_lc25000.py
│   │   ├── train_busi.py
│   │   ├── train_breakhis.py
│   │   └── evaluate_metrics.py
│   ├── saved_models/         # Trained .keras weights go here (gitignored)
│   ├── datasets/             # Raw datasets go here (gitignored)
│   └── tests/
│       └── test_inference.py
│
├── database/
│   ├── schema.sql            # Full 20-table DDL
│   └── seed.sql              # Test accounts + sample data
│
├── storage/
│   └── private/              # Auth-gated file storage (never public)
│       └── .htaccess         # deny all
│
├── .env                      # Local environment (gitignored)
├── .env.example              # Template
├── .gitignore
├── Dockerfile.php
├── Dockerfile.python
├── docker-compose.yml
└── README.md
```

---

## 9. Technology Stack

| Layer | Technology |
|-------|-----------|
| Frontend | HTML5, CSS3, Bootstrap 5, Vanilla JS, Chart.js, Bootstrap Icons |
| Backend | Core PHP 8.3, PDO, PHP Sessions |
| Database | MySQL 8.0 |
| AI Service | Python 3.10+, FastAPI, TensorFlow/Keras, Scikit-learn, Pillow, PyMuPDF |
| AI Models | MobileNetV2, EfficientNetB0 (Transfer Learning) |
| Deployment | Docker, Railway |
| Version Control | Git, GitHub |

---

## 10. Security Notes

- CSRF tokens on all POST/PATCH/DELETE forms
- Rate-limited login (5 attempts / 15 min lockout)
- Bcrypt password hashing (cost 12)
- Private file storage — served only via authenticated PHP proxy
- Role-based access: patients cannot access other patients' records; doctors cannot access unassigned patients
- MIME-type validation on all uploaded files
- SQL injection prevention via PDO prepared statements
- Secure session configuration (httponly, samesite=Lax, regenerated on login)
- Security headers via `.htaccess` (X-Frame-Options, X-Content-Type-Options, etc.)
- Audit log for all sensitive actions

---

## 11. Medical Disclaimer

> This software is developed strictly for **academic research and educational demonstration** purposes.
>
> - It is **not** a certified medical device.
> - AI-generated assessments are **experimental** and must **never** be used as the sole basis for any clinical decision.
> - All medical decisions must be made by **qualified, licensed healthcare professionals**.
> - The developers make **no warranty** of diagnostic accuracy.
> - Cancer screening requires validated clinical tools and professional evaluation.

---

*CancerCare AI — Academic Project | Built with PHP 8.3 + Python FastAPI + MySQL 8*

