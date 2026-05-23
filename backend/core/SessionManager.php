<?php

/**
 * File: backend/core/SessionManager.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * SessionManager.php — Gestore Centralizzato delle Sessioni PHP
 *
 * Incapsula l'accesso diretto all'array $_SESSION fornendo helper tipizzati.
 * Tutte le interazioni con la sessione all'interno dell'applicazione avvengono tramite questa classe.
 *
 * Utilizzo:
 * SessionManager::start();
 * SessionManager::set('user_id', 42);
 * $id = SessionManager::get('user_id');
 */

declare(strict_types = 1)
;

class SessionManager
{
    /** Chiave di sessione che contiene il payload dell'utente autenticato */
    private const USER_KEY = 'auth_user';

    /** Chiave del token CSRF */
    private const CSRF_KEY = 'csrf_token';

    // ─────────────────────────────────────────────────────────────────────────
    //  Ciclo di Vita
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Avvia la sessione se non è già attiva.
     * Da chiamare una sola volta all'inizio di ogni richiesta (in index.php).
     */
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            // Rafforzamento della sicurezza del cookie di sessione
            session_set_cookie_params([
                'lifetime' => (int)(getenv('SESSION_LIFETIME') ?: 7200),
                'path' => '/',
                'domain' => '',
                'secure' => filter_var(getenv('SESSION_SECURE') ?: false, FILTER_VALIDATE_BOOLEAN),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    /**
     * Rigenera l'ID di sessione — da chiamare dopo l'accesso per prevenire attacchi di fixation.
     */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    /**
     * Distrugge completamente la sessione (disconnessione).
     */
    public static function destroy(): void
    {
        session_unset();
        session_destroy();

        // Fa scadere il cookie nel browser
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Metodi generici get / set / delete
    // ─────────────────────────────────────────────────────────────────────────

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function delete(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Messaggi Flash (sopravvivono esattamente a un reindirizzamento)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Imposta un messaggio flash (tipo: success | error | warning | info).
     */
    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][$type][] = $message;
    }

    /**
     * Recupera e cancella tutti i messaggi flash.
     *
     * @return array<string, string[]>  es. ['error' => ['Password non valida']]
     */
    public static function getFlashes(): array
    {
        $flashes = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $flashes;
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Payload dell'utente autenticato
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Memorizza i dati dell'utente nella sessione dopo un accesso completato con successo.
     *
     * @param  array  $user  Riga associativa proveniente dalla tabella degli utenti.
     */
    public static function setUser(array $user): void
    {
        // Memorizza solo ciò che è strettamente necessario — non mantenere mai l'hash della password nella sessione
        $_SESSION[self::USER_KEY] = [
            'id' => $user['id'],
            'uuid' => $user['uuid'],
            'email' => $user['email'],
            'role' => $user['role'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'company_name' => $user['company_name'] ?? null,
            'preferences' => $user['preferences'] ?? '{}',
            'avatar_url' => $user['avatar_url'] ?? null,
        ];
    }

    /** @return array|null  Il payload dell'utente connesso, oppure null se non autenticato. */
    public static function getUser(): ?array
    {
        return $_SESSION[self::USER_KEY] ?? null;
    }

    public static function clearUser(): void
    {
        unset($_SESSION[self::USER_KEY]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Protezione CSRF
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Genera (o restituisce se già esistente) il token CSRF per la sessione corrente.
     */
    public static function csrfToken(): string
    {
        if (!isset($_SESSION[self::CSRF_KEY])) {
            $_SESSION[self::CSRF_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::CSRF_KEY];
    }

    /**
     * Valida un token CSRF inviato confrontandolo con il token in sessione.
     */
    public static function validateCsrf(string $submittedToken): bool
    {
        $stored = $_SESSION[self::CSRF_KEY] ?? '';
        return hash_equals($stored, $submittedToken);
    }
}