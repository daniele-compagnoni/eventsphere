<?php 
/**
 * File: public/views/events/show.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * show.php — Pagina Dettaglio Evento Pubblico
 * * Visualizza le informazioni complete di un evento, inclusi metadati JSONB 
 * dinamici. Fornisce interfacce contestuali per Organizzatori (console di gestione), 
 * Amministratori (supervisione) e Clienti (form di prenotazione).
 */

require_once __DIR__ . '/../../../backend/core/CurrencyFormatter.php'; 
?>
<?php
$pageTitle = $event['title'];
$bodyClass = 'page-events';
ob_start(); ?>

<?php
$metadata = json_decode($event['metadata'] ?? '{}', true) ?: [];
$coverUrl = !empty($metadata['cover_url']) ? $metadata['cover_url'] : 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?ixlib=rb-4.0.3&auto=format&fit=crop&w=2000&q=80';
?>

<section class="hero position-relative d-flex align-items-center" style="min-height: 50vh;">
    <?php if($coverUrl): ?>
        <div class="position-absolute w-100 h-100" style="background: url('<?= htmlspecialchars($coverUrl) ?>') center/cover no-repeat; z-index: 0; filter: brightness(0.6) saturate(1.2);"></div>
        <div class="position-absolute w-100 h-100" style="background: linear-gradient(to bottom, rgba(18,18,22,0.2) 0%, rgba(18,18,22,0.6) 60%, var(--bg-base) 100%); z-index: 1;"></div>
    <?php endif; ?>
    
    <div class="container position-relative text-center pt-5 mt-4" style="z-index: 2;">
        <span class="badge shadow-sm mb-4 border border-secondary border-opacity-50" style="backdrop-filter: blur(10px); background: rgba(10,132,255,0.8);"><?= htmlspecialchars($event['category_name'] ?? 'Evento') ?></span>
        
        <h1 class="display-3 fw-bold mb-4 text-white" style="letter-spacing: -1.5px; text-shadow: 0 10px 30px rgba(0,0,0,0.5); word-wrap: break-word;">
            <?= htmlspecialchars($event['title']) ?>
        </h1>
        
        <div class="d-flex flex-wrap align-items-center justify-content-center gap-4 mb-4 mt-2">
            <div class="d-flex align-items-center">
                <div class="avatar-container me-3">
                    <a href="/organizer/<?= $event['organizer_id'] ?>" style="display:block;">
                        <img src="<?= htmlspecialchars(($event['organizer_avatar'] ?? '') ?: 'https://ui-avatars.com/api/?name=' . urlencode(($event['organizer_first_name']??'') . ' ' . ($event['organizer_last_name']??'')) . '&background=0a84ff&color=fff&size=40') ?>" 
                             alt="Organizzatore" class="avatar-img shadow-sm" style="width: 55px; height: 55px; object-fit: cover;">
                    </a>
                </div>
                <div class="text-start">
                    <span class="d-block text-white-50 small text-uppercase fw-bold" style="letter-spacing: 0.5px;">Organizzato da</span>
                    <span class="lead text-light mb-0 fw-semibold">
                        <a href="/organizer/<?= $event['organizer_id'] ?>" class="text-white text-decoration-none border-bottom border-secondary border-opacity-50 pb-1 hover-text-accent transition-all" title="Vedi Profilo Aziendale">
                            <?= htmlspecialchars($event['organizer_company'] ?: ($event['organizer_first_name']??'')) ?> <i class="bi bi-box-arrow-up-right small text-accent ms-1"></i>
                        </a>
                    </span>
                </div>
            </div>
            
            <?php if (Auth::check()): ?>
            <div class="ms-md-4 border-start border-secondary border-opacity-50 ps-md-4">
                <button type="button" class="btn btn-sm btn-outline-danger shadow-sm rounded-pill px-3 es-btn-animate" data-bs-toggle="modal" data-bs-target="#reportModal" title="Segnala Evento">
                    <i class="bi bi-flag-fill me-1"></i> Segnala
                </button>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="d-flex flex-wrap justify-content-center gap-4 text-white-50 fs-6 mt-5 pt-4 border-top border-secondary border-opacity-25 mx-auto" style="max-width: 800px;">
            <div class="d-flex align-items-center"><i class="bi bi-calendar-event text-accent me-2 fs-5"></i> <?= htmlspecialchars(DateFormatter::format((string)$event['start_at'])) ?></div>
            <div class="d-flex align-items-center"><i class="bi bi-geo-alt text-danger me-2 fs-5"></i> <?= htmlspecialchars($event['location']) ?></div>
            <div class="d-flex align-items-center">
                <i class="bi bi-cash-coin text-ok me-2 fs-5"></i>
                <div class="d-flex flex-column">
                    <span><?= CurrencyFormatter::formatOriginal((float)$event['price'], $event['currency'] ?? 'EUR') ?></span>
                    <small class="text-muted" style="font-size: 0.7rem;">≈ <?= CurrencyFormatter::format((float)$event['price'], $event['currency'] ?? 'EUR') ?></small>
                </div>
            </div>
            <div class="d-flex align-items-center"><i class="bi bi-people text-info me-2 fs-5"></i> Capacità: <?= (int)$event['capacity'] ?></div>
        </div>
    </div>
</section>

<div class="container py-5">

    <?php if (class_exists('Auth') && Auth::check() && Auth::user()['id'] === $event['organizer_id']): ?>
    <div class="mb-4 p-4 rounded-4 shadow-sm border border-secondary border-opacity-50" style="background: rgba(10,132,255,0.05);">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h4 class="h5 mb-1 text-accent fw-bold"><i class="bi bi-shield-lock-fill"></i> Console Organizzatore</h4>
                <p class="text-white-50 small mb-0">Sei l'host di questo evento. Accedi agli elenchi dei partecipanti e alla configurazione qui sotto.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="/business/events/<?= $event['id'] ?>/participants/pdf" class="es-btn es-btn--primary btn-sm px-3" target="_blank">
                    <i class="bi bi-file-earmark-pdf"></i> Elenco Partecipanti
                </a>
                <a href="/business/events/<?= $event['id'] ?>/edit" class="es-btn es-btn--ghost btn-sm px-3">
                    <i class="bi bi-pencil"></i> Modifica Evento
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (class_exists('Auth') && Auth::check() && Auth::role() === 'admin'): ?>
    <div class="mb-4 p-4 rounded-4 shadow-sm border border-danger border-opacity-25" style="background: rgba(239,68,68,0.05);">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h4 class="h5 mb-1 text-danger fw-bold"><i class="bi bi-shield-shaded"></i> Supervisione Amministrativa</h4>
                <p class="text-white-50 small mb-0">Privilegi elevati attivi. Monitora lo stato dell'evento o termina la pubblicazione se necessario.</p>
            </div>
            <div>
                <form action="/admin/events/<?= $event['id'] ?>/delete" method="POST" onsubmit="return confirm('AZIONE CRITICA: Sei sicuro di voler eliminare permanentemente questo evento dalla piattaforma? L\'azione non è reversibile.');">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(SessionManager::csrfToken()) ?>">
                    <button type="submit" class="es-btn es-btn--primary btn-sm px-4" style="background: #ef4444;">
                        <i class="bi bi-trash3-fill me-1"></i> Rimuovi Inserzione
                    </button>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-8">
            <div class="stat-card mb-4 border-top border-secondary border-opacity-50 shadow-sm" style="text-align: left; padding: 2.5rem 2.5rem;">
                <h2 class="h4 mb-4 text-white fw-bold" style="letter-spacing:-0.5px;">Informazioni sull'Evento</h2>
                <div class="text-white-50" style="white-space: pre-line; line-height: 1.8; font-size: 1.05rem; word-wrap: break-word;">
                    <?= htmlspecialchars($event['description']) ?>
                </div>
            </div>
            
            <?php if (!empty($metadata)): ?>
            <div class="stat-card mb-4 border-top border-secondary border-opacity-50 shadow-sm" style="text-align: left; padding: 2.5rem 2.5rem;">
                <h2 class="h4 mb-4 text-white fw-bold" style="letter-spacing:-0.5px;">Dettagli Aggiuntivi</h2>
                <div class="d-flex flex-column gap-3">
                    <?php if (!empty($metadata['dress_code'])): ?>
                    <div class="d-flex align-items-center p-3 rounded-4" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08);">
                        <div class="d-flex align-items-center justify-content-center rounded-circle shadow-sm me-4" style="width: 50px; height: 50px; background: rgba(10,132,255,0.12); border: 1px solid rgba(10,132,255,0.25); flex-shrink: 0;">
                            <i class="bi bi-person-badge text-accent fs-4"></i>
                        </div>
                        <div>
                            <span class="d-block text-white-50 small fw-bold text-uppercase mb-1" style="letter-spacing: 1px;">Dress Code</span>
                            <span class="fs-5 text-white fw-medium"><?= htmlspecialchars($metadata['dress_code']) ?></span>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($metadata['age_restriction'])): ?>
                    <div class="d-flex align-items-center p-3 rounded-4" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08);">
                        <div class="d-flex align-items-center justify-content-center rounded-circle shadow-sm me-4" style="width: 50px; height: 50px; background: rgba(255,159,10,0.12); border: 1px solid rgba(255,159,10,0.25); flex-shrink: 0;">
                            <i class="bi bi-exclamation-triangle text-warn fs-4"></i>
                        </div>
                        <div>
                            <span class="d-block text-white-50 small fw-bold text-uppercase mb-1" style="letter-spacing: 1px;">Restrizione Età</span>
                            <span class="fs-5 text-white fw-medium"><?= htmlspecialchars($metadata['age_restriction']) ?></span>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($metadata['special_guests'])): ?>
                    <div class="d-flex align-items-center p-3 rounded-4" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08);">
                        <div class="d-flex align-items-center justify-content-center rounded-circle shadow-sm me-4" style="width: 50px; height: 50px; background: rgba(217,70,239,0.12); border: 1px solid rgba(217,70,239,0.25); flex-shrink: 0;">
                            <i class="bi bi-star" style="color: #d946ef; font-size: 1.35rem;"></i>
                        </div>
                        <div>
                            <span class="d-block text-white-50 small fw-bold text-uppercase mb-1" style="letter-spacing: 1px;">Ospiti Speciali</span>
                            <span class="fs-5 text-white fw-medium"><?= htmlspecialchars(implode(', ', $metadata['special_guests'])) ?></span>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <?php if (!class_exists('Auth') || !Auth::check() || (Auth::role() !== 'business' && Auth::role() !== 'admin')): ?>
        <div class="col-lg-4 mt-5 mt-lg-0">
            <div class="stat-card sticky-lg-top shadow-lg" style="z-index: 990; top: 120px; padding: 2.5rem 2rem; border-top: 1px solid rgba(255,255,255,0.15) !important;">
                <h3 class="h4 mb-4 text-center text-white fw-bold" style="letter-spacing:-0.5px;"><i class="bi bi-ticket-perforated text-accent me-2"></i> Prenota Biglietti</h3>
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-white-50">Prezzo per biglietto</span>
                    <div class="d-flex flex-column align-items-end">
                        <span class="fw-bold fs-4 text-white"><?= CurrencyFormatter::formatOriginal((float)$event['price'], $event['currency'] ?? 'EUR') ?></span>
                        <span class="text-muted small" style="font-size: 0.8rem;">≈ <?= CurrencyFormatter::format((float)$event['price'], $event['currency'] ?? 'EUR') ?></span>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between mb-4 border-bottom pb-4 border-secondary border-opacity-50">
                    <span class="text-white-50">Posti Disponibili</span>
                    <span class="fw-bold fs-5 <?= $event['capacity'] > 0 ? 'text-ok' : 'text-danger' ?>"><?= $event['capacity'] ?></span>
                </div>
                
                <?php if ($event['capacity'] > 0): ?>
                    <form action="/bookings" method="POST">
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(SessionManager::csrfToken()) ?>">
                        <input type="hidden" name="event_id" value="<?= $event['id'] ?>">
                        <div class="mb-4">
                            <label class="form-label text-white-50 small fw-bold mb-3 d-block text-center">Quantità desiderata</label>
                            <div class="d-flex align-items-center justify-content-between mx-auto p-2 rounded-pill shadow-sm es-qty-container">
                                <button type="button" id="btnDecreaseQty" class="btn rounded-circle d-flex align-items-center justify-content-center text-white transition-all p-0 es-qty-btn es-qty-btn-decrease">
                                    <i class="bi bi-dash-lg fs-5"></i>
                                </button>
                                
                                <input type="number" id="ticketQty" name="quantity" class="form-control es-qty-input bg-transparent border-0 text-white text-center fs-3 fw-bolder px-1 m-0" value="1" min="1" max="<?= $event['capacity'] ?>">
                                
                                <button type="button" id="btnIncreaseQty" class="btn rounded-circle d-flex align-items-center justify-content-center text-white transition-all p-0 es-qty-btn es-qty-btn-increase">
                                    <i class="bi bi-plus-lg fs-5"></i>
                                </button>
                            </div>
                        </div>
                        <button type="submit" class="es-btn es-btn--primary es-btn--full es-btn-animate py-3 fs-5 shadow-lg border-0" style="background: linear-gradient(135deg, #0a84ff, #0056b3);">
                            <i class="bi bi-check2-circle me-1"></i> Completa Prenotazione
                        </button>
                    </form>
                <?php else: ?>
                    <button class="es-btn es-btn--ghost es-btn--full text-danger border-danger py-3 fs-5" disabled>Tutto Esaurito</button>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if (Auth::check()): ?>
<div class="modal fade" id="reportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-secondary shadow-lg blur-panel" style="background: var(--surface);">
            <div class="modal-header border-bottom border-secondary border-opacity-50">
                <h5 class="modal-title h5 text-white fw-bold"><i class="bi bi-shield-exclamation text-danger me-2"></i> Segnala Evento</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Chiudi"></button>
            </div>
            <form action="/reports" method="POST">
                <input type="hidden" name="_csrf" value="<?= SessionManager::csrfToken() ?>">
                <input type="hidden" name="target_type" value="event">
                <input type="hidden" name="target_id" value="<?= $event['id'] ?>">
                
                <div class="modal-body">
                    <p class="text-white-50 small">Il nostro team Trust & Safety esamina ogni segnalazione. Descrivi perché questo evento viola le linee guida o le normative locali.</p>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Motivazione Dettagliata</label>
                        <textarea name="reason" class="es-input border-secondary text-white" rows="4" required placeholder="es. biglietti fraudolenti, immagini offensive, truffa..."></textarea>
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