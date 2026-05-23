<?php

/**
 * File: public/views/admin/admin_reports.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * admin_reports.php — Gestione Segnalazioni di Sicurezza (Trust & Safety)
 * * Interfaccia amministrativa per la moderazione dei contenuti. Consente di
 * esaminare le segnalazioni inviate dagli utenti riguardo a profili o eventi,
 * aggiornare lo stato dei ticket e intervenire per mantenere l'integrità della piattaforma.
 */

$pageTitle = 'Gestione Segnalazioni Sicurezza';
$bodyClass = 'page-dashboard page-admin';
$flashes   = SessionManager::getFlashes();
ob_start(); 
?>

<section class="dashboard-hero dashboard-hero--admin border-bottom border-secondary mb-0">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <h1 class="dashboard-title h2 mb-2"><i class="bi bi-shield-exclamation text-accent me-2"></i> Ticket Trust &amp; Safety</h1>
            <p class="text-white-50 mb-0">Valuta i contenuti segnalati, rimuovi profili malevoli e risolvi i conflitti tra utenti a livello globale.</p>
        </div>
        <a href="/admin" class="es-btn es-btn--ghost text-white text-decoration-none shadow-sm"><i class="bi bi-arrow-left"></i> Torna alla Dashboard</a>
    </div>
</section>

<section class="py-5" style="background: var(--bg-base); min-height: 60vh;">
    <div class="container">
        <div class="list-card rounded-4 border-0" style="background: var(--surface);">
            <div class="table-responsive">
                <table class="table text-white mb-0 align-middle" style="--bs-table-bg: transparent; --bs-table-color: #f8f9fa; --bs-table-border-color: rgba(255,255,255,0.08);">
                    <thead class="es-thead border-bottom border-top border-secondary opacity-75">
                        <tr>
                            <th>ID Ticket</th>
                            <th>Stato</th>
                            <th>Segnalatore</th>
                            <th>Bersaglio</th>
                            <th>Motivazione</th>
                            <th>Data Invio</th>
                            <th>Azioni</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reportsList as $r): ?>
                        <tr>
                            <td><span class="text-white-50 fw-bold">#<?= $r['id'] ?></span></td>
                            <td>
                                <?php if ($r['status'] === 'open'): ?>
                                    <span class="badge" style="background-color: var(--err); color: #fff;">Ticket Aperto</span>
                                <?php elseif ($r['status'] === 'resolved'): ?>
                                    <span class="badge" style="background-color: var(--ok); color: #000;">Risolto</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary text-white">Archiviato</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars($r['reporter_first'] . ' ' . $r['reporter_last']) ?></div>
                                <div class="text-white-50 small"><a href="mailto:<?= htmlspecialchars($r['reporter_email']) ?>" class="text-accent text-decoration-none"><?= htmlspecialchars($r['reporter_email']) ?></a></div>
                            </td>
                            <td>
                                <?php if ($r['target_type'] === 'user'): ?>
                                    <a href="/admin/users" class="badge bg-primary text-decoration-none shadow-sm border border-light border-opacity-25" title="Analizza Profilo Utente Segnalato">Utente #<?= $r['target_id'] ?> <i class="bi bi-box-arrow-up-right small"></i></a>
                                <?php elseif ($r['target_type'] === 'event'): ?>
                                    <a href="/events/<?= $r['target_id'] ?>" target="_blank" class="badge bg-info text-dark text-decoration-none shadow-sm border border-light border-opacity-50" title="Ispeziona Pagina Pubblica Evento">Evento #<?= $r['target_id'] ?> <i class="bi bi-box-arrow-up-right small"></i></a>
                                <?php endif; ?>
                            </td>
                            <td style="max-width: 300px;">
                                <div class="p-2 border border-secondary rounded" style="background: rgba(255,255,255,0.05); font-size: 0.85rem; color: #f8f9fa;">
                                    "<?= htmlspecialchars($r['reason']) ?>"
                                </div>
                            </td>
                            <td class="text-white-50 small">
                                <div><?= htmlspecialchars(date('d M Y', strtotime($r['created_at']))) ?></div>
                                <div><?= htmlspecialchars(date('H:i', strtotime($r['created_at']))) ?></div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <form action="/admin/reports/<?= $r['id'] ?>/status" method="POST" class="m-0">
                                        <input type="hidden" name="_csrf" value="<?= SessionManager::csrfToken() ?>">
                                        <select name="status" class="es-input border-secondary py-1 px-2 m-0" style="font-size: 0.75rem; width: 110px;" onchange="this.form.submit()">
                                            <option value="open" <?= $r['status'] === 'open' ? 'selected' : '' ?>>Aperto</option>
                                            <option value="resolved" <?= $r['status'] === 'resolved' ? 'selected' : '' ?>>Risolto</option>
                                            <option value="dismissed" <?= $r['status'] === 'dismissed' ? 'selected' : '' ?>>Archiviato</option>
                                        </select>
                                    </form>
                                    <form action="/admin/reports/<?= $r['id'] ?>/delete" method="POST" class="m-0" onsubmit="return confirm('ATTENZIONE: Sei sicuro di voler eliminare permanentemente questa segnalazione dallo storico del sistema?');">
                                        <input type="hidden" name="_csrf" value="<?= SessionManager::csrfToken() ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger border-0 p-1 px-2 hover-opacity-100" title="Elimina Segnalazione"><i class="bi bi-trash3-fill"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($reportsList)): ?>
                        <tr><td colspan="7" class="text-center py-5">
                            <i class="bi bi-shield-check text-ok opacity-75" style="font-size:3rem;"></i>
                            <h4 class="mt-3 text-white h5 fw-bold">Nessun incidente attivo.</h4>
                            <p class="text-white-50">L'ambiente della piattaforma è attualmente sicuro.</p>
                        </td></tr>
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
?>