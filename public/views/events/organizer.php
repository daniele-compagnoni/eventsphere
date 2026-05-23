<?php

/**
 * File: public/views/events/organizer.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * organizer.php — Profilo Pubblico dell'Organizzatore
 * * Visualizza le informazioni di un utente Business, inclusi i dettagli della
 * compagnia e l'elenco degli eventi attualmente attivi. Integra un sistema
 * di segnalazione (report) per la moderazione dei contenuti.
 */

$pageTitle = htmlspecialchars($organizer['company_name'] ?: ($organizer['first_name'] . ' ' . $organizer['last_name'])) . ' | Profilo Organizzatore';
$bodyClass = 'page-organizer';
$flashes   = SessionManager::getFlashes();

require_once __DIR__ . '/../../../backend/core/CurrencyFormatter.php';
ob_start(); 
?>

<section class="hero dashboard-hero border-bottom border-secondary mb-0 pb-5" style="background: radial-gradient(circle at center, rgba(10, 132, 255, 0.1) 0%, var(--bg-base) 100%); padding-top: 5rem;">
    <div class="container text-center">
        <div class="avatar-large-container mx-auto mb-3 position-relative d-inline-block">
            <?php 
                $avatarUrl = $organizer['avatar_url'] ?? '';
                $fallbackName = urlencode(($organizer['first_name'] ?? '') . ' ' . ($organizer['last_name'] ?? ''));
                $avatarSrc = $avatarUrl ?: 'https://ui-avatars.com/api/?name=' . $fallbackName . '&background=0a84ff&color=fff&size=200';
            ?>
            <img src="<?= htmlspecialchars($avatarSrc) ?>" alt="Avatar Organizzatore" class="avatar-large" style="width:130px;height:130px; border:3px solid var(--border-top); box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
            <div class="avatar-badge business avatar-large-badge d-flex align-items-center justify-content-center" style="font-size:1.4rem; bottom:12px; right:-5px; width:38px;height:38px; box-shadow: 0 4px 12px rgba(10,132,255,0.4);" title="Organizzatore Verificato"><i class="bi bi-patch-check-fill"></i></div>
        </div>
        <h1 class="display-5 fw-bold text-white mb-2" style="letter-spacing:-1px;"><?= htmlspecialchars(($organizer['company_name'] ?? '') ?: (($organizer['first_name'] ?? '') . ' ' . ($organizer['last_name'] ?? ''))) ?></h1>
        <div class="text-white-50 lead mb-4 d-flex align-items-center justify-content-center gap-2">
            <div><i class="bi bi-envelope-fill text-accent"></i> <a href="mailto:<?= htmlspecialchars($organizer['email'] ?? '') ?>" class="text-white-50 text-decoration-none"><?= htmlspecialchars($organizer['email'] ?? '') ?></a></div>
            <?php if (Auth::check()): ?>
            <div class="border-start border-secondary ps-2 ms-1">
                <button type="button" class="btn btn-sm p-0 m-0 border-0 text-danger hover-opacity-100 opacity-75" data-bs-toggle="modal" data-bs-target="#reportModal" title="Segnala Profilo">
                    <i class="bi bi-flag-fill"></i>
                </button>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="d-flex justify-content-center gap-5 mt-3 text-white-50">
            <div class="text-center">
                <strong class="text-white h3 d-block mb-0"><?= count($events) ?></strong>
                <span class="text-uppercase small fw-bold" style="letter-spacing:1px;font-size:0.75rem;">Eventi Attivi</span>
            </div>
            <div class="text-center">
                <strong class="text-white h3 d-block mb-0"><?= htmlspecialchars(date('Y', strtotime($organizer['created_at']))) ?></strong>
                <span class="text-uppercase small fw-bold" style="letter-spacing:1px;font-size:0.75rem;">Iscritto dal</span>
            </div>
        </div>
    </div>
</section>

<section class="py-5" style="background: var(--bg-base); min-height: 50vh;">
    <div class="container pb-5">
        <h2 class="h4 mb-4 fw-bold text-white">Eventi in Programma</h2>
        
        <?php if (empty($events)): ?>
            <div class="text-center py-5 glass-panel rounded-4">
                <i class="bi bi-calendar3-x text-white-50" style="font-size: 3rem;"></i>
                <h3 class="mt-3 text-white h4">Nessun evento attivo al momento</h3>
                <p class="text-white-50 mb-0">Torna a trovarci più tardi per scoprire le nuove esperienze annunciate.</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($events as $event): ?>
                    <div class="col-md-4">
                        <div class="card event-card h-100 border-0" style="border-radius: var(--radius-lg); overflow:hidden; background: var(--surface);">
                            <?php 
                                $metaData = json_decode($event['metadata'] ?? '{}', true) ?: []; 
                                $bg = $metaData['cover_url'] ?? null;
                            ?>
                            <?php if ($bg): ?>
                                <div class="event-card-bg" style="background-image: url('<?= htmlspecialchars($bg) ?>');"></div>
                            <?php endif; ?>
                            <div class="event-card-overlay"></div>
                            <div class="card-body event-card-content d-flex flex-column text-start p-4">
                                <span class="badge bg-primary mb-3 align-self-start shadow-sm"><?= htmlspecialchars($event['category_name']) ?></span>
                                <h4 class="card-title h5 text-white fw-bold mb-2"><?= htmlspecialchars($event['title']) ?></h4>
                                <div class="text-white-50 small mb-3 flex-grow-1">
                                    <div class="mb-1"><i class="bi bi-calendar-event text-accent me-1"></i> <?= htmlspecialchars(date('d M Y - H:i', strtotime($event['start_at']))) ?></div>
                                    <div class="mb-1"><i class="bi bi-geo-alt text-danger me-1"></i> <?= htmlspecialchars($event['location']) ?></div>
                                    <div class="mb-1 fw-bold text-ok"><i class="bi bi-cash-coin me-1"></i> <?= CurrencyFormatter::formatOriginal((float)$event['price'], $event['currency'] ?? 'EUR') ?></div>
                                </div>
                                <a href="/events/<?= $event['id'] ?>" class="btn btn-outline-light btn-sm mt-3 fw-bold w-100 stretched-link" style="backdrop-filter: blur(5px);">Vedi Evento</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if (Auth::check()): ?>
<div class="modal fade" id="reportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-secondary shadow-lg blur-panel" style="background: var(--surface);">
            <div class="modal-header border-bottom border-secondary border-opacity-50">
                <h5 class="modal-title h5 text-white fw-bold"><i class="bi bi-shield-exclamation text-danger me-2"></i> Segnala Profilo Organizzatore</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Chiudi"></button>
            </div>
            <form action="/reports" method="POST">
                <input type="hidden" name="_csrf" value="<?= SessionManager::csrfToken() ?>">
                <input type="hidden" name="target_type" value="user">
                <input type="hidden" name="target_id" value="<?= $organizer['id'] ?>">
                
                <div class="modal-body">
                    <p class="text-white-50 small">Il nostro team Trust & Safety esamina tutte le segnalazioni. Descrivi perché questo organizzatore viola le linee guida della piattaforma.</p>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Motivazione Dettagliata</label>
                        <textarea name="reason" class="es-input border-secondary text-white" rows="4" required placeholder="es. furto d'identità, comportamento offensivo, spam..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top border-secondary border-opacity-50">
                    <button type="button" class="btn text-white-50" data-bs-dismiss="modal">Annulla</button>
                    <button type="submit" class="es-btn es-btn--primary" style="background: var(--err);"><i class="bi bi-flag-fill me-1"></i> Invia Segnalazione</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php 
$content = ob_get_clean();
require __DIR__ . '/../layouts/base.php';
?>