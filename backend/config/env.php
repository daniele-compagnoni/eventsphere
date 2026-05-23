<?php

/**
 * File: backend/config/env.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * env.php — Caricatore leggero di file .env
 *
 * Legge il file .env nella root e popola $_ENV e putenv() in modo
 * che getenv('KEY') funzioni in qualsiasi punto dell'applicazione.
 *
 * Utilizzo (da chiamare una volta sola, all'inizio — in cima a public/index.php):
 * require_once __DIR__ . '/../config/env.php';
 */

declare(strict_types=1);

/**
 * Carica un file .env dal percorso specificato nell'ambiente PHP.
 *
 * Regole:
 * - Le righe che iniziano con # sono commenti e vengono ignorate.
 * - Le righe vuote vengono ignorate.
 * - Formato atteso: CHIAVE=VALORE (eventuali virgolette circostanti rimosse)
 * - I valori già impostati nell'ambiente reale hanno la precedenza
 *
 * @param  string $envFilePath  Percorso assoluto al file .env.
 * @throws RuntimeException     Se il file non può essere trovato o letto.
 */
function loadEnv(string $envFilePath): void
{
    if (!is_file($envFilePath)) {
        throw new RuntimeException(
            sprintf(
                '[EventSphere] File .env non trovato in: %s — '
                . 'Copia .env.example in .env e compila con le tue credenziali.',
                $envFilePath
            )
        );
    }

    if (!is_readable($envFilePath)) {
        throw new RuntimeException(
            sprintf('[EventSphere] Il file .env non è leggibile: %s', $envFilePath)
        );
    }

    $lines = file($envFilePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        $line = trim($line);

        // Salta i commenti
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        // Deve contenere un segno =
        if (!str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);

        $key   = trim($key);
        $value = trim($value);

        // Rimuove le virgolette circostanti (" o ') dal valore
        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }

        // NON sovrascrive le variabili già presenti nell'ambiente reale
        // (es. impostate da Apache, Nginx o da un container Docker).
        if (getenv($key) === false) {
            putenv("$key=$value");
            $_ENV[$key]    = $value;
            $_SERVER[$key] = $value;
        }
    }
}

// ── Auto-caricamento al require ───────────────────────────────────────────────
// Il file .env si trova nella root del progetto, due livelli sopra questo file:
//   backend/config/env.php  →  ../../.env
$envFile = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';

loadEnv($envFile);

// ── Polyfill TCPDF per cURL mancante ─────────────────────────────────────────
if (!extension_loaded('curl')) {
    if (!defined('CURLOPT_CONNECTTIMEOUT')) define('CURLOPT_CONNECTTIMEOUT', 78);
    if (!defined('CURLOPT_MAXREDIRS')) define('CURLOPT_MAXREDIRS', 68);
    if (!defined('CURLPROTO_HTTPS')) define('CURLPROTO_HTTPS', 2);
    if (!defined('CURLPROTO_HTTP')) define('CURLPROTO_HTTP', 1);
    if (!defined('CURLPROTO_FTP')) define('CURLPROTO_FTP', 4);
    if (!defined('CURLPROTO_FTPS')) define('CURLPROTO_FTPS', 8);
    if (!defined('CURLOPT_PROTOCOLS')) define('CURLOPT_PROTOCOLS', 181);
    if (!defined('CURLOPT_SSL_VERIFYHOST')) define('CURLOPT_SSL_VERIFYHOST', 81);
    if (!defined('CURLOPT_SSL_VERIFYPEER')) define('CURLOPT_SSL_VERIFYPEER', 64);
    if (!defined('CURLOPT_TIMEOUT')) define('CURLOPT_TIMEOUT', 13);
    if (!defined('CURLOPT_USERAGENT')) define('CURLOPT_USERAGENT', 10018);
    if (!defined('CURLOPT_FAILONERROR')) define('CURLOPT_FAILONERROR', 45);
    if (!defined('CURLOPT_RETURNTRANSFER')) define('CURLOPT_RETURNTRANSFER', 19913);
}