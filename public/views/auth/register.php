<?php

/**
 * File: public/views/auth/register.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * register.php — Vista di Registrazione Utente
 * * Fornisce l'interfaccia per la creazione di un nuovo account, supportando
 * sia il profilo "Partecipante" (Attendee) che "Organizzatore" (Business).
 * Gestisce il recupero dei vecchi input in caso di errore di validazione
 * e integra controlli di robustezza della password.
 */

$pageTitle = 'Crea Account';
$bodyClass = 'page-auth';
$old = SessionManager::get('_old_input', []);
SessionManager::delete('_old_input');

ob_start(); ?>

<section class="auth-container">
    <div class="auth-card auth-card--wide">
        <div class="auth-card__header">
            <a href="/" class="auth-logo">Event<span>Sphere</span></a>
            <h1 class="auth-card__title">Crea il tuo account</h1>
            <p class="auth-card__subtitle">Unisciti a migliaia di partecipanti e organizzatori</p>
        </div>

        <?php if (!empty($flashes)): foreach ($flashes as $type => $messages): foreach ($messages as $msg): ?>
            <div class="es-flash es-flash--<?= htmlspecialchars($type) ?>" role="alert">
                <i class="bi <?= $type === 'success' ? 'bi-check-circle' : 'bi-exclamation-circle' ?>"></i>
                <?= htmlspecialchars($msg) ?>
            </div>
        <?php endforeach; endforeach; endif; ?>

        <div class="role-toggle" role="group">
            <button type="button" class="role-btn <?= ($old['role'] ?? 'customer') === 'customer' ? 'active' : '' ?>" data-role="customer" id="roleCustomer">
                <i class="bi bi-person"></i> Partecipante
            </button>
            <button type="button" class="role-btn <?= ($old['role'] ?? '') === 'business' ? 'active' : '' ?>" data-role="business" id="roleBusiness">
                <i class="bi bi-building"></i> Organizzatore
            </button>
        </div>

        <form action="/register" method="POST" class="auth-form" id="registerForm" novalidate>
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(SessionManager::csrfToken()) ?>">
            <input type="hidden" name="role" value="<?= htmlspecialchars($old['role'] ?? 'customer') ?>" id="roleInput">

            <div class="row g-3">
                <div class="col-md-6">
                    <div class="form-group" id="fg-first_name">
                        <label for="first_name" class="form-label">Nome</label>
                        <div class="input-wrapper">
                            <i class="bi bi-person input-icon"></i>
                            <input type="text" id="first_name" name="first_name" class="es-input" placeholder="Es. Mario" value="<?= htmlspecialchars($old['firstName'] ?? '') ?>" required>
                        </div>
                        <span class="field-error" id="err-first_name"></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group" id="fg-last_name">
                        <label for="last_name" class="form-label">Cognome</label>
                        <div class="input-wrapper">
                            <i class="bi bi-person input-icon"></i>
                            <input type="text" id="last_name" name="last_name" class="es-input" placeholder="Es. Rossi" value="<?= htmlspecialchars($old['lastName'] ?? '') ?>" required>
                        </div>
                        <span class="field-error" id="err-last_name"></span>
                    </div>
                </div>
            </div>

            <div class="form-group" id="fg-email">
                <label for="email" class="form-label">Indirizzo email</label>
                <div class="input-wrapper">
                    <i class="bi bi-envelope input-icon"></i>
                    <input type="email" id="email" name="email" class="es-input" placeholder="tu@esempio.com" value="<?= htmlspecialchars($old['email'] ?? '') ?>" required>
                </div>
                <span class="field-error" id="err-email"></span>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <div class="form-group" id="fg-password">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-wrapper">
                            <i class="bi bi-lock input-icon"></i>
                            <input type="password" id="password" name="password" class="es-input" placeholder="Min. 8 caratteri" autocomplete="new-password" required>
                            <button type="button" class="toggle-pw" data-target="password" aria-label="Mostra"><i class="bi bi-eye"></i></button>
                        </div>
                        <div class="pw-strength"><div class="pw-strength__bar" id="pwStrengthBar"></div></div>
                        <span class="field-error" id="err-password"></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group" id="fg-password_confirm">
                        <label for="password_confirm" class="form-label">Conferma password</label>
                        <div class="input-wrapper">
                            <i class="bi bi-lock-fill input-icon"></i>
                            <input type="password" id="password_confirm" name="password_confirm" class="es-input" placeholder="Ripeti la password" required>
                        </div>
                        <span class="field-error" id="err-password_confirm"></span>
                    </div>
                </div>
            </div>

            <div id="businessFields" class="business-fields <?= (($old['role'] ?? 'customer') !== 'business') ? 'd-none' : '' ?>">
                <div class="form-group">
                    <label for="company_name" class="form-label">Ragione sociale</label>
                    <div class="input-wrapper">
                        <i class="bi bi-building input-icon"></i>
                        <input type="text" id="company_name" name="company_name" class="es-input" placeholder="Esempio Eventi S.r.l." value="<?= htmlspecialchars($old['company'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="vat_number" class="form-label">Partita IVA <span class="optional">(opzionale)</span></label>
                    <div class="input-wrapper">
                        <i class="bi bi-receipt input-icon"></i>
                        <input type="text" id="vat_number" name="vat_number" class="es-input" placeholder="IT12345678901" value="<?= htmlspecialchars($old['vat'] ?? '') ?>">
                    </div>
                </div>
            </div>

            <button type="submit" class="es-btn es-btn--primary es-btn--full" id="registerBtn">
                <span class="btn-text">Crea Account</span>
                <span class="btn-spinner d-none"><i class="bi bi-arrow-repeat spin"></i></span>
            </button>

            <p class="auth-card__terms">
                Creando un account accetti i nostri <a href="/terms" class="auth-link">Termini</a> e l'Informativa sulla <a href="/privacy" class="auth-link">Privacy</a>.
            </p>
        </form>

        <p class="auth-card__footer-text">Hai già un account? <a href="/login" class="auth-link">Accedi</a></p>
    </div>
</section>

<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/base.php'; ?>