<?php

/**
 * File: backend/controllers/ApiController.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * ApiController.php - endpoint per payload JSON
 * Controllore atto alla restituzione di payload JSON formattati per il carosello
 * eventi di frontend
 */

declare(strict_types=1);

require_once __DIR__ . '/../models/EventModel.php';
require_once __DIR__ . '/../core/DateFormatter.php';
require_once __DIR__ . '/../core/CurrencyFormatter.php';

class ApiController
{
    private EventModel $events;

    public function __construct()
    {
        $this->events = new EventModel();
    }

    /** GET /api/events/upcoming */
    public function upcomingEvents(array $params = []): void
    {
        // Imposta l'intestazione su JSON
        header('Content-Type: application/json');
        
        try {
            // Recupera i primi 6 eventi imminenti
            $eventList = $this->events->findAllActive(null, null, 6);
            
            // Formatta date e prezzi per facilitarne l'utilizzo nel frontend
            $formatted = array_map(function($e) {
                $meta = json_decode($e['metadata'] ?? '{}', true) ?: [];
                return [
                    'id'            => $e['id'],
                    'title'         => $e['title'],
                    'category_name' => $e['category_name'],
                    'location'      => $e['location'],
                    'price'         => CurrencyFormatter::formatOriginal((float)$e['price'], $e['currency'] ?? 'EUR'),
                    'start_at'      => DateFormatter::format($e['start_at'] ?? ''),
                    'url'           => '/events/' . $e['id'],
                    'cover_url'     => $meta['cover_url'] ?? null,
                    'organizer_id'  => $e['organizer_id'],
                    'organizer_name'=> $e['organizer_company'] ?: ($e['first_name'] ?? 'Organizer'),
                    'organizer_avatar' => $e['organizer_avatar'] ?? null
                ];
            }, $eventList);
            
            echo json_encode(['success' => true, 'data' => $formatted]);
            
        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to load events.']);
        }
    }

    /** GET /api/business/stats */
    public function businessStats(array $params = []): void
    {
        require_once __DIR__ . '/../core/Auth.php';
        header('Content-Type: application/json');
        
        if (!Auth::check() || Auth::user()['role'] !== 'business') {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            return;
        }

        try {
            $user = Auth::user();
            $db = Database::getInstance();

            // Pulizia automatica: Rimuove gli eventi terminati da più di 30 giorni
            try {
                $db->exec("DELETE FROM events WHERE end_at < NOW() - INTERVAL '30 days'");
            } catch (\Exception $e) {
                // Ignora silenziosamente le violazioni di vincolo nel caso si verifichino
            }

            $userId = $user['id'];

            // Aggregazione scalare rapida delle vendite/ricavi totali
            $stmt = $db->prepare('
                SELECT COALESCE(SUM(b.total_price), 0) as revenue, COALESCE(SUM(b.quantity), 0) as tickets_sold
                FROM bookings b
                JOIN events e ON b.event_id = e.id
                WHERE e.organizer_id = :org AND b.booking_status = \'confirmed\'
            ');
            $stmt->execute([':org' => $userId]);
            $totals = $stmt->fetch();

            $totalRevenue = CurrencyFormatter::convert((float)$totals['revenue']);
            $ticketsSold  = (int)$totals['tickets_sold'];

            // Recupera esplicitamente ogni evento con un flag di scadenza
            $evStmt = $db->prepare('
                SELECT id, title, capacity, end_at, metadata,
                       (end_at < NOW()) as is_past,
                       COALESCE((SELECT SUM(quantity) FROM bookings b WHERE b.event_id = e.id AND b.booking_status = \'confirmed\'), 0) as sold,
                       COALESCE((SELECT SUM(total_price) FROM bookings b WHERE b.event_id = e.id AND b.booking_status = \'confirmed\'), 0) as revenue
                FROM events e
                WHERE organizer_id = :org
                ORDER BY created_at DESC
            ');
            $evStmt->execute([':org' => $userId]);
            $events = $evStmt->fetchAll();

            $eventStats = array_map(function($e) {
                $meta = json_decode($e['metadata'] ?? '{}', true) ?: [];
                return [
                    'id'       => $e['id'],
                    'title'    => $e['title'],
                    'capacity' => $e['capacity'],
                    'sold'     => (int)$e['sold'],
                    'revenue'  => CurrencyFormatter::convert((float)$e['revenue']),
                    'is_past'  => (bool)$e['is_past'],
                    'cover_url'=> $meta['cover_url'] ?? null
                ];
            }, $events);

            $payload = [
                'summary' => [
                    'events_count' => count($eventStats),
                    'tickets_sold' => $ticketsSold,
                    'revenue'      => $totalRevenue,
                    'attendees'    => $ticketsSold
                ],
                // Restituisce un array per il parsing del grafico Vue
                'events' => $eventStats
            ];
            
            echo json_encode(['success' => true, 'data' => $payload]);
            
        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Internal Server Error']);
        }
    }

    /** GET /api/customer/tickets */
    public function customerTickets(array $params = []): void
    {
        require_once __DIR__ . '/../core/Auth.php';
        header('Content-Type: application/json');
        
        if (!Auth::check() || Auth::user()['role'] !== 'customer') {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            return;
        }

        try {
            $user = Auth::user();
            $db = Database::getInstance();

            // Pulizia automatica: Rimuove gli eventi terminati da più di 30 giorni 
            try {
                $db->exec("DELETE FROM events WHERE end_at < NOW() - INTERVAL '30 days'");
            } catch (\Exception $e) { 
                // Ignora silenziosamente le violazioni di vincolo nel caso si verifichino
            }

            $stmt = $db->prepare('
                SELECT t.id as ticket_id, t.qr_code, t.ticket_status, 
                       b.id as booking_id, b.total_price, b.booking_status,
                       e.id as event_id, e.title as event_title, e.start_at, e.end_at, e.location, e.price, e.metadata,
                       (e.start_at > NOW() + INTERVAL \'48 hours\') as can_cancel,
                       (e.end_at < NOW()) as is_past
                FROM tickets t
                JOIN bookings b ON t.booking_id = b.id
                JOIN events e ON t.event_id = e.id
                WHERE t.user_id = :u AND t.ticket_status = \'active\'
                ORDER BY e.start_at DESC
            ');
            $stmt->execute([':u' => $user['id']]);
            $tickets = $stmt->fetchAll();

            // Formatta date e prezzi
            require_once __DIR__ . '/../core/DateFormatter.php';
            require_once __DIR__ . '/../core/CurrencyFormatter.php';

            $formatted = array_map(function($t) {
                $meta = json_decode($t['metadata'] ?? '{}', true) ?: [];
                return [
                    'ticket_id'      => $t['ticket_id'],
                    'booking_id'     => $t['booking_id'],
                    'event_id'       => $t['event_id'],
                    'event_title'    => $t['event_title'],
                    'location'       => $t['location'],
                    'event_date'     => DateFormatter::format($t['start_at']),
                    'price_format'   => CurrencyFormatter::formatOriginal((float)$t['price'], $t['currency'] ?? 'EUR'),
                    'qr_code'        => $t['qr_code'],
                    'can_cancel'     => (bool)$t['can_cancel'],
                    'is_past'        => (bool)$t['is_past'],
                    'cover_url'      => $meta['cover_url'] ?? null
                ];
            }, $tickets);

            echo json_encode(['success' => true, 'data' => $formatted]);

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Internal Server Error']);
        }
    }
}