<?php

/**
 * File: backend/routers/Router.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * Router.php — Front Router HTTP Personalizzato
 *
 * Registra le rotte nominate e smista la richiesta corrente al corretto metodo
 * del controller, con supporto per:
 * - Metodi GET / POST / PUT / DELETE / PATCH
 * - Parametri di rotta nominati: /events/{id} /user/{uuid}/edit
 * - Callback middleware (eseguiti prima dell'azione del controller)
 * - Gestore di fallback per errore 404
 *
 * Utilizzo (in routes.php):
 * $router = new Router();
 * $router->get('/', [HomeController::class, 'index']);
 * $router->post('/login', [AuthController::class, 'handleLogin'], ['Auth::requireGuest']);
 * $router->get('/events/{id}', [EventController::class, 'show']);
 * $router->dispatch();
 */

declare(strict_types = 1)
;

class Router
{
    /** @var array<string, array<string, array>> Rotte registrate indicizzate per METODO → pattern → configurazione */
    private array $routes = [];

    /** @var callable|null */
    private $notFoundHandler = null;

    // ─────────────────────────────────────────────────────────────────────────
    //  Registrazione delle Rotte
    // ─────────────────────────────────────────────────────────────────────────

    public function get(string $path, array $handler, array $middleware = []): self
    {
        return $this->addRoute('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array $handler, array $middleware = []): self
    {
        return $this->addRoute('POST', $path, $handler, $middleware);
    }

    public function put(string $path, array $handler, array $middleware = []): self
    {
        return $this->addRoute('PUT', $path, $handler, $middleware);
    }

    public function delete(string $path, array $handler, array $middleware = []): self
    {
        return $this->addRoute('DELETE', $path, $handler, $middleware);
    }

    public function patch(string $path, array $handler, array $middleware = []): self
    {
        return $this->addRoute('PATCH', $path, $handler, $middleware);
    }

    /**
     * Registra sia GET che POST per un percorso (comodo per le pagine con moduli/form).
     */
    public function form(string $path, array $handler, array $middleware = []): self
    {
        $this->addRoute('GET', $path, $handler, $middleware);
        $this->addRoute('POST', $path, $handler, $middleware);
        return $this;
    }

    /**
     * Imposta un gestore personalizzato per l'errore 404 (opzionale).
     * @param callable $handler  fn(): void
     */
    public function setNotFound(callable $handler): self
    {
        $this->notFoundHandler = $handler;
        return $this;
    }

    private function addRoute(string $method, string $path, array $handler, array $middleware): self
    {
        $this->routes[$method][$path] = [
            'handler' => $handler, // [NomeClasse::class, 'nomeMetodo']
            'middleware' => $middleware, // ['Auth::requireAuth', ...]
        ];
        return $this;
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Dispatch (Smistamento)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Confronta la richiesta corrente con una rotta registrata e invoca il gestore.
     * Da chiamare una volta in fondo al file index.php.
     */
    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = $this->parseUri();

        // Supporto per l'override del metodo (PUT/PATCH/DELETE) tramite moduli POST
        if ($method === 'POST' && isset($_POST['_method'])) {
            $override = strtoupper($_POST['_method']);
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                $method = $override;
            }
        }

        [$route, $params] = $this->match($method, $uri);

        if ($route === null) {
            $this->handleNotFound();
            return;
        }

        // Esecuzione dei middleware
        foreach ($route['middleware'] as $mw) {
            $this->callMiddleware($mw);
        }

        // Invocazione dell'azione del controller
        $this->callHandler($route['handler'], $params);
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Matching (Corrispondenza)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Tenta di far corrispondere l'URI della richiesta con i pattern registrati.
     *
     * @return array  [configurazione rotta|null, array dei parametri]
     */
    private function match (string $method, string $uri): array
    {
        $routesForMethod = $this->routes[$method] ?? [];

        foreach ($routesForMethod as $pattern => $route) {
            $params = [];

            // Converte i segnaposto {param} in gruppi di cattura regex nominati
            $regex = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $pattern);
            $regex = '#^' . $regex . '$#';

            if (preg_match($regex, $uri, $matches)) {
                // Estrae solo le catture nominate (rimuovendo le chiavi numeriche)
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[$key] = $value;
                    }
                }
                return [$route, $params];
            }
        }

        return [null, []];
    }

    /**
     * Rimuove la query string e normalizza l'URI.
     */
    private function parseUri(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        // Rimuove la query string
        if (($pos = strpos($uri, '?')) !== false) {
            $uri = substr($uri, 0, $pos);
        }
        // Normalizza lo slash finale (eccetto per la root)
        $uri = $uri !== '/' ? rtrim($uri, '/') : $uri;
        return $uri;
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Helper per l'Invocazione
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Istanzia il controller e chiama il metodo dell'azione.
     *
     * @param  array  $handler  [NomeClasse::class, 'nomeMetodo']
     * @param  array  $params   Parametri URL estratti dal pattern
     */
    private function callHandler(array $handler, array $params): void
    {
        [$class, $method] = $handler;

        if (!class_exists($class)) {
            throw new RuntimeException("Router: classe controller '{$class}' non trovata.");
        }

        $controller = new $class();

        if (!method_exists($controller, $method)) {
            throw new RuntimeException("Router: metodo '{$method}' non trovato nella classe '{$class}'.");
        }

        $controller->$method($params);
    }

    /**
     * Chiama una stringa middleware come 'Auth::requireAuth' o 'Auth::requireRole:admin'.
     */
    private function callMiddleware(string $middleware): void
    {
        // Supporta la sintassi 'Classe::metodo' o 'Classe::metodo:argomento'
        $classMethodParts = explode('::', $middleware, 2);
        if (count($classMethodParts) !== 2) {
            throw new RuntimeException("Router: formato middleware non valido '{$middleware}'. Atteso Classe::metodo.");
        }
        
        $class = $classMethodParts[0];
        $methodAndArg = $classMethodParts[1];
        
        $methodParts = explode(':', $methodAndArg, 2);
        $method = $methodParts[0];
        $arg = $methodParts[1] ?? null;

        if (!$class || !$method) {
            throw new RuntimeException("Router: middleware non valido '{$middleware}'.");
        }

        if (!class_exists($class) || !method_exists($class, $method)) {
            throw new RuntimeException("Router: middleware '{$middleware}' non trovato.");
        }

        if ($arg !== null) {
            $class::$method($arg);
        }
        else {
            $class::$method();
        }
    }

    private function handleNotFound(): void
    {
        if ($this->notFoundHandler !== null) {
            ($this->notFoundHandler)();
        }
        else {
            // Utilizza la pagina 404 integrata in Auth
            require_once __DIR__ . '/../core/Auth.php';
            Auth::notFound();
        }
    }
}