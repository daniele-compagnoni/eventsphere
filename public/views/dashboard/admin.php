<?php

/**
 * File: public/views/dashboard/admin.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * admin.php — Vista principale del Pannello di Amministrazione
 *
 * Fornisce una panoramica globale dello stato della piattaforma, visualizzando
 * statistiche aggregate (utenti, eventi, biglietti, segnalazioni) e offrendo
 * scorciatoie rapide per le principali operazioni di gestione e moderazione.
 */

$pageTitle = 'Pannello di Amministrazione';
$bodyClass = 'page-dashboard page-admin';
$flashes   = SessionManager::getFlashes();
ob_start(); ?>

<section class="dashboard-hero dashboard-hero--admin">
    <div class="container">
        <div class="dashboard-header">
            <div>
                <h1 class="dashboard-title">Pannello di Amministrazione</h1>
                <p class="dashboard-sub">Gestione e supervisione globale della piattaforma</p>
            </div>
        </div>
    </div>
</section>

<section class="py-4">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-card__icon text-accent"><i class="bi bi-people"></i></div>
                    <div class="stat-card__value"><?= htmlspecialchars((string)($stats['total_users'] ?? 0)) ?></div>
                    <div class="stat-card__label">Utenti Totali</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-card__icon text-ok"><i class="bi bi-calendar-event"></i></div>
                    <div class="stat-card__value"><?= htmlspecialchars((string)($stats['total_events'] ?? 0)) ?></div>
                    <div class="stat-card__label">Eventi Totali</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-card__icon text-warn"><i class="bi bi-ticket-perforated"></i></div>
                    <div class="stat-card__value"><?= htmlspecialchars((string)($stats['tickets_issued'] ?? 0)) ?></div>
                    <div class="stat-card__label">Biglietti Emessi</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-card__icon" style="color:#f87171"><i class="bi bi-shield-exclamation"></i></div>
                    <div class="stat-card__value"><?= htmlspecialchars((string)($stats['open_reports'] ?? 0)) ?></div>
                    <div class="stat-card__label">Segnalazioni Aperte</div>
                </div>
            </div>
        </div>

        <div class="row g-3 mt-4">
            <div class="col-md-3">
                <a href="/admin/users" class="text-decoration-none">
                    <div class="admin-action-card shadow-sm">
                        <i class="bi bi-person-lines-fill"></i>
                        <span>Gestisci Utenti</span>
                        <i class="bi bi-chevron-right ms-auto"></i>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <a href="/admin/events" class="text-decoration-none">
                    <div class="admin-action-card shadow-sm">
                        <i class="bi bi-calendar2-week"></i>
                        <span>Gestisci Eventi</span>
                        <i class="bi bi-chevron-right ms-auto"></i>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <a href="/admin/reports" class="text-decoration-none">
                    <div class="admin-action-card shadow-sm border border-danger border-opacity-25" style="background: rgba(220,53,69,0.05);">
                        <i class="bi bi-shield-exclamation text-danger"></i>
                        <span>Esamina Segnalazioni</span>
                        <i class="bi bi-chevron-right ms-auto text-danger"></i>
                    </div>
                </a>
            </div>
            <div class="col-md-3">
                <a href="/admin/export" class="text-decoration-none">
                    <div class="admin-action-card shadow-sm">
                        <i class="bi bi-file-earmark-code"></i>
                        <span>Esporta Utenti</span>
                        <i class="bi bi-chevron-right ms-auto"></i>
                    </div>
                </a>
            </div>
        </div>
    </div>
</section>

<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/base.php'; ?>