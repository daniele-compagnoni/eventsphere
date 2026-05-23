<?php
/**
 * File: public/views/home.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * Home Page — Il punto di ingresso principale della piattaforma.
 * Gestisce la sezione Hero dinamica, la vetrina delle feature e il widget
 * in Vanilla JS per il caricamento asincrono degli eventi in arrivo.
 */

$pageTitle = 'Scopri Eventi Straordinari';
$bodyClass = 'page-home';
$flashes   = SessionManager::getFlashes();
ob_start(); ?>

<!-- Hero Section -->
<section class="position-relative overflow-hidden d-flex align-items-center border-bottom border-dark"
         style="min-height: 85vh; background: radial-gradient(circle at center top, rgba(10,132,255,0.12) 0%, var(--bg-base) 70%);">

    <!-- Immagine di sfondo con effetto di luce atmosferica-->
    <div class="position-absolute w-100 h-100 top-0 start-0"
         style="background: url('https://images.unsplash.com/photo-1540575467063-178a50c2df87?ixlib=rb-4.0.3&auto=format&fit=crop&w=2000&q=80') center/cover no-repeat;
                opacity: 0.1;
                z-index: 0;
                mix-blend-mode: overlay;">
    </div>

    <!-- Container del testo principale presente nell'Hero-->
    <div class="container position-relative text-center" style="z-index: 1;">
        <div class="mx-auto" style="max-width: 900px;">

            <!-- Definizione del titolo principale-->
            <h1 class="display-2 fw-bold text-white mb-4"
                style="letter-spacing: -2px; text-shadow: 0 10px 30px rgba(0,0,0,0.5);">
                Eventi che ridefiniscono<br>
                <span style="background-image: linear-gradient(90deg, #0a84ff, #8a2be2);
                             -webkit-background-clip: text;
                             background-clip: text;
                             color: transparent;">
                    la tua Realtà.
                </span>
            </h1>

            <!-- Sottotitolo (breve descrizione del sito) -->
            <p class="lead text-white-50 mb-5 mx-auto fs-4"
               style="max-width: 700px; font-weight: 400; line-height: 1.6;">
                Progettato per scoprire concerti locali, grandi conferenze tech
                e festival internazionali indimenticabili più velocemente che mai.
            </p>

            <!-- Bottoni principali a seconda che l'utente sia loggato o meno (verifica tramite Auth::check()) -->
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <?php if (Auth::check()): ?>
                    <a href="<?= htmlspecialchars(Auth::homeForRole()) ?>"
                       class="btn btn-lg fw-bold px-5 py-3 rounded-pill text-white shadow-lg border-0 es-btn-animate"
                       style="background: linear-gradient(135deg, #0a84ff, #0056b3); font-size: 1.1rem;">
                        <i class="bi bi-speedometer2 me-1"></i> Accedi alla Dashboard
                    </a>
                <?php else: ?>
                    <a href="/register"
                       class="btn btn-lg fw-bold px-5 py-3 rounded-pill text-white shadow-lg border-0 es-btn-animate"
                       style="background: linear-gradient(135deg, #0a84ff, #0056b3); font-size: 1.1rem;">
                        Crea un Account Gratuito
                    </a>
                    <a href="/events"
                       class="btn btn-lg fw-bold px-5 py-3 rounded-pill text-white shadow-sm border border-secondary es-btn-animate"
                       style="background: rgba(255,255,255,0.05); font-size: 1.1rem; backdrop-filter: blur(10px);">
                        Esplora il Catalogo
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Sezione che presenta le funzionalità principali della piattaforma -->
<section class="py-5" style="background: var(--bg-2);">
    <div class="container py-4">
        <div class="row g-5">

            <div class="col-md-4 text-center text-md-start">
                <div class="d-inline-flex align-items-center justify-content-center bg-dark text-accent rounded-circle mb-4 border border-secondary shadow-sm"
                     style="width: 72px; height: 72px;">
                    <i class="bi bi-cpu fs-3"></i>
                </div>
                <h3 class="h4 fw-bold text-white mb-3">Ticketing Intelligente</h3>
                <p class="text-white-50" style="line-height: 1.7;">
                    Firme QR sicure e verificabili generate istantaneamente alla prenotazione.
                    Elimina completamente la traccia cartacea fisica.
                </p>
            </div>

            <div class="col-md-4 text-center text-md-start">
                <div class="d-inline-flex align-items-center justify-content-center bg-dark text-info rounded-circle mb-4 border border-secondary shadow-sm"
                     style="width: 72px; height: 72px;">
                    <i class="bi bi-bar-chart-fill fs-3"></i>
                </div>
                <h3 class="h4 fw-bold text-white mb-3">Analytics Aziendali</h3>
                <p class="text-white-50" style="line-height: 1.7;">
                    Gli organizzatori indipendenti ricevono hub di telemetria nativi per
                    tracciare i flussi di partecipanti e le metriche dei ricavi in tempo reale.
                </p>
            </div>

            <div class="col-md-4 text-center text-md-start">
                <div class="d-inline-flex align-items-center justify-content-center bg-dark rounded-circle mb-4 shadow-sm"
                     style="color: #d946ef; width: 72px; height: 72px; border: 1px solid var(--border-top);">
                    <i class="bi bi-fingerprint fs-3"></i>
                </div>
                <h3 class="h4 fw-bold text-white mb-3">Protezione Identità</h3>
                <p class="text-white-50" style="line-height: 1.7;">
                    Strumenti di moderazione rigorosi e sospensioni delle sessioni attive
                    in tempo reale proteggono gli ambienti degli utenti in modo assoluto.
                </p>
            </div>

        </div>
    </div>
</section>

<!-- Sezione dedicata al carosello degli eventi in arrivo (tramite Javascript)-->
<section class="py-5 border-top border-dark" style="background: var(--bg-2);">
    <div class="container">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold text-white m-0">Eventi in Arrivo</h2>
            <a href="/events"
               class="btn btn-outline-secondary btn-sm rounded-pill px-3 es-btn-animate">
                Vedi Tutti <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div id="eventsCarousel" class="py-3"></div>

    </div>
</section>

<script src="/assets/js/home.js"></script>

<?php
$content = ob_get_clean();
require __DIR__ . '/layouts/base.php';