-- CancerCare AI - Synthetic Academic Seed Data
-- Note: All records below are clearly labelled synthetic academic records for testing and demonstration.
-- Default test password for all synthetic demo accounts: Password@123

USE cancercare_ai;

-- 1. Users (Admin, Verified Doctors, Pending Doctor, Patients)
INSERT INTO users (id, email, password_hash, role, first_name, last_name, phone, status) VALUES
(1, 'admin@cancercare.local', '$2y$10$MO5NmfNtiUBT6/gyuEkvd.mlJV4yYgmNJQjAWVM5puYcydj7PQjuG', 'admin', 'System', 'Administrator', '+1-555-0100', 'active'),
(2, 'dr.elena@cancercare.local', '$2y$10$MO5NmfNtiUBT6/gyuEkvd.mlJV4yYgmNJQjAWVM5puYcydj7PQjuG', 'doctor', 'Elena', 'Vance', '+1-555-0101', 'active'),
(3, 'dr.marcus@cancercare.local', '$2y$10$MO5NmfNtiUBT6/gyuEkvd.mlJV4yYgmNJQjAWVM5puYcydj7PQjuG', 'doctor', 'Marcus', 'Chen', '+1-555-0102', 'active'),
(4, 'dr.pending@cancercare.local', '$2y$10$MO5NmfNtiUBT6/gyuEkvd.mlJV4yYgmNJQjAWVM5puYcydj7PQjuG', 'doctor', 'Priya', 'Nair', '+1-555-0103', 'pending'),
(5, 'patient.john@cancercare.local', '$2y$10$MO5NmfNtiUBT6/gyuEkvd.mlJV4yYgmNJQjAWVM5puYcydj7PQjuG', 'patient', 'John', 'Doe', '+1-555-0201', 'active'),
(6, 'patient.sarah@cancercare.local', '$2y$10$MO5NmfNtiUBT6/gyuEkvd.mlJV4yYgmNJQjAWVM5puYcydj7PQjuG', 'patient', 'Sarah', 'Jenkins', '+1-555-0202', 'active');

-- 2. Patients
INSERT INTO patients (id, user_id, patient_code, date_of_birth, gender, blood_group, allergies, chronic_conditions, emergency_contact_name, emergency_contact_phone, address) VALUES
(1, 5, 'PAT-2026-0001', '1984-05-14', 'male', 'O+', 'Penicillin (mild rash)', 'Hypertension (controlled)', 'Jane Doe', '+1-555-0299', '104 Oakwood Ave, Academic Demo City'),
(2, 6, 'PAT-2026-0002', '1979-11-22', 'female', 'A+', 'None reported', 'Type 2 Diabetes', 'Michael Jenkins', '+1-555-0288', '218 Pinecrest Rd, Academic Demo City');

-- 3. Doctors
INSERT INTO doctors (id, user_id, doctor_code, medical_license_number, specialization, hospital_affiliation, years_of_experience, verification_status, biography, consultation_hours, verified_by, verified_at) VALUES
(1, 2, 'DOC-2026-0001', 'MED-LIC-88412', 'Dermatologic Oncology', 'University Research Medical Center', 12, 'verified', 'Board-certified specialist in dermoscopic skin lesion evaluation and melanoma screening research.', 'Mon-Fri 09:00 AM - 04:00 PM', 1, NOW()),
(2, 3, 'DOC-2026-0002', 'MED-LIC-99204', 'Pulmonary & Breast Pathology', 'St. Jude Academic Hospital', 9, 'verified', 'Specializing in thoracic histopathology, breast ultrasound diagnostics, and multidisciplinary oncology care.', 'Mon-Thu 10:00 AM - 05:00 PM', 1, NOW()),
(3, 4, 'DOC-2026-0003', 'MED-LIC-77129', 'Neuro-Oncology', 'Metropolitan Teaching Hospital', 6, 'pending', 'Research clinician focusing on MRI brain lesion imaging and neuro-oncology assessment.', 'Tue-Fri 09:00 AM - 03:00 PM', NULL, NULL);

-- 4. Doctor-Patient Assignments
INSERT INTO doctor_patient (doctor_id, patient_id, assigned_by, status) VALUES
(1, 1, 1, 'active'),
(2, 1, 1, 'active'),
(2, 2, 1, 'active');

-- 5. Cancer Types
INSERT INTO cancer_types (id, code, name, supported_modality, allowed_mime_types, description, clinical_guidance, is_active) VALUES
(1, 'skin_lesion', 'Skin Cancer (Dermoscopy)', 'Dermoscopy', 'image/jpeg,image/png', 'Experimental classification of pigmented skin lesions across 7 HAM10000 categories.', 'Upload a well-lit, focused dermoscopic JPEG or PNG image of the skin lesion.', 1),
(2, 'lung_colon_histo', 'Lung & Colon Cancer (Histopathology)', 'Histopathology', 'image/jpeg,image/png', 'Histopathological tissue patch classification across 5 lung and colon tissue classes.', 'Upload a microscopic H&E stained tissue patch image (JPEG/PNG).', 1),
(3, 'breast_ultrasound', 'Breast Cancer (Ultrasound)', 'Ultrasound', 'image/jpeg,image/png', 'Breast ultrasound lesion classification into normal, benign, or malignant categories.', 'Upload a clean grayscale/RGB breast ultrasound scan without patient-identifying text overlays.', 1),
(4, 'breast_histo', 'Breast Cancer (Histopathology)', 'Histopathology', 'image/jpeg,image/png', 'Breast tumor histopathology subtype classification (BreakHis benign vs malignant).', 'Upload a microscopic breast biopsy histopathology image.', 1),
(5, 'brain_mri', 'Brain Tumor (MRI Research Module)', 'MRI', 'image/jpeg,image/png', 'Experimental Brain MRI slice research module (BraTS).', 'Upload an axial T1/T2/FLAIR brain MRI slice image (JPEG/PNG) for preliminary research analysis.', 1);

-- 6. Datasets
INSERT INTO datasets (id, cancer_type_id, name, source_citation, license_info, image_modality, total_classes, class_labels_json, total_samples, preprocessing_notes) VALUES
(1, 1, 'HAM10000', 'Tschandl, P., Rosendahl, C. & Kittler, H. The HAM10000 dataset, a large collection of multi-source dermatoscopic images of common pigmented skin lesions. Sci Data 5, 180161 (2018).', 'CC BY-NC 4.0 (Academic Research)', 'Dermoscopy', 7, '["akiec", "bcc", "bkl", "df", "mel", "nv", "vasc"]', 10015, 'Resized to 224x224, MobileNetV2 [-1, 1] normalization, stratified train/val/test split.'),
(2, 2, 'LC25000', 'Borkowski AA, Bui MM, Thomas LB, Wilson CP, DeLand LA, Mastorides SM. Lung and Colon Cancer Histopathological Image Dataset (LC25000). arXiv:1912.12142 (2019).', 'CC BY 4.0', 'Histopathology', 5, '["colon_aca", "colon_bnt", "lung_aca", "lung_bnt", "lung_scc"]', 25000, 'Resized to 224x224, EfficientNetB0 preprocessing, 70/15/15 split.'),
(3, 3, 'BUSI', 'Al-Dhabyani W, Gomaa M, Khaled H, Fahmy A. Dataset of breast ultrasound images. Data in Brief. 2020;28:104863.', 'CC BY 4.0', 'Ultrasound', 3, '["benign", "malignant", "normal"]', 780, 'CLAHE contrast enhancement + 224x224 RGB scaling.'),
(4, 4, 'BreakHis', 'Spanhol, F., Oliveira, L. S., Petitjean, C., Heutte, L., A Dataset for Breast Cancer Histopathological Image Classification, IEEE TBME, 2016.', 'Academic Research License', 'Histopathology', 2, '["benign", "malignant"]', 7909, 'Patient-level split to prevent data leakage, 224x224 resize.'),
(5, 5, 'BraTS', 'Menze et al., The Multimodal Brain Tumor Image Segmentation Benchmark (BRATS), IEEE TMI, 2015.', 'CC BY-NC-SA 4.0', 'MRI', 2, '["no_tumor_slice", "tumor_present_slice"]', 2000, 'Axial slice extraction and intensity min-max normalization.');

-- 7. AI Models
INSERT INTO ai_models (id, cancer_type_id, dataset_id, model_key, name, architecture, version, input_shape, artifact_path, metrics_json, limitations, is_active) VALUES
(1, 1, 1, 'ham10000_mobilenetv2_v1', 'HAM10000 Dermoscopy Classifier', 'MobileNetV2 (Transfer Learning)', '1.0.0', '224x224x3', 'saved_models/ham10000_mobilenetv2_v1/model.keras', '{"note": "Run training/train_ham10000.py on HAM10000 dataset to populate evaluated metrics."}', 'Trained on retrospective dermoscopic images; cannot replace biopsy or clinical dermatologic exam.', 1),
(2, 2, 2, 'lc25000_efficientnetb0_v1', 'LC25000 Lung & Colon Histo Classifier', 'EfficientNetB0 (Transfer Learning)', '1.0.0', '224x224x3', 'saved_models/lc25000_efficientnetb0_v1/model.keras', '{"note": "Run training/train_lc25000.py on LC25000 dataset to populate evaluated metrics."}', 'Evaluates 224x224 H&E patches only; requires full-slide pathologist review.', 1),
(3, 3, 3, 'busi_mobilenetv2_v1', 'BUSI Breast Ultrasound Classifier', 'MobileNetV2 (Transfer Learning)', '1.0.0', '224x224x3', 'saved_models/busi_mobilenetv2_v1/model.keras', '{"note": "Run training/train_busi.py on BUSI dataset to populate evaluated metrics."}', 'Ultrasound speckle noise and transducer differences may impact confidence.', 1),
(4, 4, 4, 'breakhis_efficientnetb0_v1', 'BreakHis Breast Histopathology Classifier', 'EfficientNetB0 (Transfer Learning)', '1.0.0', '224x224x3', 'saved_models/breakhis_efficientnetb0_v1/model.keras', '{"note": "Awaiting BreakHis training run."}', 'Trained on specific magnification levels; experimental research only.', 1),
(5, 5, 5, 'brats_mri_v1', 'BraTS Brain MRI Research Module', 'CNN Feature Analyzer', '0.9.0-research', '224x224x3', 'saved_models/brats_mri_v1/model.keras', '{"note": "Research module - segmentation under development."}', '2D slice research prototype; not for clinical neuro-oncology diagnosis.', 1);

-- 8. Sample Synthetic Appointments
INSERT INTO appointments (appointment_code, patient_id, doctor_id, appointment_date, appointment_time, reason, status) VALUES
('APT-2026-0001', 1, 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '10:30:00', 'Follow-up dermoscopic skin lesion review (Synthetic Demo)', 'approved'),
('APT-2026-0002', 2, 2, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '14:00:00', 'Initial breast ultrasound report consultation (Synthetic Demo)', 'requested');

-- 9. Sample Notifications
INSERT INTO notifications (user_id, title, message, category, link_url, is_read) VALUES
(5, 'Appointment Approved', 'Dr. Elena Vance approved your upcoming consultation.', 'appointment', '/patient/appointments', 0),
(2, 'New Patient Assigned', 'Patient John Doe (PAT-2026-0001) has been assigned to your care.', 'system', '/doctor/patients', 0),
(1, 'Doctor Verification Pending', 'Dr. Priya Nair submitted registration awaiting license verification.', 'system', '/admin/doctors', 0);

