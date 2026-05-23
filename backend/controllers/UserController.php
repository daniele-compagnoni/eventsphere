<?php

/**
 * File: backend/controllers/UserController.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * UserController.php — Gestisce le impostazioni dell'account e gli aggiornamenti del profilo e le preferenze.
 */

declare(strict_types=1);

require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/SessionManager.php';

class UserController
{
    private UserModel $users;

    public function __construct()
    {
        $this->users = new UserModel();
    }

    /** GET /settings */
    public function edit(array $params = []): void
    {
        Auth::requireAuth();
        $user = Auth::user();
        $flashes = SessionManager::getFlashes();
        // Decodifica delle preferenze
        $prefs = json_decode($user['preferences'] ?? '{}', true) ?: [];
        
        require __DIR__ . '/../../public/views/account/settings.php';
    }

    /** POST /settings */
    public function update(array $params = []): void
    {
        Auth::requireAuth();
        
        $token = $_POST['_csrf'] ?? '';
        if (!SessionManager::validateCsrf($token)) {
            SessionManager::flash('error', 'Security token expired. Please try again.');
            Auth::redirect('/settings');
        }

        $user = Auth::user();
        $userId = (int)$user['id'];
        $dataToUpdate = [];

        // 1. Informazioni di base del profilo
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName  = trim($_POST['last_name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        
        if ($firstName !== '') $dataToUpdate['first_name'] = $firstName;
        if ($lastName !== '')  $dataToUpdate['last_name']  = $lastName;
        
        // Verifica dell'indirizzo email
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && $email !== $user['email']) {
            if (!$this->users->emailExists($email)) {
                $dataToUpdate['email'] = strtolower($email);
            } else {
                SessionManager::flash('error', 'That email address is already in use by another account.');
                Auth::redirect('/settings');
            }
        }

        // 2. Preferenze
        $timezone   = trim($_POST['timezone'] ?? '');
        $dateFormat = trim($_POST['date_format'] ?? 'Y-m-d H:i');
        $currency   = trim($_POST['currency'] ?? 'EUR');
        
        $currentPrefs = json_decode($user['preferences'] ?? '{}', true) ?: [];
        $currentPrefs['timezone']    = $timezone ?: ($currentPrefs['timezone'] ?? 'UTC');
        $currentPrefs['date_format'] = $dateFormat;
        $currentPrefs['currency']    = $currency;
        
        $dataToUpdate['preferences'] = json_encode($currentPrefs);

        // 3. Aggiornamento della password
        $oldPassword    = $_POST['old_password'] ?? '';
        $newPassword    = $_POST['new_password'] ?? '';
        $repeatPassword = $_POST['repeat_password'] ?? '';

        if ($newPassword !== '') {
            if (!$this->users->verifyPassword($oldPassword, $user['password_hash'])) {
                SessionManager::flash('error', 'Old password is incorrect.');
                Auth::redirect('/settings');
            }
            if ($newPassword !== $repeatPassword) {
                SessionManager::flash('error', 'New passwords do not match.');
                Auth::redirect('/settings');
            }
            if (strlen($newPassword) < 8) {
                SessionManager::flash('error', 'New password must be at least 8 characters.');
                Auth::redirect('/settings');
            }
            
            $dataToUpdate['password_hash'] = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        }

        // 4. Caricamento dell'avatar
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $tmpPath = $_FILES['avatar']['tmp_name'];
            $name    = $_FILES['avatar']['name'];
            $size    = $_FILES['avatar']['size'];
            $ext     = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            
            $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (!in_array($ext, $allowedExts)) {
                SessionManager::flash('error', 'Invalid image format. Allowed: JPG, PNG, GIF, WEBP.');
                Auth::redirect('/settings');
            }
            if ($size > 5 * 1024 * 1024) { // Limite di 5MB
                SessionManager::flash('error', 'Image size must be less than 5MB.');
                Auth::redirect('/settings');
            }
            
            $uploadDir = __DIR__ . '/../../public/assets/uploads/avatars/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $filename = 'avatar_' . $userId . '_' . time() . '.' . $ext;
            $destination = $uploadDir . $filename;
            
            if (move_uploaded_file($tmpPath, $destination)) {
                $dataToUpdate['avatar_url'] = '/assets/uploads/avatars/' . $filename;
                
                // Rimozione del vecchio avatar, se presente
                if (!empty($user['avatar_url']) && file_exists(__DIR__ . '/../../public' . $user['avatar_url'])) {
                    @unlink(__DIR__ . '/../../public' . $user['avatar_url']);
                }
            } else {
                SessionManager::flash('error', 'Failed to upload avatar.');
            }
        }

        // Esecuzione dell'aggiornamento
        if (!empty($dataToUpdate)) {
            try {
                $this->users->update($userId, $dataToUpdate);
                
                // Aggiornamento dei dati utente all'interno della sessione
                $updatedUser = $this->users->findById($userId);
                SessionManager::setUser($updatedUser);
                
                SessionManager::flash('success', 'Profile updated successfully.');
            } catch (\Exception $e) {
                SessionManager::flash('error', 'Failed to update profile.');
            }
        }

        Auth::redirect('/settings');
    }
}