<?php

/**
 * File: backend/routers/routes.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * routes.php — Definizioni Centralizzate delle Rotte
 *
 * In questo file vengono registrate tutte le rotte dell'applicazione.
 * L'oggetto $router viene iniettato dal file public/index.php.
 *
 * Formato:
 * $router->METODO('/percorso', [ClasseController::class, 'azione'], ['ClasseMiddleware::metodo']);
 */

declare(strict_types = 1)
;

// ── Caricamento automatico dei controller ────────────────────────────────────
require_once __DIR__ . '/../controllers/AuthController.php';

// ─────────────────────────────────────────────────────────────────────────────
//  ROTTE PUBBLICHE (nessuna autenticazione richiesta)
// ─────────────────────────────────────────────────────────────────────────────

// Pagina principale
$router->get('/', [AuthController::class, 'index']);

// Autenticazione
$router->get ('/login',    [AuthController::class, 'showLogin']);
$router->post('/login',    [AuthController::class, 'handleLogin']);
$router->get ('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'handleRegister']);
$router->get ('/logout',   [AuthController::class, 'logout']);

// Catalogo Pubblico degli Eventi
require_once __DIR__ . '/../controllers/EventController.php';
$router->get ('/events',      [EventController::class, 'index']);
$router->get ('/events/{id}', [EventController::class, 'show']);
$router->get ('/organizer/{id}', [EventController::class, 'organizerProfile']);

// API JSON
require_once __DIR__ . '/../controllers/ApiController.php';
$router->get ('/api/events/upcoming', [ApiController::class, 'upcomingEvents']);
$router->get ('/api/business/stats',  [ApiController::class, 'businessStats']);
$router->get ('/api/customer/tickets', [ApiController::class, 'customerTickets']);

// ─────────────────────────────────────────────────────────────────────────────
//  ROTTE PROTETTE — Cliente (Customer)
// ─────────────────────────────────────────────────────────────────────────────

require_once __DIR__ . '/../controllers/DashboardController.php';
$router->get('/dashboard', [DashboardController::class , 'customerDashboard'], ['Auth::requireAuth']);

require_once __DIR__ . '/../controllers/UserController.php';
$router->get ('/settings', [UserController::class, 'edit'],   ['Auth::requireAuth']);
$router->post('/settings', [UserController::class, 'update'], ['Auth::requireAuth']);

require_once __DIR__ . '/../controllers/BookingController.php';
require_once __DIR__ . '/../controllers/TicketController.php';
$router->post('/bookings',         [BookingController::class, 'store'],     ['Auth::requireAuth']);
$router->post('/bookings/remove',  [BookingController::class, 'remove'],    ['Auth::requireAuth']);
$router->get ('/dashboard/tickets',[BookingController::class, 'myTickets'], ['Auth::requireAuth']);
$router->get ('/tickets/{id}/download', [TicketController::class, 'download'], ['Auth::requireAuth']);

// ─────────────────────────────────────────────────────────────────────────────
//  ROTTE API PROTETTE — Azienda (Business)
// ─────────────────────────────────────────────────────────────────────────────

$router->get('/business', [DashboardController::class, 'businessDashboard'], ['Auth::requireAuth']);
$router->get('/business/events/{id}/participants/pdf', [EventController::class, 'participantsPdf'], ['Auth::requireRole:business']);
$router->post('/business/events/{id}/delete', [EventController::class, 'destroy'], ['Auth::requireAuth']);

// Operazioni CRUD per Eventi Aziendali
$router->get ('/business/events/create',   [EventController::class, 'create'], ['Auth::requireAuth']);
$router->post('/business/events',          [EventController::class, 'store'],  ['Auth::requireAuth']);
$router->get ('/business/events/{id}/edit',[EventController::class, 'edit'],   ['Auth::requireAuth']);
$router->post('/business/events/{id}',     [EventController::class, 'update'], ['Auth::requireAuth']);

// ─────────────────────────────────────────────────────────────────────────────
//  ROTTE PROTETTE — Amministratore (Admin)
// ─────────────────────────────────────────────────────────────────────────────

require_once __DIR__ . '/../controllers/AdminController.php';

$router->get('/admin',        [AdminController::class, 'dashboard'], ['Auth::requireAuth']);
$router->get('/admin/users',  [AdminController::class, 'users'],     ['Auth::requireAuth']);
$router->get('/admin/events', [AdminController::class, 'events'],    ['Auth::requireAuth']);
$router->get('/admin/export', [AdminController::class, 'export'],    ['Auth::requireAuth']);

$router->post('/admin/users/{id}/toggle-status', [AdminController::class, 'toggleUserStatus'], ['Auth::requireAuth']);
$router->post('/admin/users/{id}/delete',        [AdminController::class, 'deleteUser'],       ['Auth::requireAuth']);
$router->post('/admin/events/{id}/delete',       [AdminController::class, 'deleteEvent'],      ['Auth::requireAuth']);

// Segnalazioni (Reports)
require_once __DIR__ . '/../controllers/ReportController.php';
$router->post('/reports',                        [ReportController::class, 'store'],           ['Auth::requireAuth']);
$router->get ('/admin/reports',                  [ReportController::class, 'manage'],          ['Auth::requireAuth']);
$router->post('/admin/reports/{id}/status',      [ReportController::class, 'updateStatus'],    ['Auth::requireAuth']);
$router->post('/admin/reports/{id}/delete',      [ReportController::class, 'destroy'],         ['Auth::requireAuth']);

// ─────────────────────────────────────────────────────────────────────────────
//  Pagine Statiche
// ─────────────────────────────────────────────────────────────────────────────
require_once __DIR__ . '/../controllers/StaticController.php';
$router->get('/terms',                           [StaticController::class, 'terms']);
$router->get('/privacy',                         [StaticController::class, 'privacy']);
$router->get('/guidelines',                      [StaticController::class, 'guidelines']);