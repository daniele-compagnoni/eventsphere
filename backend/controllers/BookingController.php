<?php

/**
 * File: backend/controllers/BookingController.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * BookingController.php — Gestisce gli acquisti dei biglietti da parte dei clienti
 */

declare(strict_types=1);

require_once __DIR__ . '/../models/BookingModel.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/SessionManager.php';

class BookingController
{
    private BookingModel $bookings;

    public function __construct()
    {
        $this->bookings = new BookingModel();
    }

    /** POST /bookings */
    public function store(array $params = []): void
    {
        Auth::requireRole('customer');

        // Controllo CSRF
        $token = $_POST['_csrf'] ?? '';
        if (!SessionManager::validateCsrf($token)) {
            SessionManager::flash('error', 'Security token expired. Please try again.');
            Auth::redirect($_SERVER['HTTP_REFERER'] ?? '/');
        }

        $eventId = (int)($_POST['event_id'] ?? 0);
        $quantity = (int)($_POST['quantity'] ?? 0);
        $userId = Auth::user()['id'];

        if ($eventId <= 0 || $quantity <= 0) {
            SessionManager::flash('error', 'Invalid booking request.');
            Auth::redirect($_SERVER['HTTP_REFERER'] ?? '/');
        }

        try {
            $this->bookings->createBooking($userId, $eventId, $quantity);
            SessionManager::flash('success', "Successfully booked $quantity ticket(s)!");
            Auth::redirect('/dashboard/tickets');
        } catch (\Exception $e) {
            error_log('Booking error: ' . $e->getMessage());
            SessionManager::flash('error', $e->getMessage());
            Auth::redirect("/events/{$eventId}");
        }
    }

    /** POST /bookings/remove */
    public function remove(array $params = []): void
    {
        Auth::requireRole('customer');

        $token = $_POST['_csrf'] ?? '';
        if (!SessionManager::validateCsrf($token)) {
            SessionManager::flash('error', 'Security token expired. Please try again.');
            Auth::redirect('/dashboard/tickets');
        }

        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $qtyToRemove = (int)($_POST['quantity_to_remove'] ?? 0);
        $user = Auth::user();

        if ($bookingId <= 0 || $qtyToRemove <= 0) {
            SessionManager::flash('error', 'Invalid cancellation request.');
            Auth::redirect('/dashboard/tickets');
        }

        try {
            $this->bookings->removeTickets($bookingId, (int)$user['id'], $qtyToRemove);
            SessionManager::flash('success', "Successfully cancelled {$qtyToRemove} ticket(s).");
        } catch (\Exception $e) {
            SessionManager::flash('error', $e->getMessage());
        }

        Auth::redirect('/dashboard/tickets');
    }

    /** GET /dashboard/tickets */
    public function myTickets(array $params = []): void
    {
        Auth::requireRole('customer');
        $user = Auth::user();
        
        $myBookings = $this->bookings->findByUser($user['id']);
        $flashes = SessionManager::getFlashes();

        require __DIR__ . '/../../public/views/dashboard/my_tickets.php';
    }
}