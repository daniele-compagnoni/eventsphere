<?php
/**
 * File: public/views/static/guidelines.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * guidelines.php — Linee Guida della Community
 * * Pagina statica che definisce le regole di condotta all'interno della piattaforma.
 * Essendo un progetto accademico, le linee guida riflettono sia le norme di 
 * comportamento utente che i limiti etici per il peer-reviewing tecnico.
 */

$pageTitle = 'Linee Guida della Community';
$bodyClass = 'page-static';
ob_start();
?>
<section class="py-5" style="min-height: 80vh;">
    <div class="container py-5" style="max-width: 800px;">
        <div class="d-inline-flex align-items-center justify-content-center bg-dark text-info rounded-circle mb-4 border border-secondary shadow-sm" style="width: 72px; height: 72px;">
            <i class="bi bi-shield-check fs-3"></i>
        </div>
        
        <h1 class="display-4 fw-bold text-white mb-4" style="letter-spacing:-1px;">Linee Guida della Community</h1>
        
        <div class="text-white-50" style="line-height: 1.8; font-size: 1.05rem;">
            <p class="mb-5 border-bottom border-secondary pb-3">Le nostre regole per mantenere un ambiente di testing accademico impeccabile per Sapienza Università di Roma.</p>
            
            <h3 class="h4 text-white mt-5 mb-3">Sii Autentico</h3>
            <p>I profili falsi e i bot automatizzati per l'accaparramento dei biglietti verranno rimossi aggressivamente dalla nostra infrastruttura backend. Assicurati che ogni manipolazione dei dati sia specificamente orientata a testare i limiti della nostra ingegnerizzazione.</p>
            
            <h3 class="h4 text-white mt-5 mb-3">Tolleranza Zero per le Molestie</h3>
            <p>In caso di abuso verso gli organizzatori, spam di recensioni o caricamento di payload multimediali ostili negli artefatti degli eventi, gli Sviluppatori eseguiranno un "hard wipe" permanente del database a livello globale.</p>

            <h3 class="h4 text-white mt-5 mb-3">Trasparenza Accademica</h3>
            <p>Questa griglia valuta i confini di Tecnologie e Sistemi Web. Preghiamo i revisori di non eseguire SQL injection distruttive contro i cicli primari di payload durante la fase di peer review.</p>
            
            <div class="mt-5 p-4 border border-info border-opacity-50 rounded shadow-sm" style="background: rgba(13,202,240,0.05);">
                <p class="mb-0 small text-info"><i class="bi bi-info-circle-fill"></i> Questo progetto è stato meticolosamente progettato e sviluppato da zero da Daniele Compagnoni e Ioan Vladut Leahu.</p>
            </div>
        </div>
    </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/base.php';
?>