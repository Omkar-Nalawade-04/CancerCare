<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\View;

class LandingController
{
    public function index(): void
    {
        $cancerTypes = [];
        try {
            $pdo = Database::getConnection();
            $cancerTypes = $pdo->query("SELECT code, name, supported_modality, description FROM cancer_types WHERE is_active = 1 ORDER BY id ASC")->fetchAll();
        } catch (\Throwable) {
            // Fallback static metadata for landing page when DB is not yet initialized
            $cancerTypes = [
                ['code' => 'skin_lesion', 'name' => 'Skin Cancer (Dermoscopy)', 'supported_modality' => 'Dermoscopy', 'description' => 'Experimental classification of pigmented skin lesions across 7 HAM10000 categories.'],
                ['code' => 'lung_colon_histo', 'name' => 'Lung & Colon Cancer (Histopathology)', 'supported_modality' => 'Histopathology', 'description' => 'Histopathological tissue patch classification across 5 lung and colon classes.'],
                ['code' => 'breast_ultrasound', 'name' => 'Breast Cancer (Ultrasound)', 'supported_modality' => 'Ultrasound', 'description' => 'Breast ultrasound lesion classification into normal, benign, or malignant categories.'],
                ['code' => 'breast_histo', 'name' => 'Breast Cancer (Histopathology)', 'supported_modality' => 'Histopathology', 'description' => 'Breast tumor histopathology subtype classification (BreakHis benign vs malignant).'],
                ['code' => 'brain_mri', 'name' => 'Brain Tumor (MRI Research Module)', 'supported_modality' => 'MRI', 'description' => 'Experimental Brain MRI slice research module (BraTS).'],
            ];
        }

        View::render('landing/index', [
            'pageTitle'   => 'CancerCare AI — Smarter Healthcare. Better Patient Experiences.',
            'cancerTypes' => $cancerTypes,
        ], 'base');
    }
}

