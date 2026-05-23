<?php
/**
 * File: public/views/static/privacy.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * privacy.php — Informativa sulla Privacy (Architettura della Privacy)
 * * Documento statico che descrive la gestione dei dati personali all'interno
 * della piattaforma. Essendo un progetto accademico, l'informativa si focalizza
 * sulla trasparenza dei flussi di dati e sulle tecnologie di protezione adottate.
 */

$pageTitle = 'Informativa sulla Privacy';
$bodyClass = 'page-static';
ob_start();
?>
<section class="py-5" style="min-height: 80vh;">
    <div class="container py-5" style="max-width: 800px;">
        <h1 class="display-4 fw-bold text-white mb-4" style="letter-spacing:-1px;">Architettura della Privacy</h1>
        <div class="text-white-50" style="line-height: 1.8; font-size: 1.05rem;">
            <p class="text-accent fw-bold mb-5 border-bottom border-secondary pb-3">Ultimo aggiornamento: 22 maggio 2026</p>
            
            <h3 class="h4 text-white mt-5 mb-3">1. Telemetria dei Dati</h3>
            <p>EventSphere raccoglie dati di profilo espliciti (Nomi, Email e hash delle password cifrati in modo sicuro tramite BCRYPT) durante il processo di registrazione. Questi dati sono memorizzati rigorosamente per i meccanismi di valutazione accademica che definiscono l'ambito del progetto per il corso di Tecnologie Web della Sapienza.</p>
            
            <h3 class="h4 text-white mt-5 mb-3">2. Trasferimento Dati agli Organizzatori</h3>
            <p>Quando prenoti un biglietto, le tue informazioni di contatto strettamente necessarie vengono trasmesse dinamicamente al manifesto `participants.pdf` attivo dell'Organizzatore dell'evento. Questo processo serve a verificare gli algoritmi di routing accademico che simulano il perimetro di sicurezza della location.</p>
            
            <h3 class="h4 text-white mt-5 mb-3">3. Cookie di Sessione</h3>
            <p>Utilizziamo token di tracciamento HTTP-only altamente sicuri per stabilire gli stati di login attivi. Il nostro middleware `is_active` impedisce alle identità sospese di mantenere cookie locali o di tentare polling non autorizzati contro i nostri nodi REST JSON, costruiti nativamente per questo corso.</p>
            
            <div class="mt-5 p-4 border border-secondary rounded shadow-sm" style="background: rgba(255,255,255,0.02);">
                <p class="mb-0 small"><i class="bi bi-exclamation-triangle me-2"></i>Tutta la telemetria viene eliminata periodicamente al termine della sessione di valutazione accademica.</p>
            </div>
        </div>
    </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/base.php';
?>