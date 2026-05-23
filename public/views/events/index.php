<?php

/**
 * File: public/views/events/index.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * index.php — Catalogo Pubblico degli Eventi
 * * Permette agli utenti di visualizzare tutti gli eventi pubblicati, con
 * possibilità di filtraggio per categoria. Utilizza i metadati JSONB per 
 * visualizzare le immagini di copertina e i formattatori core per date e valute.
 */

require_once __DIR__ . '/../../../backend/core/CurrencyFormatter.php';

$pageTitle = 'Esplora Eventi';
$bodyClass = 'page-events';
ob_start(); ?>

<div class="container py-5">
    <div class="d-flex flex-column flex-xl-row align-items-start align-items-xl-center justify-content-between gap-3 mb-5">
        <h1 class="h2 fw-bold m-0"><i class="bi bi-search text-accent"></i> Esplora Eventi</h1>
        
        <form method="GET" action="/events" class="d-flex flex-column flex-md-row gap-2 w-100" style="max-width: 800px;">
            <input type="text" name="search" class="es-input py-2 flex-grow-1" placeholder="Cerca evento, luogo o creatore..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
            
            <div class="d-flex gap-2">
                <select name="category" class="es-input py-2 flex-grow-1" style="min-width: 180px;">
                    <option value="">Tutte le Categorie</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= (($categoryId ?? null) === $cat['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="es-btn es-btn--primary px-4"><i class="bi bi-search me-1 d-none d-md-inline"></i> Cerca</button>
            </div>
        </form>
    </div>

    <div class="row g-4">
        <?php if (empty($eventList)): ?>
            <div class="col-12 text-center py-5">
                <i class="bi bi-emoji-frown fs-1 text-muted"></i>
                <p class="mt-3 text-muted">Nessun evento trovato per i criteri selezionati.</p>
            </div>
        <?php else: ?>
            <?php foreach ($eventList as $event): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="stat-card event-card h-100 d-flex flex-column position-relative" style="padding:0;">
                        <?php $meta = json_decode($event['metadata'] ?? '{}', true) ?: []; ?>
                        <?php if (!empty($meta['cover_url'])): ?>
                            <div class="event-card-bg" style="background-image: url('<?= htmlspecialchars($meta['cover_url']) ?>')"></div>
                            <div class="event-card-overlay"></div>
                        <?php endif; ?>
                        
                        <div class="event-card-content d-flex flex-column h-100 p-4">
                            <div class="mb-3 d-flex justify-content-between align-items-start">
                                <span class="badge bg-secondary"><?= htmlspecialchars($event['category_name'] ?: 'Senza Categoria') ?></span>
                                <span class="fw-bold text-accent"><?= CurrencyFormatter::formatOriginal((float)$event['price'], $event['currency'] ?? 'EUR') ?></span>
                            </div>
                            <h3 class="h5 fw-bold mb-1"><?= htmlspecialchars($event['title']) ?></h3>
                            <p class="text-white-50 mb-2" style="font-size: 0.8rem;">
                                di <a href="/organizer/<?= $event['organizer_id'] ?>" class="text-accent text-decoration-none position-relative" style="z-index: 10;" title="Vedi Profilo Organizzatore"><?= htmlspecialchars(($event['organizer_company'] ?? '') ?: (($event['organizer_first_name'] ?? '') ?? 'Organizzatore')) ?> <i class="bi bi-box-arrow-up-right" style="font-size: 0.65rem;"></i></a>
                            </p>
                            <p class="text-white-50 small mb-3 flex-grow-1">
                                <?= htmlspecialchars(substr($event['description'], 0, 100)) ?>...
                            </p>
                            <ul class="list-unstyled small text-white-50 mb-4">
                                <li><i class="bi bi-calendar"></i> <?= htmlspecialchars(DateFormatter::format((string)$event['start_at'])) ?></li>
                                <li><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($event['location']) ?></li>
                            </ul>
                            
                            <a href="/events/<?= $event['id'] ?>" class="stretched-link"></a>
                            <button class="es-btn es-btn--primary es-btn--sm mt-auto w-100 position-relative" style="z-index: 10; pointer-events: none;">Vedi Dettagli <i class="bi bi-arrow-right"></i></button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/base.php';