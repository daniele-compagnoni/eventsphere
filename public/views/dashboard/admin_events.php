<?php

/**
 * File: public/views/dashboard/admin_events.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * admin_events.php — Vista Amministrativa per la Gestione Eventi
 * * Fornisce un'interfaccia centralizzata per il monitoraggio di tutti gli eventi
 * sulla piattaforma, consentendo agli amministratori di verificare lo stato di
 * pubblicazione e procedere alla rimozione forzata in caso di violazioni.
 */

$pageTitle = 'Gestione Eventi | Admin';
$bodyClass = 'page-dashboard page-admin';
$flashes   = SessionManager::getFlashes();
ob_start();
?>

<section class="dashboard-hero dashboard-hero--admin">
    <div class="container">
        <div class="dashboard-header d-flex align-items-center justify-content-between">
            <div>
                <a href="/admin" class="btn btn-outline-secondary btn-sm mb-3">
                    <i class="bi bi-arrow-left"></i> Torna ad Admin
                </a>
                <h1 class="dashboard-title">Gestione Eventi</h1>
                <p class="dashboard-sub">Visibilità globale degli eventi e rimozioni dalla piattaforma</p>
            </div>
        </div>
    </div>
</section>

<section class="py-4">
    <div class="container">
        <div class="list-card">
            <div class="table-responsive">
                <table class="table text-white mb-0 align-middle">
                    <thead class="es-thead">
                        <tr>
                            <th>ID</th>
                            <th>Titolo Evento</th>
                            <th>Organizzatore</th>
                            <th>Data / Ora</th>
                            <th>Azioni</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($eventsList as $e): ?>
                        <tr>
                            <td><span class="text-white-50">#<?= $e['id'] ?></span></td>
                            <td>
                                <strong class="text-white"><?= htmlspecialchars($e['title']) ?></strong>
                                <div>
                                    <small class="text-white-50">
                                        <a href="/events/<?= $e['id'] ?>" target="_blank" class="text-decoration-none" style="color:#5aaaff">
                                            Vedi Pagina Pubblica <i class="bi bi-box-arrow-up-right"></i>
                                        </a>
                                    </small>
                                </div>
                            </td>
                            <td>
                                <a href="/organizer/<?= $e['organizer_id'] ?>" class="text-accent text-decoration-none hover-underline" title="Vedi Profilo Organizzatore">
                                    <?= htmlspecialchars(($e['organizer_company'] ?? '') ?: (($e['organizer_first_name'] ?? '') . ' ' . ($e['organizer_last_name'] ?? ''))) ?> <i class="bi bi-box-arrow-up-right small"></i>
                                </a>
                            </td>
                            <td>
                                <div class="text-white"><?= htmlspecialchars(date('d M Y', strtotime($e['start_at']))) ?></div>
                                <small class="text-white-50"><?= htmlspecialchars(date('H:i', strtotime($e['start_at']))) ?></small>
                            </td>
                            <td>
                                <form action="/admin/events/<?= $e['id'] ?>/delete" method="POST" class="d-inline" onsubmit="return confirm('ATTENZIONE: Sei sicuro di voler eliminare forzatamente questo evento? Questa operazione cancellerà anche tutte le prenotazioni collegate.');">
                                    <input type="hidden" name="_csrf" value="<?= SessionManager::csrfToken() ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" style="font-size:0.75rem;" title="Elimina Evento">
                                        <i class="bi bi-trash"></i> Rimuovi
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($eventsList)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-white-50">Nessun evento attualmente ospitato.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<script src="/assets/js/table-sort.js"></script>

<?php 
$content = ob_get_clean();
require __DIR__ . '/../layouts/base.php';