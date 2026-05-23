<?php

/**
 * File: public/views/business/edit.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * edit.php — Interfaccia di Modifica Evento
 *
 * Consente agli organizzatori (Business) di aggiornare i dettagli di un evento
 * esistente. Recupera i dati correnti, inclusi i metadati JSONB, e gestisce
 * l'aggiornamento dell'immagine di copertina e della logica di business.
 */

require_once __DIR__ . '/../../../backend/core/CurrencyFormatter.php';

$pageTitle = 'Modifica Evento: ' . $event['title'];
$bodyClass = 'page-dashboard';
ob_start(); ?>

<div class="container py-5">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h2 fw-bold m-0"><i class="bi bi-pencil-square text-accent"></i> Modifica Evento</h1>
        <div>
            <a href="/business/events/<?= $event['id'] ?>/participants/pdf" class="es-btn es-btn--info me-2" target="_blank">
                <i class="bi bi-file-earmark-pdf"></i> Scarica Partecipanti (PDF)
            </a>
            <a href="/business" class="es-btn es-btn--ghost"><i class="bi bi-arrow-left"></i> Torna alla Dashboard</a>
        </div>
    </div>

    <form action="/business/events/<?= $event['id'] ?>" method="POST" enctype="multipart/form-data" class="auth-card auth-card--wide" style="max-width: 800px; margin: 0 auto;">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(SessionManager::csrfToken()) ?>">
        
        <h2 class="h5 mb-4 border-bottom pb-2 border-secondary">Dettagli di Base</h2>
        <div class="row g-3">
            <div class="col-md-8">
                <div class="form-group mb-3">
                    <label class="form-label">Titolo Evento *</label>
                    <input type="text" name="title" class="es-input" required value="<?= htmlspecialchars($event['title']) ?>">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group mb-3">
                    <label class="form-label">Categoria *</label>
                    <select name="category_id" class="es-input" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= ($event['category_id'] == $cat['id']) ? 'selected' : '' ?>>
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
                    <?php if (!empty($metadata['cover_url'])): ?>
                        <div class="mb-2">
                            <img src="<?= htmlspecialchars($metadata['cover_url']) ?>" style="height: 60px; border-radius: 8px; border: 1px solid var(--border);" alt="Copertina Corrente">
                        </div>
                    <?php endif; ?>
                    <input type="file" name="cover_image" class="es-input" accept="image/jpeg, image/png, image/webp">
                    <div class="form-text text-muted">Lascia vuoto per mantenere l'immagine attuale. Max 5MB.</div>
                </div>
            </div>
            <div class="col-12">
                <div class="form-group mb-0">
                    <label class="form-label">Descrizione</label>
                    <textarea name="description" class="es-input" rows="4"><?= htmlspecialchars($event['description'] ?? '') ?></textarea>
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
                        <input type="text" name="location" class="es-input" value="<?= htmlspecialchars($event['location'] ?? '') ?>">
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group mb-3">
                    <label class="form-label">Data e Ora di Inizio *</label>
                    <input type="datetime-local" name="start_at" class="es-input" required value="<?= date('Y-m-d\TH:i', strtotime($event['start_at'])) ?>">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group mb-3">
                    <label class="form-label">Data e Ora di Fine</label>
                    <input type="datetime-local" name="end_at" class="es-input" value="<?= $event['end_at'] ? date('Y-m-d\TH:i', strtotime($event['end_at'])) : '' ?>">
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group mb-3">
                    <label class="form-label">Capacità *</label>
                    <div class="input-wrapper">
                        <i class="bi bi-people input-icon"></i>
                        <input type="number" name="capacity" class="es-input" required min="1" value="<?= htmlspecialchars((string)$event['capacity']) ?>">
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group mb-3">
                    <label class="form-label">Prezzo Biglietto *</label>
                    <div class="input-group">
                        <input type="number" name="price" class="form-control es-input" step="0.01" min="0" required value="<?= htmlspecialchars((string)$event['price']) ?>" style="border-radius: 0.5rem 0 0 0.5rem;">
                        <select name="currency" class="form-select es-input" style="max-width: 100px; border-radius: 0 0.5rem 0.5rem 0;">
                            <option value="EUR" <?= (($event['currency'] ?? 'EUR') == 'EUR') ? 'selected' : '' ?>>EUR</option>
                            <option value="USD" <?= (($event['currency'] ?? 'EUR') == 'USD') ? 'selected' : '' ?>>USD</option>
                            <option value="GBP" <?= (($event['currency'] ?? 'EUR') == 'GBP') ? 'selected' : '' ?>>GBP</option>
                            <option value="JPY" <?= (($event['currency'] ?? 'EUR') == 'JPY') ? 'selected' : '' ?>>JPY</option>
                            <option value="AUD" <?= (($event['currency'] ?? 'EUR') == 'AUD') ? 'selected' : '' ?>>AUD</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        
        <h2 class="h5 mb-4 border-bottom pb-2 border-secondary">Variabili JSONB Aggiuntive</h2>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="form-group mb-3">
                    <label class="form-label">Dress Code</label>
                    <input type="text" name="meta_dress_code" class="es-input" value="<?= htmlspecialchars($metadata['dress_code'] ?? '') ?>">
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group mb-3">
                    <label class="form-label">Restrizioni di Età</label>
                    <select name="meta_age_restriction" class="es-input">
                        <option value="">Nessuna</option>
                        <option value="18+" <?= (($metadata['age_restriction'] ?? '') == '18+') ? 'selected' : '' ?>>18+</option>
                        <option value="21+" <?= (($metadata['age_restriction'] ?? '') == '21+') ? 'selected' : '' ?>>21+</option>
                    </select>
                </div>
            </div>
            <div class="col-12">
                <div class="form-group mb-3">
                    <label class="form-label">Ospiti Speciali (separati da virgola)</label>
                    <input type="text" name="meta_special_guests" class="es-input" value="<?= htmlspecialchars(implode(', ', $metadata['special_guests'] ?? [])) ?>">
                </div>
            </div>
        </div>

        <button type="submit" class="es-btn es-btn--primary es-btn--lg w-100 shadow-sm mt-2">
            <i class="bi bi-save"></i> Salva Modifiche
        </button>
    </form>
</div>

<?php 
$content = ob_get_clean(); 
require __DIR__ . '/../layouts/base.php'; ?>