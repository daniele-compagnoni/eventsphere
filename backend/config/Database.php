<?php

/**
 * File: backend/config/Database.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * Database.php — Singleton PDO per PostgreSQL
 *
 * Fornisce una singola connessione PDO condivisa per l'intera applicazione.
 * Chiamare Database::getInstance() in qualsiasi punto dopo il caricamento di env.php.
 *
 * Design Pattern: Singleton (una sola connessione attiva per ciclo di vita della richiesta).
 */

declare(strict_types = 1)
;

class Database
{
    // ── Istanza Singleton ─────────────────────────────────────────────────────
    private static ?PDO $instance = null;

    // ── Previene l'istanziazione diretta / la clonazione / la deserializzazione ─
    private function __construct()
    {
    }
    private function __clone()
    {
    }
    public function __wakeup(): void
    {
        throw new RuntimeException('Impossibile deserializzare un singleton Database.');
    }

    /**
     * Restituisce la connessione PDO condivisa, creandola alla prima chiamata.
     *
     * @throws PDOException     Se la connessione non può essere stabilita.
     * @throws RuntimeException Se manca una variabile d'ambiente richiesta.
     */
    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            self::$instance = self::createConnection();
        }

        return self::$instance;
    }

    /**
     * Costruisce la connessione PDO utilizzando i valori dell'ambiente.
     */
    private static function createConnection(): PDO
    {
        $host = self::requireEnv('DB_HOST');
        $port = self::requireEnv('DB_PORT');
        $dbName = self::requireEnv('DB_NAME');
        $user = self::requireEnv('DB_USER');
        $pass = self::requireEnv('DB_PASS');

        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            $host,
            $port,
            $dbName
        );

        $options = [
            // Lancia eccezioni per qualsiasi errore del database
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

            // Restituisce array associativi per impostazione predefinita
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

            // Utilizza i prepared statements nativi su PostgreSQL
            PDO::ATTR_EMULATE_PREPARES => false,

            // Conversione in stringa dei valori numerici recuperati
            PDO::ATTR_STRINGIFY_FETCHES => false,

            // Timeout della connessione (in secondi)
            PDO::ATTR_TIMEOUT => 5,
        ];

        $maxAttempts = 5;
        $attempt = 0;
        $lastException = null;

        while ($attempt < $maxAttempts) {
            $attempt++;
            try {
                $pdo = new PDO($dsn, $user, $pass, $options);

                // Imposta esplicitamente la codifica del client su UTF-8
                $pdo->exec("SET NAMES 'UTF8'");
                $pdo->exec("SET TIME ZONE 'UTC'");

                return $pdo;

            }
            catch (PDOException $e) {
                $lastException = $e;

                // Se la connessione fallisce temporaneamente, attendiamo prima di riprovare
                if ($attempt < $maxAttempts) {
                    usleep(2000000); // Aspetta 2 secondi (2 milioni di microsecondi)
                }
            }
        }

        // Sanitizza il messaggio d'eccezione per evitare la fuga di credenziali
        throw new PDOException(
            sprintf(
                '[EventSphere] Connessione al database fallita dopo %d tentativi: %s',
                $maxAttempts,
                $lastException ? $lastException->getMessage() : 'Errore sconosciuto'
            ),
            $lastException ? (int)$lastException->getCode() : 0
        );
    }

    /**
     * Legge una variabile d'ambiente richiesta; lancia un'eccezione se è mancante o vuota.
     *
     * @throws RuntimeException
     */
    private static function requireEnv(string $key): string
    {
        $value = getenv($key);

        if ($value === false || $value === '') {
            throw new RuntimeException(
                sprintf(
                '[EventSphere] Variabile d\'ambiente richiesta mancante: %s — '
                . 'Controlla il tuo file .env.',
                $key
            )
                );
        }

        return $value;
    }

    /**
     * Chiude esplicitamente la connessione
     */
    public static function disconnect(): void
    {
        self::$instance = null;
    }
}