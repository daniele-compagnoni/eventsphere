<?php

/**
 * File: backend/core/Auth.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * Auth.php — Guardie di Autenticazione e Accesso Basato sui Ruoli
 *
 * Helper statico che avvolge SessionManager per rispondere alla domanda:
 * "chi ha effettuato l'accesso e cosa può fare?".
 *
 * Utilizzo in qualsiasi punto dell'applicazione:
 * Auth::check()            // bool — qualcuno ha effettuato l'accesso?
 * Auth::user()             // array|null — payload dell'utente corrente
 * Auth::role()             // string|null — 'customer'|'business'|'admin'
 * Auth::requireAuth()      // reindirizza a /login se non autenticato
 * Auth::requireRole('admin') // reindirizza/403 se il ruolo è errato
 */

declare(strict_types = 1)
;

require_once __DIR__ . '/SessionManager.php';

class Auth
{
    // Destinazioni di reindirizzamento per ruolo dopo un accesso riuscito
    private const ROLE_REDIRECTS = [
        'customer' => '/dashboard',
        'business' => '/business',
        'admin' => '/admin',
    ];

    // ─────────────────────────────────────────────────────────────────────────
    //  Helper di interrogazione
    // ─────────────────────────────────────────────────────────────────────────

    /** L'utente è attualmente autenticato? */
    public static function check(): bool
    {
        return SessionManager::getUser() !== null;
    }

    /** Restituisce l'intero payload dell'utente in sessione, oppure null. */
    public static function user(): ?array
    {
        return SessionManager::getUser();
    }

    /** Restituisce la stringa del ruolo dell'utente connesso, oppure null. */
    public static function role(): ?string
    {
        return SessionManager::getUser()['role'] ?? null;
    }

    /** Restituisce l'ID dell'utente connesso, oppure null. */
    public static function id(): ?int
    {
        $user = SessionManager::getUser();
        return $user ? (int)$user['id'] : null;
    }

    /** L'utente corrente è un amministratore? */
    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    /**
     * Dove reindirizzare un utente dopo l'accesso, in base al suo ruolo.
     */
    public static function homeForRole(?string $role = null): string
    {
        $r = $role ?? self::role() ?? 'customer';
        return self::ROLE_REDIRECTS[$r] ?? '/dashboard';
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Guardie — interruzione / reindirizzamento se le condizioni non sono soddisfatte
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Richiede che l'utente sia autenticato.
     * Reindirizza a /login (memorizzando l'URL previsto) in caso contrario.
     */
    public static function requireAuth(): void
    {
        if (!self::check()) {
            // Ricorda dove stavano cercando di andare
            SessionManager::set('intended_url', $_SERVER['REQUEST_URI'] ?? '/');
            self::redirect('/login');
        }

        $sessionUser = self::user();
        if ($sessionUser !== null) {
            require_once __DIR__ . '/../models/UserModel.php';
            $userModel = new UserModel();
            $dbUser = $userModel->findById((int)$sessionUser['id']);
            if (!$dbUser || !(bool)$dbUser['is_active']) {
                SessionManager::destroy();
                SessionManager::flash('error', 'Your account has been suspended by an administrator.');
                self::redirect('/login');
            }
        }
    }

    /**
     * Richiede che l'utente possieda un ruolo specifico (o uno tra diversi).
     * Invia un 403 Forbidden se autenticato ma con ruolo errato.
     * Reindirizza a /login se non autenticato.
     *
     * @param  string|string[]  $roles  Ruolo singolo o array di ruoli consentiti.
     */
    public static function requireRole(string|array $roles): void
    {
        self::requireAuth();

        $roles = (array)$roles;
        $current = self::role();

        if (!in_array($current, $roles, true)) {
            self::forbidden();
        }
    }

    /**
     * Richiede che l'utente sia un ospite (non connesso).
     * Reindirizza gli utenti già connessi alla loro dashboard.
     * Da utilizzare sulle rotte /login e /register.
     */
    public static function requireGuest(): void
    {
        if (self::check()) {
            self::redirect(self::homeForRole());
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Helper HTTP
    // ─────────────────────────────────────────────────────────────────────────

    public static function redirect(string $uri): never
    {
        header('Location: ' . $uri);
        exit;
    }

    public static function forbidden(string $message = 'Forbidden'): never
    {
        http_response_code(403);
        // Semplice pagina di fallback 403
        echo '<!DOCTYPE html><html><head><title>403 Forbidden</title>'
            . '<style>body{background:#0a0a0f;color:#e8e8f0;font-family:system-ui;'
            . 'display:flex;align-items:center;justify-content:center;height:100vh;}'
            . '.box{text-align:center}.code{font-size:5rem;font-weight:700;color:#ef4444;}'
            . '.msg{color:#888899;margin-top:.5rem;}</style></head><body>'
            . '<div class="box"><div class="code">403</div>'
            . '<div class="msg">' . htmlspecialchars($message) . '</div>'
            . '<p style="margin-top:2rem"><a href="/" style="color:#6c63ff">Go Home</a></p>'
            . '</div></body></html>';
        exit;
    }

    public static function notFound(): never
    {
        http_response_code(404);
        echo '<!DOCTYPE html><html><head><title>404 Not Found</title>'
            . '<style>body{background:#0a0a0f;color:#e8e8f0;font-family:system-ui;'
            . 'display:flex;align-items:center;justify-content:center;height:100vh;}'
            . '.box{text-align:center}.code{font-size:5rem;font-weight:700;color:#6c63ff;}'
            . '.msg{color:#888899;margin-top:.5rem;}</style></head><body>'
            . '<div class="box"><div class="code">404</div>'
            . '<div class="msg">Page not found</div>'
            . '<p style="margin-top:2rem"><a href="/" style="color:#6c63ff">Go Home</a></p>'
            . '</div></body></html>';
        exit;
    }
}