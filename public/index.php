<?php
declare(strict_types=1);

// ── Bootstrap ────────────────────────────────────────────────────────────────
define('ROOT_PATH', dirname(__DIR__));
define('PHP_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src');

require ROOT_PATH . '/src/Core/helpers.php';

// ── Autoloader ───────────────────────────────────────────────────────────────
spl_autoload_register(function (string $class): void {
    $map = [
        'App\Config\\'      => ROOT_PATH . '/src/Config/',
        'App\Core\\'        => ROOT_PATH . '/src/Core/',
        'App\Middleware\\'  => ROOT_PATH . '/src/Middleware/',
        'App\Controllers\\' => ROOT_PATH . '/src/Controllers/',
        'App\Services\\'    => ROOT_PATH . '/src/Services/',
        'App\Models\\'      => ROOT_PATH . '/src/Models/',
    ];
    foreach ($map as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $file = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require_once $file;
                return;
            }
        }
    }
});

// ── Environment & Session ────────────────────────────────────────────────────
use App\Config\AppConfig;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Controllers\{
    AdminController,
    AppointmentController,
    AssessmentController,
    AuthController,
    DoctorController,
    DocumentController,
    LandingController,
    NotificationController,
    PatientController
};

AppConfig::load(ROOT_PATH);
Session::start();

// ── Security Headers ─────────────────────────────────────────────────────────
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');

// ── Static Assets Passthrough ─────────────────────────────────────────────────
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if ($path && $path !== '/' && is_file(__DIR__ . $path)) {
    return false; // let PHP built-in server serve static files
}

// ── Router ────────────────────────────────────────────────────────────────────
$router = new Router();

$auth    = fn($roles) => [AuthMiddleware::requireAuth($roles), fn() => CsrfMiddleware::token()];
$patient = fn()       => AuthMiddleware::requireAuth(['patient']);
$doctor  = fn()       => AuthMiddleware::requireAuth(['doctor']);
$admin   = fn()       => AuthMiddleware::requireAuth(['admin']);
$any     = fn()       => AuthMiddleware::requireAuth();
$csrf    = fn()       => CsrfMiddleware::verify();

// ── Public Routes ─────────────────────────────────────────────────────────────
$router->get('/',                   [LandingController::class,  'index']);
$router->get('/login',              [AuthController::class,     'showLogin']);
$router->post('/login',             [AuthController::class,     'login'],          [$csrf]);
$router->post('/logout',            [AuthController::class,     'logout'],         [$csrf]);
$router->get('/register/patient',   [AuthController::class,     'showPatientRegister']);
$router->post('/register/patient',  [AuthController::class,     'registerPatient'],[$csrf]);
$router->get('/register/doctor',    [AuthController::class,     'showDoctorRegister']);
$router->post('/register/doctor',   [AuthController::class,     'registerDoctor'], [$csrf]);
$router->get('/forgot-password',    [AuthController::class,     'showForgotPassword']);

// ── Patient Routes ────────────────────────────────────────────────────────────
$router->get('/patient/dashboard',           [PatientController::class, 'dashboard'],       [$patient()]);
$router->get('/patient/profile',             [PatientController::class, 'profile'],         [$patient()]);
$router->post('/patient/profile',            [PatientController::class, 'updateProfile'],   [$patient(), $csrf]);
$router->get('/patient/assessment/new',      [AssessmentController::class, 'showCreate'],   [$patient()]);
$router->get('/patient/assessments',         [PatientController::class, 'assessments'],     [$patient()]);
$router->get('/patient/assessments/{id}',    [PatientController::class, 'assessmentDetail'],[$patient()]);
$router->post('/patient/assessments/{id}/request-review', [AssessmentController::class, 'requestDoctorReview'], [$patient(), $csrf]);
$router->get('/patient/assessments/{id}/pdf',[AssessmentController::class, 'downloadSummaryPdf'], [$patient()]);
$router->get('/patient/reports',             [PatientController::class, 'reports'],         [$patient()]);
$router->get('/patient/reports/upload',      [PatientController::class, 'showReportUpload'],[$patient()]);
$router->post('/patient/reports/upload',     [PatientController::class, 'uploadReport'],    [$patient(), $csrf]);
$router->get('/patient/prescriptions',       [PatientController::class, 'prescriptions'],   [$patient()]);
$router->get('/patient/appointments',        [PatientController::class, 'appointments'],    [$patient()]);
$router->get('/patient/history',             [PatientController::class, 'history'],         [$patient()]);

// ── API Assessment (AJAX POST from assessment wizard) ─────────────────────────
$router->post('/api/patient/assessments',    [AssessmentController::class, 'submit'],       [$patient(), $csrf]);

// ── Doctor Routes ─────────────────────────────────────────────────────────────
$router->get('/doctor/dashboard',                  [DoctorController::class, 'dashboard'],        [$doctor()]);
$router->get('/doctor/profile',                    [DoctorController::class, 'profile'],          [$doctor()]);
$router->post('/doctor/profile',                   [DoctorController::class, 'updateProfile'],    [$doctor(), $csrf]);
$router->get('/doctor/patients',                   [DoctorController::class, 'patients'],         [$doctor()]);
$router->get('/doctor/patients/{id}',              [DoctorController::class, 'patientDetail'],    [$doctor()]);
$router->get('/doctor/assessments',                [DoctorController::class, 'assessments'],      [$doctor()]);
$router->get('/doctor/assessments/review/{id}',    [DoctorController::class, 'reviewAssessment'], [$doctor()]);
$router->post('/doctor/assessments/review/{id}',   [DoctorController::class, 'submitReview'],     [$doctor(), $csrf]);
$router->get('/doctor/reports',                    [DoctorController::class, 'reports'],          [$doctor()]);
$router->get('/doctor/reports/new',                [DoctorController::class, 'showCreateReport'], [$doctor()]);
$router->post('/doctor/reports/new',               [DoctorController::class, 'createReport'],     [$doctor(), $csrf]);
$router->get('/doctor/prescriptions',              [DoctorController::class, 'prescriptions'],    [$doctor()]);
$router->post('/doctor/prescriptions',             [DoctorController::class, 'createPrescription'],[$doctor(), $csrf]);
$router->get('/doctor/consultations',              [DoctorController::class, 'consultations'],    [$doctor()]);
$router->post('/doctor/consultations',             [DoctorController::class, 'createConsultation'],[$doctor(), $csrf]);
$router->get('/doctor/appointments',               [DoctorController::class, 'appointments'],     [$doctor()]);

// ── Admin Routes ──────────────────────────────────────────────────────────────
$router->get('/admin/dashboard',              [AdminController::class, 'dashboard'],     [$admin()]);
$router->get('/admin/patients',               [AdminController::class, 'patients'],      [$admin()]);
$router->post('/admin/patients/assign',       [AdminController::class, 'assignPatient'], [$admin(), $csrf]);
$router->post('/admin/users/{uid}/status',    [AdminController::class, 'toggleUserStatus'],[$admin(), $csrf]);
$router->get('/admin/doctors',                [AdminController::class, 'doctors'],       [$admin()]);
$router->post('/admin/doctors/{id}/verify',   [AdminController::class, 'verifyDoctor'],  [$admin(), $csrf]);
$router->get('/admin/appointments',           [AdminController::class, 'appointments'],  [$admin()]);
$router->get('/admin/categories',             [AdminController::class, 'categories'],    [$admin()]);
$router->get('/admin/models',                 [AdminController::class, 'models'],        [$admin()]);
$router->post('/admin/models/{id}/toggle',    [AdminController::class, 'toggleModel'],   [$admin(), $csrf]);
$router->get('/admin/datasets',               [AdminController::class, 'datasets'],      [$admin()]);
$router->get('/admin/assessments',            [AdminController::class, 'assessments'],   [$admin()]);
$router->get('/admin/audits',                 [AdminController::class, 'audits'],        [$admin()]);

// ── Shared Routes ─────────────────────────────────────────────────────────────
$router->post('/appointments',               [AppointmentController::class, 'create'],       [$patient(), $csrf]);
$router->post('/appointments/{id}/cancel',   [AppointmentController::class, 'cancel'],       [$any(),     $csrf]);
$router->post('/appointments/{id}/status',   [AppointmentController::class, 'updateStatus'], [$any(),     $csrf]);
$router->get('/notifications',               [NotificationController::class, 'index'],       [$any()]);
$router->post('/notifications/mark-read',    [NotificationController::class, 'markAllRead'], [$any(), $csrf]);
$router->get('/documents/{uuid}',            [DocumentController::class, 'serve'],           [$any()]);

// ── Dispatch ──────────────────────────────────────────────────────────────────
$router->dispatch();

