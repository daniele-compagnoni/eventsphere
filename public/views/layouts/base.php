<?php
/**
 * File: public/views/layouts/base.php
 * * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * Layout Base dell'Applicazione
 * * Questo file definisce la struttura HTML globale, includendo le dipendenze
 * esterne (Bootstrap, Icons, Google Fonts) e gestendo la logica della barra
 * di navigazione condizionale basata sui ruoli utente.
 */

$pageTitle = $pageTitle ?? 'EventSphere';
$bodyClass = $bodyClass ?? '';
$flashes = $flashes ?? [];
$user = Auth::user(); // Recupera l'utente autenticato dalla sessione
?>
<!DOCTYPE html>
<html lang="it">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EventSphere</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="/assets/img/favicon.png">
    <link rel="stylesheet" href="/assets/css/app.css?v=<?= time() ?>">
</head>

<body class="<?= htmlspecialchars($bodyClass) ?>">
    <!-- Navbar della pagina -->
    <nav class="es-nav navbar navbar-expand-lg" id="mainNav">
        <div class="container d-flex flex-wrap align-items-center justify-content-between">
            <a href="/" class="es-nav__logo">Event<span>Sphere</span></a>

            <!-- Bottone che compare solo quando si scende sotto una certa soglia (il breakpoint lg è 992px) -->
            <button class="navbar-toggler border-0 shadow-none text-white d-lg-none" type="button"
                data-bs-toggle="collapse" data-bs-target="#esNavbar" aria-controls="esNavbar" aria-expanded="false"
                aria-label="Toggle navigation">
                <i class="bi bi-list fs-2"></i>
            </button>

            <div class="collapse navbar-collapse flex-grow-0 mt-3 mt-lg-0" id="esNavbar">
                <div class="es-nav__links flex-column flex-lg-row align-items-start align-items-lg-center container">

                    <!-- Barra di ricerca presente nella navbar -->
                    <form action="/events" method="GET" class="mb-3 mb-lg-0 me-lg-3 w-100" style="max-width: 220px;">
                        <div class="input-wrapper">
                            <i class="bi bi-search input-icon"></i>
                            <input type="text" name="search" class="es-input py-1 rounded-pill m-0"
                                placeholder="Cerca eventi..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                        </div>
                    </form>
                    <!-- Links di navigazione -->
                    <a href="/" class="es-nav__link" title="Home"><i class="bi bi-house fs-5"></i> <span
                            class="d-inline d-lg-none ms-1">Home</span></a>
                    <a href="/events" class="es-nav__link" title="Esplora"><i class="bi bi-compass fs-5"></i> <span
                            class="d-inline d-lg-none ms-1">Esplora</span></a>
                    
                    <!-- links di navigazione diversi a seconda del ruolo dell'utente -->
                    <?php if ($user): ?>
                        <?php if ($user['role'] === 'admin'): ?>
                            <a href="/admin" class="es-nav__link" title="Admin"><i class="bi bi-speedometer2 fs-5"></i> <span
                                    class="d-inline d-lg-none ms-1">Admin</span></a>
                        <?php elseif ($user['role'] === 'business'): ?>
                            <a href="/business" class="es-nav__link" title="Dashboard"><i class="bi bi-bar-chart-line fs-5"></i>
                                <span class="d-inline d-lg-none ms-1">Dashboard</span></a>
                        <?php else: ?>
                            <a href="/dashboard" class="es-nav__link" title="I miei Ticket"><i
                                    class="bi bi-ticket-perforated fs-5"></i> <span
                                    class="d-inline d-lg-none ms-1">Ticket</span></a>
                        <?php endif; ?>

                        <a href="/settings" class="es-nav__link" title="Impostazioni"><i class="bi bi-gear fs-5"></i> <span
                                class="d-inline d-lg-none ms-1">Impostazioni</span></a>

                        <div class="d-flex align-items-center gap-3 ms-lg-auto mt-3 mt-lg-0 w-100 w-lg-auto">
                            <?php
                            $avatarUrl = $user['avatar_url'] ?? '';
                            $fallbackName = urlencode(($user['first_name'] ?? 'User') . ' ' . ($user['last_name'] ?? ''));
                            $avatarSrc = $avatarUrl ?: 'https://ui-avatars.com/api/?name=' . $fallbackName . '&background=0a84ff&color=fff&size=40';
                            $profileLink = (($user['role'] ?? '') === 'business') ? '/organizer/' . (int) $user['id'] : '/settings';
                            ?>
                            <a href="<?= $profileLink ?>" class="text-decoration-none" title="Il mio Profilo">
                                <div class="avatar-container">
                                    <img src="<?= htmlspecialchars($avatarSrc) ?>" alt="Avatar"
                                        class="avatar-img shadow-sm">
                                    <?php if (($user['role'] ?? '') === 'admin'): ?>
                                        <div class="avatar-badge admin">A</div>
                                    <?php elseif (($user['role'] ?? '') === 'business'): ?>
                                        <div class="avatar-badge business">B</div>
                                    <?php endif; ?>
                                </div>
                            </a>
                            <span class="es-nav__greeting d-inline d-lg-none fs-6 mb-0 text-white-50">Ehi, <strong
                                    class="text-white"><?= htmlspecialchars($user['first_name'] ?? 'Utente') ?></strong></span>
                            <a href="/logout" class="es-btn es-btn--ghost es-btn--sm ms-auto ms-lg-0" title="Esci"><i
                                    class="bi bi-box-arrow-right"></i></a>
                        </div>
                    <?php else: ?>
                        <div class="d-flex align-items-center gap-3 ms-lg-auto mt-3 mt-lg-0 w-100 w-lg-auto">
                            <a href="/login" class="es-nav__link text-white-50">Accedi</a>
                            <a href="/register" class="es-btn es-btn--primary es-btn--sm rounded-pill px-3">Inizia Ora</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Messaggi flash (avvisi, successi, errori) -->
    <?php if ($flashes && $bodyClass !== 'page-auth'): ?>
        <div class="es-flashes container mt-3" aria-live="polite">
            <?php foreach ($flashes as $type => $messages): ?>
                <?php foreach ($messages as $msg): ?>
                    <div class="es-flash es-flash--<?= htmlspecialchars($type) ?>" role="alert">
                        <i class="bi <?= $type === 'success' ? 'bi-check-circle' : 'bi-exclamation-circle' ?>"></i>
                        <?= htmlspecialchars($msg) ?>
                        <button class="es-flash__close" onclick="this.parentElement.remove()" aria-label="Chiudi" title="Chiudi"><i
                                class="bi bi-x-lg"></i></button>
                    </div>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>


    <main class="es-main"><?= $content ?></main>

    
    <footer class="es-footer glass-panel mt-auto">
        <div class="container pt-4 pb-1">
            <div class="row g-4 mb-5">
                
                <div class="col-12 col-lg-4 mb-4 mb-lg-0 text-center text-lg-start">
                    <a href="/" class="es-nav__logo fs-4 mb-3 d-inline-block">Event<span
                            class="text-white">Sphere</span></a>
                    <p class="text-white-50 pe-md-5 small mx-auto mx-lg-0" style="line-height: 1.8; max-width: 400px;">
                        EventSphere è un progetto accademico per il corso di Tecnologie e Sistemi Web presso la
                        Sapienza, volto a dimostrare un'architettura full-stack moderna e design interattivi.
                    </p>
                </div>
                
                <div class="col-12 col-lg-7 offset-lg-1">
                    <div class="d-flex flex-column flex-md-row justify-content-between h-100 gap-4 gap-md-0">
        
                        <div class="text-center text-md-start">
                            <h5 class="text-white fw-bold mb-3 small text-uppercase" style="letter-spacing: 1px;">Piattaforma</h5>
                            <ul class="list-unstyled d-flex flex-column gap-3 mb-0 small">
                                <li><a href="/events"
                                        class="text-white-50 text-decoration-none hover-text-white transition-all">Esplora
                                        Eventi</a></li>
                                <li><a href="/login"
                                        class="text-white-50 text-decoration-none hover-text-white transition-all">Accedi alla
                                        Dashboard</a></li>
                                <li><a href="/register?role=business"
                                        class="text-white-50 text-decoration-none hover-text-white transition-all">Per gli
                                        Organizzatori</a></li>
                            </ul>
                        </div>

                        <div class="text-center text-md-start">
                            <h5 class="text-white fw-bold mb-3 small text-uppercase" style="letter-spacing: 1px;">Legale</h5>
                            <ul class="list-unstyled d-flex flex-column gap-3 mb-0 small">
                                <li><a href="/terms"
                                        class="text-white-50 text-decoration-none hover-text-white transition-all">Termini di
                                        Servizio</a></li>
                                <li><a href="/privacy"
                                        class="text-white-50 text-decoration-none hover-text-white transition-all">Privacy
                                        Policy</a></li>
                                <li><a href="/guidelines"
                                        class="text-white-50 text-decoration-none hover-text-white transition-all">Linee
                                        Guida</a></li>
                            </ul>
                        </div>

                        <div class="text-center text-md-start">
                            <h5 class="text-white fw-bold mb-3 small text-uppercase" style="letter-spacing: 1px;">Sviluppatori</h5>
                            <ul class="list-unstyled d-flex flex-column gap-3 mb-0 small">
                                <li>
                                    <a href="https://www.linkedin.com/in/daniele-compagnoni-5b3a502a6/" target="_blank"
                                        class="text-white-50 text-decoration-none hover-text-white transition-all d-flex align-items-center justify-content-center justify-content-md-start">
                                        <i class="bi bi-linkedin text-accent me-2"></i> Daniele Compagnoni
                                    </a>
                                </li>
                                <li>
                                    <a href="https://www.linkedin.com/in/ioan-vladut-leahu-24016b251/" target="_blank"
                                        class="text-white-50 text-decoration-none hover-text-white transition-all d-flex align-items-center justify-content-center justify-content-md-start">
                                        <i class="bi bi-linkedin text-accent me-2"></i> Ioan Vladut Leahu
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div> 
            </div>
            
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center pt-4 border-top border-secondary border-opacity-25 text-white-50 small">
                <p class="mb-2 mb-md-0">&copy; <?= date('Y') ?> EventSphere. Progetto Sapienza Università di Roma.</p>
                <p class="mb-0 text-md-end" style="max-width: 400px;">Progettato per il corso di Tecnologie e Sistemi
                    Web, Ingegneria Informatica e Automatica.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/assets/js/app.js"></script>
</body>

</html>