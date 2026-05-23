<?php

/**
 * File: backend/controllers/DashboardController.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * DashboardController.php — Gestore delle dashboard
 *
 * Indirizza gli utenti verso le rispettive dashboard (cliente o azienda)
 * e prepara le statistiche di base necessarie per le viste.
 */

declare(strict_types=1);

require_once __DIR__ . '/../core/Auth.php';

class DashboardController
{
    public function customerDashboard(array $params = []): void
    {
        Auth::requireRole('customer');
        $user = Auth::user();

        // Recupera le prenotazioni per il calcolo delle statistiche
        require_once __DIR__ . '/../models/BookingModel.php';
        $bookingModel = new BookingModel();
        $bookings = $bookingModel->findByUser($user['id']);
        
        $activeTickets = 0;
        foreach ($bookings as $b) {
            $activeTickets += $b['quantity'];
        }

        require __DIR__ . '/../../public/views/dashboard/customer.php';
    }

    public function businessDashboard(array $params = []): void
    {
        Auth::requireRole('business');
        $user = Auth::user();

        // Recupera gli eventi organizzati dall'utente
        require_once __DIR__ . '/../models/EventModel.php';
        $eventModel = new EventModel();
        $events = $eventModel->findByOrganizer($user['id']);

        // Calcolo delle statistiche
        $stats = [
            'events_count' => count($events),
            'tickets_sold' => 0, // Segnaposto in attesa dell'integrazione completa delle prenotazioni
            'revenue'      => 0.0,
            'attendees'    => 0
        ];

        require __DIR__ . '/../../public/views/dashboard/business.php';
    }
}