<?php

/**
 * File: public/views/auth/login.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * login.php — Vista di Autenticazione (Accesso)
 * * Gestisce l'interfaccia utente per il login, inclusa la visualizzazione dei
 * messaggi flash di errore/successo, la protezione CSRF e la validazione
 * dei campi lato client (tramite app.js).
 */

$pageTitle = 'Accedi';
$bodyClass = 'page-auth';
ob_start(); ?>

<section class="auth-container">
    <div class="auth-card">
        <div class="auth-card__header">
            <a href="/" class="auth-logo">Event<span>Sphere</span></a>
            <h1 class="auth-card__title">Bentornato</h1>
            <p class="auth-card__subtitle">Accedi al tuo account per continuare</p>
        </div>

        <?php if (!empty($flashes)): foreach ($flashes as $type => $messages): foreach ($messages as $msg): ?>
            <div class="es-flash es-flash--<?= htmlspecialchars($type) ?>" role="alert">
                <i class="bi <?= $type === 'success' ? 'bi-check-circle' : 'bi-exclamation-circle' ?>"></i>
                <?= htmlspecialchars($msg) ?>
            </div>
        <?php endforeach; endforeach; endif; ?>

        <form action="/login" method="POST" class="auth-form" id="loginForm" novalidate>
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(SessionManager::csrfToken()) ?>">
            
            <div class="form-group" id="fg-email">
                <label for="email" class="form-label">Indirizzo email</label>
                <div class="input-wrapper">
                    <i class="bi bi-envelope input-icon"></i>
                    <input type="email" id="email" name="email" class="es-input" placeholder="tu@esempio.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" autocomplete="email" required>
                </div>
                <span class="field-error" id="err-email"></span>
            </div>

            <div class="form-group" id="fg-password">
                <label for="password" class="form-label">
                    Password
                    <a href="#" class="form-label__link">Password dimenticata?</a>
                </label>
                <div class="input-wrapper">
                    <i class="bi bi-lock input-icon"></i>
                    <input type="password" id="password" name="password" class="es-input" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;" autocomplete="current-password" required>
                    <button type="button" class="toggle-pw" data-target="password" aria-label="Mostra password"><i class="bi bi-eye"></i></button>
                </div>
                <span class="field-error" id="err-password"></span>
            </div>

            <button type="submit" class="es-btn es-btn--primary es-btn--full" id="loginBtn">
                <span class="btn-text">Accedi</span>
                <span class="btn-spinner d-none"><i class="bi bi-arrow-repeat spin"></i></span>
            </button>
        </form>

        <p class="auth-card__footer-text">Non hai un account? <a href="/register" class="auth-link">Creane uno</a></p>
    </div>
</section>

<?php 
$content = ob_get_clean(); 
require __DIR__ . '/../layouts/base.php'; 
?>