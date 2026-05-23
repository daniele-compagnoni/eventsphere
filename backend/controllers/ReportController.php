<?php

/**
 * File: backend/controllers/ReportController.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * ReportController.php — Gestore delle Segnalazioni
 *
 * Facilita l'acquisizione sicura tramite POST dei reclami da parte degli utenti,
 * mappandoli in modo preciso sulla relazione 'reports' del database. Inoltre,
 * espone un'interfaccia MVC per la gestione e visualizzazione tabellare,
 * strettamente riservata agli amministratori globali dell'applicazione.
 */
declare(strict_types=1);

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../core/SessionManager.php';

class ReportController
{
    public function store(array $params = []): void
    {
        Auth::requireAuth();
        if (!SessionManager::validateCsrf($_POST['_csrf'] ?? '')) {
            SessionManager::flash('error', 'Invalid security token.');
            Auth::redirect($_SERVER['HTTP_REFERER'] ?? '/');
        }

        $reporterId = (int)Auth::id();
        $targetType = $_POST['target_type'] ?? '';
        $targetId   = (int)($_POST['target_id'] ?? 0);
        $reason     = trim($_POST['reason'] ?? '');

        if (!in_array($targetType, ['event', 'user']) || empty($reason) || $targetId <= 0) {
            SessionManager::flash('error', 'Invalid report payload.');
            Auth::redirect($_SERVER['HTTP_REFERER'] ?? '/');
        }

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare('INSERT INTO reports (reporter_id, target_type, target_id, reason) VALUES (?, ?, ?, ?)');
            $stmt->execute([$reporterId, $targetType, $targetId, $reason]);
            SessionManager::flash('success', 'Thank you. Your report has been dispatched securely to our Trust & Safety team.');
        } catch (\Exception $e) {
            SessionManager::flash('error', 'Failed to submit report. Please try again later.');
        }

        Auth::redirect($_SERVER['HTTP_REFERER'] ?? '/');
    }

    public function manage(array $params = []): void
    {
        Auth::requireRole('admin');
        
        $db = Database::getInstance();
        $stmt = $db->query('
            SELECT r.*, 
                   u.first_name as reporter_first, u.last_name as reporter_last, u.email as reporter_email
            FROM reports r
            JOIN users u ON r.reporter_id = u.id
            ORDER BY 
                CASE WHEN r.status = \'open\' THEN 1 ELSE 2 END,
                r.created_at DESC
        ');
        $reportsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

        require __DIR__ . '/../../public/views/dashboard/admin_reports.php';
    }

    public function updateStatus(array $params = []): void
    {
        Auth::requireRole('admin');
        if (!SessionManager::validateCsrf($_POST['_csrf'] ?? '')) {
            SessionManager::flash('error', 'Invalid security token.');
            Auth::redirect('/admin/reports');
        }

        $reportId = (int)($params['id'] ?? 0);
        $newStatus = $_POST['status'] ?? '';

        if (in_array($newStatus, ['open', 'resolved', 'dismissed'])) {
            $db = Database::getInstance();
            $stmt = $db->prepare('UPDATE reports SET status = ? WHERE id = ?');
            $stmt->execute([$newStatus, $reportId]);
            SessionManager::flash('success', 'Report ticket status updated.');
        }

        Auth::redirect('/admin/reports');
    }

    public function destroy(array $params = []): void
    {
        Auth::requireRole('admin');
        if (!SessionManager::validateCsrf($_POST['_csrf'] ?? '')) {
            SessionManager::flash('error', 'Invalid security token.');
            Auth::redirect('/admin/reports');
        }

        $reportId = (int)($params['id'] ?? 0);
        
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare('DELETE FROM reports WHERE id = ?');
            $stmt->execute([$reportId]);
            SessionManager::flash('success', 'Report permanently deleted.');
        } catch (\Exception $e) {
            SessionManager::flash('error', 'Failed to drop report log.');
        }

        Auth::redirect('/admin/reports');
    }
}