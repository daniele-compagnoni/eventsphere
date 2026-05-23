<?php

/**
 * File: public/views/account/settings.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * settings.php — Vista delle Impostazioni Account
 * * Permette agli utenti di aggiornare le proprie informazioni personali, 
 * caricare un avatar, gestire le preferenze regionali (fuso orario, formato data, valuta)
 * e aggiornare le credenziali di sicurezza.
 */

$pageTitle = 'Impostazioni Account';
$bodyClass = 'page-settings';
$flashes = SessionManager::getFlashes();
$user = Auth::user();
$prefs = json_decode($user['preferences'] ?? '{}', true) ?: [];

ob_start(); ?>

<section class="settings-hero pt-5 pb-4">
    <div class="container">
        <h1 class="display-5 fw-bold text-white mb-2">Impostazioni Account <i class="bi bi-gear-fill text-accent"></i>
        </h1>
        <p class="text-muted fs-5">Gestisci il tuo profilo, la sicurezza e le tue preferenze regionali.</p>
    </div>
</section>

<div class="container pb-5">
    <div class="row g-4">

        <div class="col-lg-3">
            <div class="card bg-dark border-secondary sticky-top" style="top: 100px;">
                <div class="card-body text-center p-4">
                    <div class="avatar-large-container mb-3">
                        <img src="<?= htmlspecialchars(($user['avatar_url'] ?? '') ?: 'https://ui-avatars.com/api/?name=' . urlencode($user['first_name'] . ' ' . $user['last_name']) . '&background=0a84ff&color=fff&size=200') ?>"
                            alt="Avatar" class="avatar-large">
                        <?php if ($user['role'] === 'admin'): ?>
                            <div class="avatar-badge admin avatar-large-badge">A</div>
                        <?php elseif ($user['role'] === 'business'): ?>
                            <div class="avatar-badge business avatar-large-badge">B</div>
                        <?php endif; ?>
                    </div>
                    <h5 class="text-white fw-bold mb-1">
                        <?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?>
                    </h5>
                    <p class="text-muted small mb-0">Account <?= htmlspecialchars($user['role']) ?></p>
                </div>
                <div class="settings-menu border-top border-secondary mt-2">
                    <a href="#profile" class="settings-menu-link"><i class="bi bi-person"></i> Profilo & Avatar</a>
                    <a href="#preferences" class="settings-menu-link"><i class="bi bi-globe"></i> Preferenze
                        Regionali</a>
                    <a href="#security" class="settings-menu-link danger"><i class="bi bi-shield-lock"></i>
                        Sicurezza</a>
                </div>
            </div>
        </div>

        <div class="col-lg-9">
            <form action="/settings" method="POST" enctype="multipart/form-data" class="d-flex flex-column gap-4">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(SessionManager::csrfToken()) ?>">

                <div id="profile" class="card bg-dark border-secondary">
                    <div class="card-header border-secondary bg-transparent py-3">
                        <h4 class="mb-0 text-white"><i class="bi bi-person text-accent me-2"></i> Dettagli Profilo</h4>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-12 mb-3">
                                <label for="avatar" class="form-label text-light">Immagine del Profilo</label>
                                <input class="es-input" type="file" id="avatar" name="avatar"
                                    accept="image/jpeg, image/png, image/webp">
                                <div class="form-text text-muted">Dimensione massima: 5MB. Formati consentiti: JPG, PNG
                                    o WEBP.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="first_name" class="form-label text-light">Nome</label>
                                <input type="text" class="es-input" id="first_name" name="first_name"
                                    value="<?= htmlspecialchars($user['first_name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="last_name" class="form-label text-light">Cognome</label>
                                <input type="text" class="es-input" id="last_name" name="last_name"
                                    value="<?= htmlspecialchars($user['last_name']) ?>" required>
                            </div>
                            <div class="col-12">
                                <label for="email" class="form-label text-light">Indirizzo Email</label>
                                <input type="email" class="es-input" id="email" name="email"
                                    value="<?= htmlspecialchars($user['email']) ?>" required>
                            </div>
                            <?php if ($user['role'] === 'business'): ?>
                                <div class="col-12 mt-3 p-3 rounded" style="background: var(--bg-2);">
                                    <p class="text-muted small mb-0"><i class="bi bi-info-circle me-1"></i> I campi relativi
                                        all'Azienda non possono essere modificati qui. Contatta il supporto per aggiornare i
                                        dettagli della tua organizzazione.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div id="preferences" class="card bg-dark border-secondary">
                    <div class="card-header border-secondary bg-transparent py-3">
                        <h4 class="mb-0 text-white"><i class="bi bi-globe text-accent me-2"></i> Preferenze Regionali
                        </h4>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="timezone" class="form-label text-light">Fuso Orario</label>
                                <select class="es-input" id="timezone" name="timezone">
                                    <?php
                                    $tzList = timezone_identifiers_list();
                                    $currentTz = $prefs['timezone'] ?? 'UTC';
                                    foreach ($tzList as $tz): ?>
                                        <option value="<?= htmlspecialchars($tz) ?>" <?= $tz === $currentTz ? 'selected' : '' ?>><?= htmlspecialchars($tz) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="date_format" class="form-label text-light">Formato Data</label>
                                <?php $currentFormat = $prefs['date_format'] ?? 'Y-m-d H:i'; ?>
                                <select class="es-input" id="date_format" name="date_format">
                                    <option value="Y-m-d H:i" <?= $currentFormat === 'Y-m-d H:i' ? 'selected' : '' ?>>
                                        2026-03-24 18:00 (ISO)</option>
                                    <option value="d/m/Y H:i" <?= $currentFormat === 'd/m/Y H:i' ? 'selected' : '' ?>>
                                        24/03/2026 18:00 (EU)</option>
                                    <option value="m/d/Y h:i A" <?= $currentFormat === 'm/d/Y h:i A' ? 'selected' : '' ?>>
                                        03/24/2026 06:00 PM (US)</option>
                                    <option value="l, F j, Y \a\t g:i A" <?= $currentFormat === 'l, F j, Y \a\t g:i A' ? 'selected' : '' ?>>Martedì, 24 Marzo 2026 alle 18:00</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="currency" class="form-label text-light">Valuta Preferita</label>
                                <?php $currentCurrency = $prefs['currency'] ?? 'EUR'; ?>
                                <select class="es-input" id="currency" name="currency">
                                    <option value="EUR" <?= $currentCurrency === 'EUR' ? 'selected' : '' ?>>€ Euro (EUR)
                                    </option>
                                    <option value="USD" <?= $currentCurrency === 'USD' ? 'selected' : '' ?>>$ Dollaro
                                        Statunitense (USD)</option>
                                    <option value="GBP" <?= $currentCurrency === 'GBP' ? 'selected' : '' ?>>£ Sterlina
                                        Britannica (GBP)</option>
                                    <option value="JPY" <?= $currentCurrency === 'JPY' ? 'selected' : '' ?>>¥ Yen
                                        Giapponese (JPY)</option>
                                    <option value="AUD" <?= $currentCurrency === 'AUD' ? 'selected' : '' ?>>A$ Dollaro
                                        Australiano (AUD)</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <div class="form-text text-muted">Scegli come visualizzare date, orari e valute
                                    all'interno di EventSphere.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="security" class="card bg-dark border-secondary border-danger">
                    <div class="card-header border-secondary bg-transparent py-3">
                        <h4 class="mb-0 text-white"><i class="bi bi-shield-lock text-danger me-2"></i> Sicurezza</h4>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="old_password" class="form-label text-light">Vecchia Password</label>
                                <input type="password" class="es-input" id="old_password" name="old_password"
                                    placeholder="Lascia vuoto per mantenere la password attuale">
                            </div>
                            <div class="col-md-6">
                                <label for="new_password" class="form-label text-light">Nuova Password</label>
                                <input type="password" class="es-input" id="new_password" name="new_password">
                            </div>
                            <div class="col-md-6">
                                <label for="repeat_password" class="form-label text-light">Ripeti Nuova Password</label>
                                <input type="password" class="es-input" id="repeat_password" name="repeat_password">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end mt-2">
                    <button type="submit" class="es-btn es-btn--primary px-5 py-3 fs-5">
                        <i class="bi bi-save me-2"></i> Salva Modifiche
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php $content = ob_get_clean();
require __DIR__ . '/../layouts/base.php'; ?>