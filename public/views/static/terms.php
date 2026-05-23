<?php
/**
 * File: public/views/static/terms.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * terms.php — Termini di Servizio (ToS)
 * * Questo documento definisce l'accordo legale tra l'utente e i gestori della
 * piattaforma EventSphere. Trattandosi di un progetto universitario, i termini
 * pongono l'accento sulla natura sperimentale dell'ambiente e sulla proprietà
 * intellettuale del codice e del design.
 */

$pageTitle = 'Termini di Servizio';
$bodyClass = 'page-static';
ob_start();
?>
<section class="py-5" style="min-height: 80vh;">
    <div class="container py-5" style="max-width: 800px;">
        <h1 class="display-4 fw-bold text-white mb-4" style="letter-spacing:-1px;">Termini di Servizio</h1>
        <div class="text-white-50" style="line-height: 1.8; font-size: 1.05rem;">
            <p class="text-accent fw-bold mb-5 border-bottom border-secondary pb-3">Data di decorrenza: 22 maggio 2026</p>
            
            <h3 class="h4 text-white mt-5 mb-3">1. Utilizzo della Piattaforma</h3>
            <p>Benvenuto su EventSphere. Accedendo alla nostra piattaforma, accetti di rispettare e di essere vincolato dai presenti termini. Questo ambiente funge esclusivamente da progetto universitario sviluppato per il corso di Tecnologie e Sistemi Web presso la Sapienza Università di Roma da Daniele Compagnoni e Ioan Vladut Leahu.</p>
            
            <h3 class="h4 text-white mt-5 mb-3">2. Responsabilità degli Organizzatori</h3>
            <p>Questo è un ambiente di sviluppo accademico che simula interazioni native di alto livello. Pertanto, non esistono entità aziendali reali e tutti i rimborsi finanziari vengono eseguiti in modo sintetico. Preghiamo di rispettare i confini del database di test.</p>
            
            <h3 class="h4 text-white mt-5 mb-3">3. Sospensioni Immediate</h3>
            <p>L'amministrazione accademica detiene l'autorità assoluta di interrompere qualsiasi sessione di Login attiva, sospendere o eliminare completamente i profili utente sorpresi a violare i nostri termini, al fine di garantire l'integrità dell'ambiente di test.</p>
            
            <h3 class="h4 text-white mt-5 mb-3">4. Proprietà Intellettuale</h3>
            <p>Tutti gli asset grafici, i trattamenti tipografici, le strutture CSS e i framework di routing del software appartengono al team di ingegneria della Sapienza (gli autori). Si prega di non replicare l'architettura del layout senza autorizzazione.</p>
            
            <div class="mt-5 p-4 border border-secondary rounded shadow-sm" style="background: rgba(255,255,255,0.02);">
                <p class="mb-0 small">Se necessiti di chiarimenti accademici espliciti riguardo a queste direttive, ti preghiamo di contattare gli autori.</p>
            </div>
        </div>
    </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/base.php';
?>