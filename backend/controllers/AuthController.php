<?php

/**
 * File: backend/controllers/AuthController.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * AuthController.php — Registrazione, Accesso, Uscita
 *
 * Azioni mappate dal router:
 *
 * GET  /           → index()        Homepage pubblica
 * GET  /login      → showLogin()    Modulo di accesso
 * POST /login      → handleLogin()  Elaborazione delle credenziali
 * GET  /register   → showRegister() Modulo di registrazione
 * POST /register   → handleRegister() Creazione dell'account
 * GET  /logout     → logout()       Distruzione della sessione
 */

declare(strict_types = 1)
;

require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/SessionManager.php';

class AuthController
{
    private UserModel $users;

    public function __construct()
    {
        $this->users = new UserModel();
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Homepage pubblica
    // ─────────────────────────────────────────────────────────────────────────

    public function index(array $params = []): void
    {
        require __DIR__ . '/../../public/views/home.php';
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Accesso
    // ─────────────────────────────────────────────────────────────────────────

    /** GET /login */
    public function showLogin(array $params = []): void
    {
        Auth::requireGuest();
        $flashes = SessionManager::getFlashes();
        require __DIR__ . '/../../public/views/auth/login.php';
    }

    /** POST /login */
    public function handleLogin(array $params = []): void
    {
        Auth::requireGuest();

        // Controllo CSRF
        $token = $_POST['_csrf'] ?? '';
        if (!SessionManager::validateCsrf($token)) {
            SessionManager::flash('error', 'Security token expired. Please try again.');
            Auth::redirect('/login');
        }

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        // Validazione di base
        if ($email === '' || $password === '') {
            SessionManager::flash('error', 'Email and password are required.');
            Auth::redirect('/login');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            SessionManager::flash('error', 'Please enter a valid email address.');
            Auth::redirect('/login');
        }

        // Ricerca dell'utente
        $user = $this->users->findByEmail($email);

        if ($user === null || !$this->users->verifyPassword($password, $user['password_hash'])) {
            SessionManager::flash('error', 'Invalid email or password.');
            Auth::redirect('/login');
        }

        if (!(bool)$user['is_active']) {
            SessionManager::flash('error', 'Your account has been deactivated. Please contact support.');
            Auth::redirect('/login');
        }

        // Autenticazione completata con successo — rinnovo della sessione per prevenire attacchi di fixation
        SessionManager::regenerate();
        SessionManager::setUser($user);

        SessionManager::flash('success', 'Welcome back, ' . htmlspecialchars($user['first_name']) . '!');

        // Reindirizzamento all'URL previsto o alla homepage associata al ruolo
        $intended = SessionManager::get('intended_url');
        SessionManager::delete('intended_url');

        Auth::redirect($intended ?: Auth::homeForRole($user['role']));
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Registrazione
    // ─────────────────────────────────────────────────────────────────────────

    /** GET /register */
    public function showRegister(array $params = []): void
    {
        Auth::requireGuest();
        $flashes = SessionManager::getFlashes();
        require __DIR__ . '/../../public/views/auth/register.php';
    }

    /** POST /register */
    public function handleRegister(array $params = []): void
    {
        Auth::requireGuest();

        // Controllo CSRF
        $token = $_POST['_csrf'] ?? '';
        if (!SessionManager::validateCsrf($token)) {
            SessionManager::flash('error', 'Security token expired. Please try again.');
            Auth::redirect('/register');
        }

        // Raccolta e bonifica dei dati in ingresso
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['password_confirm'] ?? '';
        $role = $_POST['role'] ?? 'customer';
        // Campi esclusivi per le aziende
        $company = trim($_POST['company_name'] ?? '');
        $vat = trim($_POST['vat_number'] ?? '');

        $errors = $this->validateRegistration(
            $firstName, $lastName, $email, $password, $confirm, $role
        );

        if ($errors !== []) {
            foreach ($errors as $error) {
                SessionManager::flash('error', $error);
            }
            // Mantenimento dei dati del modulo attraverso il reindirizzamento
            SessionManager::set('_old_input', compact('firstName', 'lastName', 'email', 'role', 'company', 'vat'));
            Auth::redirect('/register');
        }

        // Tentativo di creazione dell'utente
        try {
            $extra = [];
            if ($role === 'business') {
                $extra['company_name'] = $company;
                $extra['vat_number'] = $vat;
            }

            $userId = $this->users->createUser(
                $email, $password, $role, $firstName, $lastName, $extra
            );
        }
        catch (\PDOException $e) {
            // Vincolo di unicità sull'email
            if (str_contains($e->getMessage(), 'unique') || str_contains($e->getMessage(), 'duplicate')) {
                SessionManager::flash('error', 'That email address is already registered.');
            }
            else {
                SessionManager::flash('error', 'Registration failed. Please try again.');
            }
            Auth::redirect('/register');
        }

        SessionManager::flash('success', 'Account created! Please log in.');
        Auth::redirect('/login');
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Uscita
    // ─────────────────────────────────────────────────────────────────────────

    /** GET /logout */
    public function logout(array $params = []): void
    {
        SessionManager::destroy();
        Auth::redirect('/login');
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Privato: Validazione
    // ─────────────────────────────────────────────────────────────────────────

    private function validateRegistration(
        string $firstName,
        string $lastName,
        string $email,
        string $password,
        string $confirm,
        string $role
        ): array
    {
        $errors = [];

        if ($firstName === '')
            $errors[] = 'First name is required.';
        if ($lastName === '')
            $errors[] = 'Last name is required.';

        if ($email === '') {
            $errors[] = 'Email is required.';
        }
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        elseif ($this->users->emailExists($email)) {
            $errors[] = 'That email address is already registered.';
        }

        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Password must contain at least one uppercase letter.';
        }
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password must contain at least one number.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Passwords do not match.';
        }

        $allowedRoles = ['customer', 'business'];
        if (!in_array($role, $allowedRoles, true)) {
            $errors[] = 'Please select a valid account type.';
        }

        return $errors;
    }
}