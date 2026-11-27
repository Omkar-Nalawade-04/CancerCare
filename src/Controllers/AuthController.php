<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Middleware\RateLimiter;
use App\Services\AuditLogger;
use App\Services\NotificationService;

class AuthController
{
    public function showLogin(): void
    {
        if ($user = Session::user()) {
            $this->redirectToDashboard($user['role']);
        }
        $role = Request::input('role', 'patient');
        if (!in_array($role, ['patient', 'doctor', 'admin'], true)) {
            $role = 'patient';
        }
        View::render('auth/login', [
            'pageTitle' => 'Sign In — CancerCare AI',
            'activeRole' => $role,
        ], 'auth');
    }

    public function login(): void
    {
        $email = strtolower((string) Request::input('email', ''));
        $password = (string) ($_POST['password'] ?? '');
        $role = (string) Request::input('role', 'patient');
        $ip = Request::ip();

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            Session::flash('error', 'Please enter a valid email address and password.');
            Response::redirect('/login?role=' . urlencode($role));
        }

        if (RateLimiter::isLockedOut($email, $ip)) {
            Session::flash('error', 'Too many failed sign-in attempts. Please wait 15 minutes before trying again.');
            Response::redirect('/login?role=' . urlencode($role));
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash']) || $user['role'] !== $role) {
            RateLimiter::recordAttempt($email, $ip, false);
            AuditLogger::log('login_failed', 'user', $user['id'] ?? null, ['email' => $email, 'attempted_role' => $role]);
            Session::flash('error', 'Invalid credentials or incorrect portal role selected.');
            Response::redirect('/login?role=' . urlencode($role));
        }

        if ($user['status'] === 'pending') {
            Session::flash('warning', 'Your account is pending administrator verification. You will be notified once approved.');
            Response::redirect('/login?role=' . urlencode($role));
        }

        if ($user['status'] !== 'active') {
            Session::flash('error', 'Your account is currently suspended or inactive. Please contact the administrator.');
            Response::redirect('/login?role=' . urlencode($role));
        }

        // Doctor verification check
        $profileId = null;
        if ($role === 'doctor') {
            $dStmt = $pdo->prepare("SELECT id, verification_status FROM doctors WHERE user_id = :uid LIMIT 1");
            $dStmt->execute(['uid' => $user['id']]);
            $doc = $dStmt->fetch();
            if (!$doc || $doc['verification_status'] !== 'verified') {
                Session::flash('warning', 'Your medical license is still under administrator verification.');
                Response::redirect('/login?role=doctor');
            }
            $profileId = (int) $doc['id'];
        } elseif ($role === 'patient') {
            $pStmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = :uid LIMIT 1");
            $pStmt->execute(['uid' => $user['id']]);
            $profileId = (int) $pStmt->fetchColumn();
        }

        RateLimiter::recordAttempt($email, $ip, true);
        $pdo->prepare("UPDATE users SET last_login_at = NOW() WHERE id = :id")->execute(['id' => $user['id']]);

        Session::regenerate();
        Session::set('user', [
            'id'         => (int) $user['id'],
            'email'      => $user['email'],
            'role'       => $user['role'],
            'first_name' => $user['first_name'],
            'last_name'  => $user['last_name'],
            'status'     => $user['status'],
            'profile_id' => $profileId,
        ]);

        AuditLogger::log('login_success', 'user', (int) $user['id'], ['role' => $role], (int) $user['id']);
        $this->redirectToDashboard($role);
    }

    public function showPatientRegister(): void
    {
        View::render('auth/register_patient', ['pageTitle' => 'Patient Registration — CancerCare AI'], 'auth');
    }

    public function registerPatient(): void
    {
        $firstName = (string) Request::input('first_name', '');
        $lastName  = (string) Request::input('last_name', '');
        $email     = strtolower((string) Request::input('email', ''));
        $phone     = (string) Request::input('phone', '');
        $dob       = (string) Request::input('date_of_birth', '');
        $gender    = (string) Request::input('gender', 'prefer_not_to_say');
        $password  = (string) ($_POST['password'] ?? '');
        $confirm   = (string) ($_POST['confirm_password'] ?? '');

        if ($firstName === '' || $lastName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', 'Please fill in all required personal fields with a valid email.');
            Response::redirect('/register/patient');
        }
        if (strlen($password) < 8 || $password !== $confirm) {
            Session::flash('error', 'Password must be at least 8 characters and match confirmation.');
            Response::redirect('/register/patient');
        }

        $pdo = Database::getConnection();
        $exists = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
        $exists->execute(['email' => $email]);
        if ($exists->fetch()) {
            Session::flash('error', 'An account with this email already exists.');
            Response::redirect('/register/patient');
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO users (email, password_hash, role, first_name, last_name, phone, status)
                 VALUES (:email, :hash, 'patient', :fn, :ln, :phone, 'active')"
            );
            $stmt->execute([
                'email' => $email,
                'hash'  => password_hash($password, PASSWORD_BCRYPT),
                'fn'    => $firstName,
                'ln'    => $lastName,
                'phone' => $phone ?: null,
            ]);
            $userId = (int) $pdo->lastInsertId();

            $patientCode = 'PAT-' . date('Y') . '-' . str_pad((string) $userId, 4, '0', STR_PAD_LEFT);
            $pStmt = $pdo->prepare(
                "INSERT INTO patients (user_id, patient_code, date_of_birth, gender)
                 VALUES (:uid, :code, :dob, :gender)"
            );
            $pStmt->execute([
                'uid'    => $userId,
                'code'   => $patientCode,
                'dob'    => $dob ?: null,
                'gender' => in_array($gender, ['male', 'female', 'other', 'prefer_not_to_say'], true) ? $gender : 'prefer_not_to_say',
            ]);
            $pdo->commit();

            AuditLogger::log('patient_registered', 'user', $userId, ['patient_code' => $patientCode], $userId);
            Session::flash('success', 'Registration successful! You can now sign in to your Patient Portal.');
            Response::redirect('/login?role=patient');
        } catch (\Throwable $e) {
            $pdo->rollBack();
            error_log('Patient registration failed: ' . $e->getMessage());
            Session::flash('error', 'Registration failed. Please try again.');
            Response::redirect('/register/patient');
        }
    }

    public function showDoctorRegister(): void
    {
        View::render('auth/register_doctor', ['pageTitle' => 'Doctor Registration — CancerCare AI'], 'auth');
    }

    public function registerDoctor(): void
    {
        $firstName  = (string) Request::input('first_name', '');
        $lastName   = (string) Request::input('last_name', '');
        $email      = strtolower((string) Request::input('email', ''));
        $phone      = (string) Request::input('phone', '');
        $license    = (string) Request::input('medical_license_number', '');
        $spec       = (string) Request::input('specialization', '');
        $hospital   = (string) Request::input('hospital_affiliation', '');
        $experience = (int) Request::input('years_of_experience', 0);
        $password   = (string) ($_POST['password'] ?? '');
        $confirm    = (string) ($_POST['confirm_password'] ?? '');

        if ($firstName === '' || $lastName === '' || $license === '' || $spec === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', 'Please complete all required medical credential fields.');
            Response::redirect('/register/doctor');
        }
        if (strlen($password) < 8 || $password !== $confirm) {
            Session::flash('error', 'Password must be at least 8 characters and match confirmation.');
            Response::redirect('/register/doctor');
        }

        $pdo = Database::getConnection();
        $exists = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
        $exists->execute(['email' => $email]);
        if ($exists->fetch()) {
            Session::flash('error', 'An account with this email already exists.');
            Response::redirect('/register/doctor');
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO users (email, password_hash, role, first_name, last_name, phone, status)
                 VALUES (:email, :hash, 'doctor', :fn, :ln, :phone, 'pending')"
            );
            $stmt->execute([
                'email' => $email,
                'hash'  => password_hash($password, PASSWORD_BCRYPT),
                'fn'    => $firstName,
                'ln'    => $lastName,
                'phone' => $phone ?: null,
            ]);
            $userId = (int) $pdo->lastInsertId();

            $doctorCode = 'DOC-' . date('Y') . '-' . str_pad((string) $userId, 4, '0', STR_PAD_LEFT);
            $dStmt = $pdo->prepare(
                "INSERT INTO doctors (user_id, doctor_code, medical_license_number, specialization, hospital_affiliation, years_of_experience, verification_status)
                 VALUES (:uid, :code, :lic, :spec, :hosp, :exp, 'pending')"
            );
            $dStmt->execute([
                'uid'  => $userId,
                'code' => $doctorCode,
                'lic'  => $license,
                'spec' => $spec,
                'hosp' => $hospital ?: null,
                'exp'  => max(0, $experience),
            ]);

            // Notify active admins
            $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'")->fetchAll();
            foreach ($admins as $adm) {
                NotificationService::send(
                    (int) $adm['id'],
                    'New Doctor Verification Request',
                    "Dr. $firstName $lastName ($spec) registered and awaits license verification.",
                    'system',
                    '/admin/doctors'
                );
            }

            $pdo->commit();
            AuditLogger::log('doctor_registered_pending', 'user', $userId, ['license' => $license], $userId);
            Session::flash('success', 'Doctor registration submitted! Your credentials are pending administrator verification.');
            Response::redirect('/login?role=doctor');
        } catch (\Throwable $e) {
            $pdo->rollBack();
            error_log('Doctor registration failed: ' . $e->getMessage());
            Session::flash('error', 'Registration failed. Medical license number or email may already be registered.');
            Response::redirect('/register/doctor');
        }
    }

    public function showForgotPassword(): void
    {
        View::render('auth/forgot_password', ['pageTitle' => 'Reset Password — CancerCare AI'], 'auth');
    }

    public function logout(): void
    {
        $user = Session::user();
        if ($user) {
            AuditLogger::log('logout', 'user', (int) $user['id'], [], (int) $user['id']);
        }
        Session::destroy();
        Response::redirect('/login');
    }

    private function redirectToDashboard(string $role): never
    {
        $target = match ($role) {
            'doctor' => '/doctor/dashboard',
            'admin'  => '/admin/dashboard',
            default  => '/patient/dashboard',
        };
        Response::redirect($target);
    }
}

