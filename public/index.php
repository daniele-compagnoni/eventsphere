<?php
declare(strict_types=1);

/**
 * File: public/index.php
 * * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * EventSphere - Front Controller
 * * Delegato centrale delle richieste HTTP. Stabilisce le dipendenze globali,
 * i protocolli di sessione e invoca la matrice di routing principale.
 */

// Configurazione della gestione errori in base all'ambiente
$appEnv = getenv('APP_ENV') ?: 'production';

if ($appEnv === 'development') {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}

// Inclusione dell'autoloader di Composer (se disponibile)
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

// Inclusione manuale dei componenti core (Bootstrap dell'applicazione)
require_once __DIR__ . '/../backend/config/env.php';
require_once __DIR__ . '/../backend/config/Database.php';
require_once __DIR__ . '/../backend/models/BaseModel.php';
require_once __DIR__ . '/../backend/core/SessionManager.php';
require_once __DIR__ . '/../backend/core/Auth.php';
require_once __DIR__ . '/../backend/routers/Router.php';

// Inizializzazione della sessione sicura
SessionManager::start();

// Istanza del Router e caricamento della tabella delle rotte
$router = new Router();
require_once __DIR__ . '/../backend/routers/routes.php';

// Risoluzione della richiesta
$router->dispatch();