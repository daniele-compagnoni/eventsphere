<?php

/**
 * File: backend/controllers/AdminController.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * AdminController.php — Amministrazione della Piattaforma
 *
 * Controllo per le funzioni di amministrazione e le griglie di gestione
 */

declare(strict_types=1);

require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/EventModel.php';
require_once __DIR__ . '/../models/BookingModel.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../core/SessionManager.php';
require_once __DIR__ . '/../core/Auth.php';

class AdminController
{
    public function dashboard(array $params = []): void
    {
        Auth::requireRole('admin');
        $user = Auth::user();
        
        $db = Database::getInstance();
        
        // Aggrega le statistiche globali della piattaforma
        $totalUsers = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $totalEvents = $db->query("SELECT COUNT(*) FROM events")->fetchColumn();
        $ticketsIssued = $db->query("SELECT COALESCE(SUM(quantity), 0) FROM bookings")->fetchColumn();
        $openReports = (int)$db->query("SELECT COUNT(*) FROM reports WHERE status = 'open'")->fetchColumn();
        
        $stats = [
            'total_users'    => number_format((float)$totalUsers),
            'total_events'   => number_format((float)$totalEvents),
            'tickets_issued' => number_format((float)$ticketsIssued),
            'open_reports'   => $openReports
        ];

        require __DIR__ . '/../../public/views/dashboard/admin.php';
    }

    public function users(array $params = []): void
    {
        Auth::requireRole('admin');
        $userModel = new UserModel();
        $usersList = $userModel->findAll();
        require __DIR__ . '/../../public/views/dashboard/admin_users.php';
    }

    public function events(array $params = []): void
    {
        Auth::requireRole('admin');
        $eventModel = new EventModel();
        $eventsList = $eventModel->findAllWithDetails();
        require __DIR__ . '/../../public/views/dashboard/admin_events.php';
    }

    public function export(array $params = []): void
    {
        Auth::requireRole('admin');
        
        $db = Database::getInstance();
        $data = $db->query("SELECT id, email, role, created_at FROM users")->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="eventsphere_users_export.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, array_keys($data[0]));
        foreach ($data as $row) {
            fputcsv($out, $row);
        }
        fclose($out);
        exit;
    }

    public function toggleUserStatus(array $params = []): void
    {
        Auth::requireRole('admin');
        if (!SessionManager::validateCsrf($_POST['_csrf'] ?? '')) {
            SessionManager::flash('error', 'Invalid security token.');
            Auth::redirect('/admin/users');
        }
        
        $userId = (int)($params['id'] ?? 0);
        $userModel = new UserModel();
        $user = $userModel->findById($userId);
        
        if ($user && $user['role'] !== 'admin') {
            $newStatus = $user['is_active'] ? false : true;
            $userModel->setActive($userId, $newStatus);
            SessionManager::flash('success', "User account has been " . ($newStatus ? 'activated' : 'suspended') . ".");
        } else {
            SessionManager::flash('error', "Cannot modify this administrator account or user not found.");
        }
        
        Auth::redirect('/admin/users');
    }

    public function deleteUser(array $params = []): void
    {
        Auth::requireRole('admin');
        if (!SessionManager::validateCsrf($_POST['_csrf'] ?? '')) {
            SessionManager::flash('error', 'Invalid security token.');
            Auth::redirect('/admin/users');
        }
        
        $userId = (int)($params['id'] ?? 0);
        $userModel = new UserModel();
        $user = $userModel->findById($userId);
        
        if ($user && $user['role'] !== 'admin') {
            $userModel->delete($userId);
            SessionManager::flash('success', "User permanently deleted.");
        } else {
            SessionManager::flash('error', "Cannot delete this administrator account.");
        }
        
        Auth::redirect('/admin/users');
    }

    public function deleteEvent(array $params = []): void
    {
        Auth::requireRole('admin');
        if (!SessionManager::validateCsrf($_POST['_csrf'] ?? '')) {
            SessionManager::flash('error', 'Invalid security token.');
            Auth::redirect('/admin/events');
        }
        
        $eventId = (int)($params['id'] ?? 0);
        $eventModel = new EventModel();
        
        if ($eventModel->findById($eventId)) {
            $eventModel->delete($eventId);
            SessionManager::flash('success', "Event has been permanently deleted from the platform.");
        } else {
            SessionManager::flash('error', "Event not found.");
        }
        
        Auth::redirect('/admin/events');
    }
}