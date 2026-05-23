<?php

/**
 * File: public/views/dashboard/customer.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * customer.php — Dashboard Cliente (Partecipante)
 * * Fornisce un punto di accesso centralizzato per l'utente finale.
 * Visualizza statistiche rapide sui biglietti attivi, eventi passati e salvati,
 * offrendo scorciatoie per la gestione delle prenotazioni e la scoperta di nuovi eventi.
 */

$pageTitle = 'La Mia Dashboard';
$bodyClass = 'page-dashboard';
$flashes   = SessionManager::getFlashes();
ob_start(); ?>

<section class="dashboard-hero">
    <div class="container">
        <div class="dashboard-header">
            <div>
                <h1 class="dashboard-title">Bentornato, <?= htmlspecialchars($user['first_name']) ?> <i class="bi bi-stars text-accent"></i></h1>
                <p class="dashboard-sub">I tuoi prossimi eventi e le tue prenotazioni</p>
            </div>
            <a href="/events" class="es-btn es-btn--primary">
                <i class="bi bi-search"></i> Sfoglia Eventi
            </a>
        </div>
    </div>
</section>

<section class="py-4">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-card__icon text-accent"><i class="bi bi-ticket-perforated"></i></div>
                    <div class="stat-card__value"><?= $activeTickets ?? 0 ?></div>
                    <div class="stat-card__label">Biglietti Attivi</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-card__icon text-ok"><i class="bi bi-calendar-check"></i></div>
                    <div class="stat-card__value">0</div>
                    <div class="stat-card__label">Eventi Frequentati (Passati)</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-card__icon text-warn"><i class="bi bi-heart"></i></div>
                    <div class="stat-card__value">0</div>
                    <div class="stat-card__label">Eventi Salvati</div>
                </div>
            </div>
        </div>

        <?php if (($activeTickets ?? 0) === 0): ?>
            <div class="dash-empty mt-5 text-center">
                <i class="bi bi-calendar2-x dash-empty__icon"></i>
                <p class="dash-empty__text">Non hai ancora prenotato alcun evento.</p>
                <a href="/events" class="es-btn es-btn--primary mt-3">
                    <i class="bi bi-search"></i> Esplora Eventi
                </a>
            </div>
        <?php else: ?>
            <div class="mt-5 text-center">
                <a href="/dashboard/tickets" class="es-btn es-btn--primary es-btn--lg">
                    <i class="bi bi-ticket-detailed"></i> Visualizza i Miei Biglietti
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php $content = ob_get_clean();
require __DIR__ . '/../layouts/base.php';