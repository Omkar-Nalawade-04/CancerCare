-- CancerCare AI - Normalized MySQL 8 Database Schema
-- Intelligent Multi-Cancer Assessment and Healthcare Management System

CREATE DATABASE IF NOT EXISTS cancercare_ai
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE cancercare_ai;

-- 1. Users (Core Authentication & Role Identity)
CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(191) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('patient', 'doctor', 'admin') NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    phone VARCHAR(30) NULL,
    status ENUM('pending', 'active', 'suspended', 'rejected') NOT NULL DEFAULT 'active',
    last_login_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role_status (role, status)
) ENGINE=InnoDB;

-- 2. Patients
CREATE TABLE IF NOT EXISTS patients (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL UNIQUE,
    patient_code VARCHAR(32) NOT NULL UNIQUE,
    date_of_birth DATE NULL,
    gender ENUM('male', 'female', 'other', 'prefer_not_to_say') NULL,
    blood_group VARCHAR(10) NULL,
    height_cm DECIMAL(5,1) NULL,
    weight_kg DECIMAL(5,1) NULL,
    blood_sugar VARCHAR(50) NULL,
    blood_pressure VARCHAR(30) NULL,
    allergies TEXT NULL,
    chronic_conditions TEXT NULL,
    emergency_contact_name VARCHAR(150) NULL,
    emergency_contact_phone VARCHAR(30) NULL,
    address TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_patients_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. Doctors
CREATE TABLE IF NOT EXISTS doctors (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL UNIQUE,
    doctor_code VARCHAR(32) NOT NULL UNIQUE,
    medical_license_number VARCHAR(100) NOT NULL UNIQUE,
    specialization VARCHAR(150) NOT NULL,
    hospital_affiliation VARCHAR(200) NULL,
    years_of_experience INT UNSIGNED NOT NULL DEFAULT 0,
    verification_status ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
    biography TEXT NULL,
    consultation_hours VARCHAR(200) NULL,
    verified_by BIGINT UNSIGNED NULL,
    verified_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_doctors_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_doctors_verified_by FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_doctors_verification (verification_status, specialization)
) ENGINE=InnoDB;

-- 4. Doctor-Patient Assignments
CREATE TABLE IF NOT EXISTS doctor_patient (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    doctor_id BIGINT UNSIGNED NOT NULL,
    patient_id BIGINT UNSIGNED NOT NULL,
    assigned_by BIGINT UNSIGNED NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_doctor_patient (doctor_id, patient_id),
    CONSTRAINT fk_dp_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    CONSTRAINT fk_dp_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    CONSTRAINT fk_dp_assigned_by FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 5. Uploaded Files (Private Storage Metadata)
CREATE TABLE IF NOT EXISTS uploaded_files (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    file_uuid VARCHAR(64) NOT NULL UNIQUE,
    uploaded_by BIGINT UNSIGNED NOT NULL,
    patient_id BIGINT UNSIGNED NULL,
    original_filename VARCHAR(255) NOT NULL,
    stored_filename VARCHAR(255) NOT NULL,
    storage_subdir VARCHAR(100) NOT NULL,
    mime_type VARCHAR(120) NOT NULL,
    file_size_bytes BIGINT UNSIGNED NOT NULL,
    sha256_hash CHAR(64) NOT NULL,
    file_category ENUM('medical_image', 'medical_report_pdf', 'prescription_pdf', 'assessment_summary_pdf', 'other') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_files_uploader FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_files_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    INDEX idx_files_patient_cat (patient_id, file_category)
) ENGINE=InnoDB;

-- 6. Cancer Types
CREATE TABLE IF NOT EXISTS cancer_types (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    supported_modality VARCHAR(100) NOT NULL,
    allowed_mime_types VARCHAR(255) NOT NULL DEFAULT 'image/jpeg,image/png',
    description TEXT NULL,
    clinical_guidance TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 7. Datasets
CREATE TABLE IF NOT EXISTS datasets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cancer_type_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL UNIQUE,
    source_citation TEXT NOT NULL,
    license_info VARCHAR(255) NOT NULL,
    image_modality VARCHAR(100) NOT NULL,
    total_classes INT UNSIGNED NOT NULL,
    class_labels_json JSON NOT NULL,
    total_samples INT UNSIGNED NOT NULL DEFAULT 0,
    preprocessing_notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_datasets_cancer_type FOREIGN KEY (cancer_type_id) REFERENCES cancer_types(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. AI Models Registry
CREATE TABLE IF NOT EXISTS ai_models (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cancer_type_id BIGINT UNSIGNED NOT NULL,
    dataset_id BIGINT UNSIGNED NOT NULL,
    model_key VARCHAR(80) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    architecture VARCHAR(100) NOT NULL,
    version VARCHAR(32) NOT NULL,
    input_shape VARCHAR(40) NOT NULL DEFAULT '224x224x3',
    artifact_path VARCHAR(255) NOT NULL,
    metrics_json JSON NULL,
    limitations TEXT NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_models_cancer_type FOREIGN KEY (cancer_type_id) REFERENCES cancer_types(id) ON DELETE CASCADE,
    CONSTRAINT fk_models_dataset FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE,
    INDEX idx_models_active (cancer_type_id, is_active)
) ENGINE=InnoDB;

-- 9. Assessments
CREATE TABLE IF NOT EXISTS assessments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    assessment_code VARCHAR(40) NOT NULL UNIQUE,
    patient_id BIGINT UNSIGNED NOT NULL,
    doctor_id BIGINT UNSIGNED NULL,
    cancer_type_id BIGINT UNSIGNED NOT NULL,
    ai_model_id BIGINT UNSIGNED NOT NULL,
    image_file_id BIGINT UNSIGNED NOT NULL,
    image_modality VARCHAR(80) NOT NULL,
    status ENUM('queued', 'processing', 'completed', 'failed', 'doctor_reviewed') NOT NULL DEFAULT 'queued',
    is_experimental TINYINT(1) NOT NULL DEFAULT 1,
    patient_notes TEXT NULL,
    doctor_clinical_assessment TEXT NULL,
    doctor_review_notes TEXT NULL,
    review_requested_at TIMESTAMP NULL,
    reviewed_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_assess_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    CONSTRAINT fk_assess_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE SET NULL,
    CONSTRAINT fk_assess_cancer_type FOREIGN KEY (cancer_type_id) REFERENCES cancer_types(id),
    CONSTRAINT fk_assess_model FOREIGN KEY (ai_model_id) REFERENCES ai_models(id),
    CONSTRAINT fk_assess_file FOREIGN KEY (image_file_id) REFERENCES uploaded_files(id),
    INDEX idx_assess_patient_status (patient_id, status),
    INDEX idx_assess_doctor_status (doctor_id, status)
) ENGINE=InnoDB;

-- 10. Assessment Results (Experimental AI Output)
CREATE TABLE IF NOT EXISTS assessment_results (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    assessment_id BIGINT UNSIGNED NOT NULL UNIQUE,
    predicted_class VARCHAR(150) NOT NULL,
    confidence_score DECIMAL(5,4) NOT NULL,
    class_probabilities_json JSON NOT NULL,
    model_version_used VARCHAR(50) NOT NULL,
    processing_time_ms INT UNSIGNED NOT NULL DEFAULT 0,
    experimental_disclaimer TEXT NOT NULL,
    raw_response_json JSON NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_results_assessment FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 11. Appointments
CREATE TABLE IF NOT EXISTS appointments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    appointment_code VARCHAR(40) NOT NULL UNIQUE,
    patient_id BIGINT UNSIGNED NOT NULL,
    doctor_id BIGINT UNSIGNED NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('requested', 'approved', 'completed', 'cancelled', 'rejected') NOT NULL DEFAULT 'requested',
    cancellation_reason TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_appt_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    CONSTRAINT fk_appt_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    INDEX idx_appt_doctor_date (doctor_id, appointment_date, status),
    INDEX idx_appt_patient_date (patient_id, appointment_date, status)
) ENGINE=InnoDB;

-- 12. Medical Records (Longitudinal Patient History Events)
CREATE TABLE IF NOT EXISTS medical_records (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id BIGINT UNSIGNED NOT NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    record_type ENUM('assessment', 'medical_report', 'prescription', 'consultation', 'history_entry') NOT NULL,
    reference_id BIGINT UNSIGNED NULL,
    title VARCHAR(200) NOT NULL,
    summary TEXT NULL,
    record_date DATE NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_medrec_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    CONSTRAINT fk_medrec_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_medrec_patient_date (patient_id, record_date)
) ENGINE=InnoDB;

-- 13. Medical Reports (Uploaded/Published PDFs + OCR/Extracted Metadata)
CREATE TABLE IF NOT EXISTS medical_reports (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    report_code VARCHAR(40) NOT NULL UNIQUE,
    patient_id BIGINT UNSIGNED NOT NULL,
    uploaded_by BIGINT UNSIGNED NOT NULL,
    doctor_id BIGINT UNSIGNED NULL,
    file_id BIGINT UNSIGNED NOT NULL,
    report_title VARCHAR(200) NOT NULL,
    report_category VARCHAR(100) NOT NULL,
    report_date DATE NOT NULL,
    description TEXT NULL,
    extracted_text LONGTEXT NULL,
    extracted_metadata_json JSON NULL,
    doctor_notes TEXT NULL,
    status ENUM('pending_review', 'reviewed', 'published', 'archived') NOT NULL DEFAULT 'pending_review',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_reports_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    CONSTRAINT fk_reports_uploader FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_reports_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE SET NULL,
    CONSTRAINT fk_reports_file FOREIGN KEY (file_id) REFERENCES uploaded_files(id),
    INDEX idx_reports_patient_status (patient_id, status)
) ENGINE=InnoDB;

-- 14. Document Versions (Audit & Versioning for Medical Reports)
CREATE TABLE IF NOT EXISTS document_versions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    medical_report_id BIGINT UNSIGNED NOT NULL,
    version_number INT UNSIGNED NOT NULL DEFAULT 1,
    file_id BIGINT UNSIGNED NOT NULL,
    modified_by BIGINT UNSIGNED NOT NULL,
    change_summary VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_docver_report FOREIGN KEY (medical_report_id) REFERENCES medical_reports(id) ON DELETE CASCADE,
    CONSTRAINT fk_docver_file FOREIGN KEY (file_id) REFERENCES uploaded_files(id),
    CONSTRAINT fk_docver_user FOREIGN KEY (modified_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- 15. Prescriptions
CREATE TABLE IF NOT EXISTS prescriptions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    prescription_code VARCHAR(40) NOT NULL UNIQUE,
    patient_id BIGINT UNSIGNED NOT NULL,
    doctor_id BIGINT UNSIGNED NOT NULL,
    appointment_id BIGINT UNSIGNED NULL,
    prescription_date DATE NOT NULL,
    follow_up_date DATE NULL,
    additional_notes TEXT NULL,
    pdf_file_id BIGINT UNSIGNED NULL,
    status ENUM('active', 'completed', 'cancelled') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_rx_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    CONSTRAINT fk_rx_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    CONSTRAINT fk_rx_appt FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
    CONSTRAINT fk_rx_pdf FOREIGN KEY (pdf_file_id) REFERENCES uploaded_files(id) ON DELETE SET NULL,
    INDEX idx_rx_patient (patient_id, prescription_date)
) ENGINE=InnoDB;

-- 16. Prescription Items (Multiple Medicines per Prescription)
CREATE TABLE IF NOT EXISTS prescription_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    prescription_id BIGINT UNSIGNED NOT NULL,
    medicine_name VARCHAR(180) NOT NULL,
    dosage VARCHAR(100) NOT NULL,
    frequency VARCHAR(100) NOT NULL,
    duration VARCHAR(100) NOT NULL,
    instructions TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_rxitem_rx FOREIGN KEY (prescription_id) REFERENCES prescriptions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 17. Consultation Notes
CREATE TABLE IF NOT EXISTS consultation_notes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    appointment_id BIGINT UNSIGNED NULL,
    patient_id BIGINT UNSIGNED NOT NULL,
    doctor_id BIGINT UNSIGNED NOT NULL,
    consultation_date DATE NOT NULL,
    patient_concerns TEXT NOT NULL,
    clinical_observations TEXT NOT NULL,
    doctor_assessment TEXT NOT NULL,
    recommended_followup TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_notes_appt FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
    CONSTRAINT fk_notes_patient FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    CONSTRAINT fk_notes_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    INDEX idx_notes_patient (patient_id, consultation_date)
) ENGINE=InnoDB;

-- 18. Notifications
CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    message TEXT NOT NULL,
    category ENUM('assessment', 'report', 'prescription', 'appointment', 'consultation', 'system') NOT NULL DEFAULT 'system',
    link_url VARCHAR(255) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_notif_user_read (user_id, is_read, created_at)
) ENGINE=InnoDB;

-- 19. Audit Logs (Security & Compliance Trail)
CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(80) NULL,
    entity_id BIGINT UNSIGNED NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    details_json JSON NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_audit_user_action (user_id, action, created_at)
) ENGINE=InnoDB;

-- 20. Login Attempts (Rate Limiting)
CREATE TABLE IF NOT EXISTS login_attempts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(191) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    was_successful TINYINT(1) NOT NULL DEFAULT 0,
    INDEX idx_login_attempts_lookup (email, ip_address, attempted_at)
) ENGINE=InnoDB;

