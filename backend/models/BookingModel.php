<?php

/**
 * File: backend/models/BookingModel.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * BookingModel.php — Gestisce la logica delle prenotazioni e dei biglietti
 *
 * Implementa una transazione sul database per:
 * 1. Bloccare la riga dell'evento per prevenire l'overselling (sovravendita)
 * 2. Verificare la capacità disponibile
 * 3. Decrementare/Incrementare la capacità dell'evento
 * 4. Aggiornare/Inserire dati nella tabella `bookings`
 * 5. Inserire/Eliminare righe nella tabella `tickets`
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class BookingModel extends BaseModel
{
    protected string $table = 'bookings';
    protected string $primaryKey = 'id';

    /**
     * Tenta di creare una prenotazione o di incrementare una prenotazione esistente per l'evento specificato.
     * Lancia un'eccezione (Exception) se la capacità è insufficiente o in caso di errore del database.
     *
     * @return int  L'ID della prenotazione nuova o aggiornata
     */
    public function createBooking(int $userId, int $eventId, int $quantity): int
    {
        $this->db->beginTransaction();

        try {
            // 1. Blocca la riga dell'evento per l'aggiornamento al fine di prevenire race condition (condizioni di competizione)
            $stmt = $this->db->prepare('SELECT capacity, price, title FROM events WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $eventId]);
            $event = $stmt->fetch();

            if (!$event) {
                throw new \Exception('Event not found.');
            }

            if ($event['capacity'] < $quantity) {
                throw new \Exception('Not enough tickets available.');
            }

            // 2. Decrementa la capacità
            $updateStmt = $this->db->prepare('UPDATE events SET capacity = capacity - :qty WHERE id = :id');
            $updateStmt->execute([':qty' => $quantity, ':id' => $eventId]);

            // 3. Gestisce il record della prenotazione (logica UPSERT tramite SELECT FOR UPDATE per evitare errori di vincolo)
            $existingStmt = $this->db->prepare("SELECT id, quantity, total_price, booking_status FROM bookings WHERE user_id = :u AND event_id = :e FOR UPDATE");
            $existingStmt->execute([':u' => $userId, ':e' => $eventId]);
            $existingBooking = $existingStmt->fetch();

            $totalPrice = $event['price'] * $quantity;
            $bookingId = 0;

            if ($existingBooking) {
                $bookingId = $existingBooking['id'];
                $newQty    = $existingBooking['quantity'] + $quantity;
                $newTotal  = $existingBooking['total_price'] + $totalPrice;
                
                // Se era stata annullata in precedenza, la riattiva
                $status = ($existingBooking['booking_status'] === 'cancelled') ? 'confirmed' : $existingBooking['booking_status'];

                $updateBookingStmt = $this->db->prepare('UPDATE bookings SET quantity = :q, total_price = :t, booking_status = :st WHERE id = :id');
                $updateBookingStmt->execute([':q' => $newQty, ':t' => $newTotal, ':st' => $status, ':id' => $bookingId]);
            } else {
                $bookingId = $this->create([
                    'user_id' => $userId,
                    'event_id' => $eventId,
                    'quantity' => $quantity,
                    'total_price' => $totalPrice,
                    'booking_status' => 'confirmed'
                ]);
            }

            // 4. Crea i record dei biglietti
            $ticketSql = 'INSERT INTO tickets (event_id, user_id, booking_id, qr_code, ticket_status) VALUES (:e, :u, :b, :qr, :st)';
            $ticketStmt = $this->db->prepare($ticketSql);

            for ($i = 0; $i < $quantity; $i++) {
                // Genera un QR code di base fittizio
                $dummyQr = 'TKT-' . strtoupper(uniqid()) . '-' . $eventId . '-' . $userId;
                $ticketStmt->execute([
                    ':e' => $eventId,
                    ':u' => $userId,
                    ':b' => $bookingId,
                    ':qr' => $dummyQr,
                    ':st' => 'active'
                ]);
            }

            $this->db->commit();
            return $bookingId;

        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Rimuove i biglietti da una prenotazione esistente, assicurandosi che manchino almeno 48 ore all'evento.
     */
    public function removeTickets(int $bookingId, int $userId, int $qtyToRemove): void
    {
        $this->db->beginTransaction();

        try {
            // Blocca la prenotazione
            $bStmt = $this->db->prepare('SELECT * FROM bookings WHERE id = :id AND user_id = :u FOR UPDATE');
            $bStmt->execute([':id' => $bookingId, ':u' => $userId]);
            $booking = $bStmt->fetch();

            if (!$booking) {
                throw new \Exception('Booking not found or access denied.');
            }
            if ($booking['booking_status'] === 'cancelled') {
                throw new \Exception('Booking is already cancelled.');
            }
            if ($qtyToRemove <= 0 || $qtyToRemove > $booking['quantity']) {
                throw new \Exception('Invalid quantity to remove.');
            }

            // Blocca l'evento e verifica la data
            $eStmt = $this->db->prepare('SELECT id, price, start_at FROM events WHERE id = :id FOR UPDATE');
            $eStmt->execute([':id' => $booking['event_id']]);
            $event = $eStmt->fetch();

            $eventTime = new \DateTime($event['start_at']);
            $now = new \DateTime();
            $diffHours = ($eventTime->getTimestamp() - $now->getTimestamp()) / 3600;

            if ($diffHours < 48) {
                throw new \Exception('Tickets can only be modified up to 48 hours before the event starts.');
            }

            // Aggiorna la capacità
            $upCap = $this->db->prepare('UPDATE events SET capacity = capacity + :qty WHERE id = :id');
            $upCap->execute([':qty' => $qtyToRemove, ':id' => $event['id']]);

            // Rimuove/Annulla i biglietti
            $delTickets = $this->db->prepare('
                UPDATE tickets SET ticket_status = \'cancelled\'
                WHERE id IN (
                    SELECT id FROM tickets 
                    WHERE booking_id = :b_id AND ticket_status = \'active\' 
                    LIMIT :limit
                )
            ');
            $delTickets->bindValue(':b_id', $bookingId, PDO::PARAM_INT);
            $delTickets->bindValue(':limit', $qtyToRemove, PDO::PARAM_INT);
            $delTickets->execute();

            // Aggiorna la prenotazione
            $newQty = $booking['quantity'] - $qtyToRemove;
            $newTotal = $booking['total_price'] - ($event['price'] * $qtyToRemove);
            if ($newTotal < 0) $newTotal = 0;

            if ($newQty === 0) {
                $upBooking = $this->db->prepare('UPDATE bookings SET total_price = 0, booking_status = \'cancelled\' WHERE id = :id');
                $upBooking->execute([':id' => $bookingId]);
            } else {
                $upBooking = $this->db->prepare('UPDATE bookings SET quantity = :q, total_price = :t WHERE id = :id');
                $upBooking->execute([':q' => $newQty, ':t' => $newTotal, ':id' => $bookingId]);
            }

            $this->db->commit();
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function findByUser(int $userId): array
    {
        $sql = '
            SELECT b.*, e.title as event_title, e.start_at as event_date, e.location, e.price as unit_price 
            FROM bookings b
            JOIN events e ON b.event_id = e.id
            WHERE b.user_id = :user_id
            ORDER BY b.booked_at DESC
        ';
        return $this->query($sql, [':user_id' => $userId])->fetchAll();
    }
}