<?php

/**
 * File: public/views/business/create.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * create.php — Interfaccia di Creazione Evento
 *
 * Consente agli organizzatori (Business) di pubblicare nuovi eventi.
 * Gestisce:
 * - Dati relazionali classici (Titolo, Categoria, Prezzo).
 * - Upload di file (Immagine di copertina).
 * - Metadati estensibili salvati in formato JSONB (Dress code, ospiti, ecc.).
 * - Protezione CSRF e persistenza dei dati inseriti in caso di errore.
 */

require_once __DIR__ . '/../../../backend/core/CurrencyFormatter.php';

$pageTitle = 'Crea Evento';
$bodyClass = 'page-dashboard';
ob_start(); ?>

<div class="container py-5">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h2 fw-bold m-0"><i class="bi bi-plus-circle text-accent"></i> Crea Nuovo Evento</h1>
        <a href="/business" class="es-btn es-btn--ghost"><i class="bi bi-arrow-left"></i> Torna alla Dashboard</a>
    </div>

    <form action="/business/events" method="POST" enctype="multipart/form-data" class="auth-card auth-card--wide" style="max-width: 800px; margin: 0 auto;">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(SessionManager::csrfToken()) ?>">
        
        <h2 class="h5 mb-4 border-bottom pb-2 border-secondary">Dettagli di Base</h2>
        <div class="row g-3">
            <div class="col-md-8">
                <div class="form-group mb-3">
                    <label class="form-label">Titolo Evento *</label>
                    <input type="text" name="title" class="es-input" required value="<?= htmlspecialchars($old['title'] ?? '') ?>">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group mb-3">
                    <label class="form-label">Categoria *</label>
                    <select name="category_id" class="es-input" required>
                        <option value="">Seleziona Categoria</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= (($old['category_id'] ?? '') == $cat['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-12">
                <div class="form-group mb-0">
                    <label class="form-label">Immagine di Copertina</label>
                    <input type="file" name="cover_image" class="es-input" accept="image/jpeg, image/png, image/webp">
                    <div class="form-text text-muted">Si consiglia un'immagine orizzontale. Max 5MB.</div>
                </div>
            </div>
            <div class="col-12">
                <div class="form-group mb-0">
                    <label class="form-label">Descrizione</label>
                    <textarea name="description" class="es-input" rows="4"><?= htmlspecialchars($old['description'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <h2 class="h5 mb-4 border-bottom pb-2 border-secondary">Logistica e Prezzi</h2>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="form-group mb-3">
                    <label class="form-label">Luogo</label>
                    <div class="input-wrapper">
                        <i class="bi bi-geo-alt input-icon"></i>
                        <input type="text" name="location" class="es-input" placeholder="Es. Roma, Via del Corso 1" value="<?= htmlspecialchars($old['location'] ?? '') ?>">
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group mb-3">
                    <label class="form-label">Data e Ora di Inizio *</label>
                    <input type="datetime-local" name="start_at" class="es-input" required value="<?= htmlspecialchars($old['start_at'] ?? '') ?>">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group mb-3">
                    <label class="form-label">Data e Ora di Fine</label>
                    <input type="datetime-local" name="end_at" class="es-input" value="<?= htmlspecialchars($old['end_at'] ?? '') ?>">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group mb-3">
                    <label class="form-label">Capacità *</label>
                    <div class="input-wrapper">
                        <i class="bi bi-people input-icon"></i>
                        <input type="number" name="capacity" class="es-input" required min="1" value="<?= htmlspecialchars($old['capacity'] ?? '100') ?>">
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group mb-3">
                    <label class="form-label">Prezzo Biglietto *</label>
                    <div class="input-group">
                        <input type="number" name="price" class="form-control es-input" step="0.01" min="0" required value="<?= htmlspecialchars($old['price'] ?? '0.00') ?>" style="border-radius: 0.5rem 0 0 0.5rem;">
                        <?php $defaultCurrency = $old['currency'] ?? CurrencyFormatter::getUserCurrency(); ?>
                        <select name="currency" class="form-select es-input" style="max-width: 100px; border-radius: 0 0.5rem 0.5rem 0;">
                            <option value="EUR" <?= ($defaultCurrency == 'EUR') ? 'selected' : '' ?>>EUR</option>
                            <option value="USD" <?= ($defaultCurrency == 'USD') ? 'selected' : '' ?>>USD</option>
                            <option value="GBP" <?= ($defaultCurrency == 'GBP') ? 'selected' : '' ?>>GBP</option>
                            <option value="JPY" <?= ($defaultCurrency == 'JPY') ? 'selected' : '' ?>>JPY</option>
                            <option value="AUD" <?= ($defaultCurrency == 'AUD') ? 'selected' : '' ?>>AUD</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        
        <h2 class="h5 mb-4 border-bottom pb-2 border-secondary">Informazioni Aggiuntive (Dati JSONB)</h2>
        <p class="small text-muted mb-3"><i class="bi bi-database"></i> Questi campi dimostrano la flessibilità dello storage JSONB di PostgreSQL.</p>
        
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="form-group mb-3">
                    <label class="form-label">Dress Code</label>
                    <input type="text" name="meta_dress_code" class="es-input" placeholder="es. Formale, Casual, Nessuno" value="<?= htmlspecialchars($old['meta_dress_code'] ?? '') ?>">
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group mb-3">
                    <label class="form-label">Restrizioni di Età</label>
                    <select name="meta_age_restriction" class="es-input">
                        <option value="">Nessuna</option>
                        <option value="18+" <?= (($old['meta_age_restriction'] ?? '') == '18+') ? 'selected' : '' ?>>18+</option>
                        <option value="21+" <?= (($old['meta_age_restriction'] ?? '') == '21+') ? 'selected' : '' ?>>21+</option>
                    </select>
                </div>
            </div>
            <div class="col-12">
                <div class="form-group mb-3">
                    <label class="form-label">Ospiti Speciali (separati da virgola)</label>
                    <input type="text" name="meta_special_guests" class="es-input" placeholder="es. DJ Alpha, Mario Rossi" value="<?= htmlspecialchars($old['meta_special_guests'] ?? '') ?>">
                </div>
            </div>
        </div>

        <button type="submit" class="es-btn es-btn--primary es-btn--lg w-100 shadow-sm mt-2">
            <i class="bi bi-check2-circle"></i> Crea Evento
        </button>
    </form>
</div>

<?php 
$content = ob_get_clean(); 
require __DIR__ . '/../layouts/base.php';