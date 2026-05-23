<?php

/**
 * File: backend/controllers/EventController.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * EventController.php — Gestore degli eventi
 *
 * Gestisce le azioni pubbliche e aziendali relative agli eventi.
 */

declare(strict_types=1);

require_once __DIR__ . '/../models/EventModel.php';
require_once __DIR__ . '/../models/BaseModel.php'; 
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/SessionManager.php';
require_once __DIR__ . '/../core/DateFormatter.php';

class EventController
{
    private EventModel $events;

    public function __construct()
    {
        $this->events = new EventModel();
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Rotte Catalogo Pubblico
    // ─────────────────────────────────────────────────────────────────────────

    /** GET /events */
    public function index(array $params = []): void
    {
        $categoryId = isset($_GET['category']) && $_GET['category'] !== '' ? (int) $_GET['category'] : null;
        $search = isset($_GET['search']) ? trim($_GET['search']) : null;
        $eventList = $this->events->findAllActive($categoryId, $search);

        // Quick fetch of categories for the filter dropdown
        $db = Database::getInstance();
        $categories = $db->query('SELECT id, name, slug FROM categories ORDER BY name ASC')->fetchAll();

        require __DIR__ . '/../../public/views/events/index.php';
    }

    /** GET /events/{id} */
    public function show(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $event = $this->events->findByIdWithDetails($id);

        if (!$event) {
            Auth::notFound();
        }

        // Decode JSONB metadata
        $metadata = json_decode($event['metadata'] ?? '{}', true) ?: [];
        $flashes = SessionManager::getFlashes();

        require __DIR__ . '/../../public/views/events/show.php';
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Profili Business Pubblici
    // ─────────────────────────────────────────────────────────────────────────

    public function organizerProfile(array $params = []): void
    {
        $orgId = (int) ($params['id'] ?? 0);

        require_once __DIR__ . '/../models/UserModel.php';
        $userModel = new UserModel();
        $organizer = $userModel->findById($orgId);

        if (!$organizer || $organizer['role'] !== 'business') {
            SessionManager::flash('error', 'Organizer profile not found.');
            Auth::redirect('/');
        }

        $events = $this->events->findAllActiveByOrganizer($orgId);

        require __DIR__ . '/../../public/views/events/organizer.php';
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Rotte Business (Organizzatore)
    // ─────────────────────────────────────────────────────────────────────────

    /** GET /business/events/create */
    public function create(array $params = []): void
    {
        Auth::requireRole('business');

        $db = Database::getInstance();
        $categories = $db->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();
        $flashes = SessionManager::getFlashes();
        $old = SessionManager::get('_old_input', []);
        SessionManager::delete('_old_input');

        require __DIR__ . '/../../public/views/events/create.php';
    }

    /** POST /business/events */
    public function store(array $params = []): void
    {
        Auth::requireRole('business');
        $this->validateCsrf();

        $user = Auth::user();

        // Estrazione dei campi di base
        $title = trim($_POST['title'] ?? '');
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $location = trim($_POST['location'] ?? '');
        $startAt = $_POST['start_at'] ?? '';
        $endAt = $_POST['end_at'] ?? '';
        $capacity = (int) ($_POST['capacity'] ?? 0);
        $price = (float) ($_POST['price'] ?? 0.0);
        $currency = strtoupper(trim($_POST['currency'] ?? 'EUR'));
        if (!in_array($currency, ['EUR', 'USD', 'GBP', 'JPY', 'AUD'])) {
            $currency = 'EUR';
        }
        $description = trim($_POST['description'] ?? '');

        // Gestione del caricamento di file
        $coverUrl = null;
        if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
            $tmpFile = $_FILES['cover_image']['tmp_name'];
            $mime = mime_content_type($tmpFile);
            $size = filesize($tmpFile);
            $allowedMimes = ['image/jpeg', 'image/png'];

            if (in_array($mime, $allowedMimes) && $size <= 5 * 1024 * 1024) {
                $ext = match ($mime) { 'image/jpeg' => '.jpg', 'image/png' => '.png', default => ''};
                $uploadDir = __DIR__ . '/../../public/uploads/events/';
                if (!is_dir($uploadDir))
                    @mkdir($uploadDir, 0777, true);

                $filename = 'cover_' . uniqid() . $ext;
                if (move_uploaded_file($tmpFile, $uploadDir . $filename)) {
                    $coverUrl = '/uploads/events/' . $filename;
                }
            } else {
                SessionManager::flash('error', 'Invalid cover image. Must be JPG/PNG and under 5MB.');
                SessionManager::set('_old_input', $_POST);
                Auth::redirect('/business/events/create');
            }
        }

        // Estrazione di metadati da file JSONB (campi dimanici da form)
        $metadata = [
            'dress_code' => trim($_POST['meta_dress_code'] ?? ''),
            'age_restriction' => trim($_POST['meta_age_restriction'] ?? ''),
            'special_guests' => array_filter(array_map('trim', explode(',', $_POST['meta_special_guests'] ?? '')))
        ];
        if ($coverUrl)
            $metadata['cover_url'] = $coverUrl;

        // Validazione di base
        if ($title === '' || $startAt === '' || $categoryId === 0 || $capacity <= 0) {
            SessionManager::flash('error', 'Please fill in all required fields (title, category, start date, capacity).');
            SessionManager::set('_old_input', $_POST);
            Auth::redirect('/business/events/create');
        }

        // Validazione della data
        if ($endAt !== '' && strtotime($endAt) < strtotime($startAt)) {
            SessionManager::flash('error', 'End date and time cannot be prior to the start date and time.');
            SessionManager::set('_old_input', $_POST);
            Auth::redirect('/business/events/create');
        }

        $data = [
            'organizer_id' => $user['id'],
            'category_id' => $categoryId,
            'title' => $title,
            'description' => $description,
            'location' => $location,
            'start_at' => $startAt,
            'end_at' => $endAt ?: null,
            'capacity' => $capacity,
            'price' => $price,
            'currency' => $currency,
            'status' => 'published'
        ];

        try {
            $eventId = $this->events->createEvent($data, $metadata);
            SessionManager::flash('success', 'Event created successfully!');
            Auth::redirect('/business'); // Redirect back to Business Dashboard
        } catch (\PDOException $e) {
            error_log('Event creation failed: ' . $e->getMessage());
            SessionManager::flash('error', 'An error occurred while creating the event.');
            SessionManager::set('_old_input', $_POST);
            Auth::redirect('/business/events/create');
        }
    }

    /** GET /business/events/{id}/edit */
    public function edit(array $params = []): void
    {
        Auth::requireRole('business');
        $id = (int) ($params['id'] ?? 0);

        $event = $this->events->findByIdWithDetails($id);
        if (!$event || $event['organizer_id'] !== Auth::user()['id']) {
            Auth::forbidden('You do not have permission to edit this event.');
        }

        $metadata = json_decode($event['metadata'] ?? '{}', true) ?: [];
        $db = Database::getInstance();
        $categories = $db->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();
        $flashes = SessionManager::getFlashes();

        require __DIR__ . '/../../public/views/events/edit.php';
    }

    /** POST /business/events/{id} */
    public function update(array $params = []): void
    {
        Auth::requireRole('business');
        $this->validateCsrf();

        $id = (int) ($params['id'] ?? 0);
        $event = $this->events->findById($id);

        if (!$event || $event['organizer_id'] !== Auth::user()['id']) {
            Auth::forbidden('You do not have permission to modify this event.');
        }

        $title = trim($_POST['title'] ?? '');
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $location = trim($_POST['location'] ?? '');
        $startAt = $_POST['start_at'] ?? '';
        $endAt = $_POST['end_at'] ?? '';
        $capacity = (int) ($_POST['capacity'] ?? 0);
        $price = (float) ($_POST['price'] ?? 0.0);
        $currency = strtoupper(trim($_POST['currency'] ?? 'EUR'));
        if (!in_array($currency, ['EUR', 'USD', 'GBP', 'JPY', 'AUD'])) {
            $currency = 'EUR';
        }
        $description = trim($_POST['description'] ?? '');

        // Gestione del caricamento di file
        $existingMetadata = json_decode($event['metadata'] ?? '{}', true) ?: [];
        $coverUrl = $existingMetadata['cover_url'] ?? null;

        if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
            $tmpFile = $_FILES['cover_image']['tmp_name'];
            $mime = mime_content_type($tmpFile);
            $size = filesize($tmpFile);
            $allowedMimes = ['image/jpeg', 'image/png'];

            if (in_array($mime, $allowedMimes) && $size <= 5 * 1024 * 1024) {
                $ext = match ($mime) { 'image/jpeg' => '.jpg', 'image/png' => '.png', default => ''};
                $uploadDir = __DIR__ . '/../../public/uploads/events/';
                if (!is_dir($uploadDir))
                    @mkdir($uploadDir, 0777, true);

                $filename = 'cover_' . uniqid() . $ext;
                if (move_uploaded_file($tmpFile, $uploadDir . $filename)) {
                    $coverUrl = '/uploads/events/' . $filename;
                }
            } else {
                SessionManager::flash('error', 'Invalid cover image. Must be JPG/PNG and under 5MB.');
                Auth::redirect("/business/events/{$id}/edit");
            }
        }

        // Estrazione di metadati da JSONB
        $metadata = [
            'dress_code' => trim($_POST['meta_dress_code'] ?? ''),
            'age_restriction' => trim($_POST['meta_age_restriction'] ?? ''),
            'special_guests' => array_filter(array_map('trim', explode(',', $_POST['meta_special_guests'] ?? '')))
        ];
        if ($coverUrl)
            $metadata['cover_url'] = $coverUrl;

        if ($title === '' || $startAt === '' || $capacity <= 0) {
            SessionManager::flash('error', 'Invalid input. Please check your data.');
            Auth::redirect("/business/events/{$id}/edit");
        }

        if ($endAt !== '' && strtotime($endAt) < strtotime($startAt)) {
            SessionManager::flash('error', 'End date and time cannot be prior to the start date and time.');
            Auth::redirect("/business/events/{$id}/edit");
        }

        $data = [
            'category_id' => $categoryId,
            'title' => $title,
            'description' => $description,
            'location' => $location,
            'start_at' => $startAt,
            'end_at' => $endAt ?: null,
            'capacity' => $capacity,
            'price' => $price,
            'currency' => $currency
        ];

        try {
            $this->events->updateEvent($id, $data, $metadata);
            SessionManager::flash('success', 'Event updated successfully.');
            Auth::redirect('/business');
        } catch (\PDOException $e) {
            SessionManager::flash('error', 'Could not update event.');
            Auth::redirect("/business/events/{$id}/edit");
        }
    }

    /** GET /business/events/{id}/participants/pdf */
    public function participantsPdf(array $params = []): void
    {
        Auth::requireRole('business');
        $eventId = (int) ($params['id'] ?? 0);
        $event = $this->events->findById($eventId);

        if (!$event || (int) $event['organizer_id'] !== (int) Auth::user()['id']) {
            SessionManager::flash('error', 'Event not found or unauthorized.');
            Auth::redirect('/business');
        }
        $db = Database::getInstance();
        $stmt = $db->prepare('
            SELECT t.id as ticket_id, t.qr_code, u.first_name, u.last_name, u.email, b.booked_at as created_at
            FROM tickets t
            JOIN bookings b ON t.booking_id = b.id
            JOIN users u ON b.user_id = u.id
            WHERE t.event_id = :evt_id AND t.ticket_status = \'active\'
            ORDER BY u.last_name ASC
        ');
        $stmt->execute([':evt_id' => $eventId]);
        $participants = $stmt->fetchAll();

        // Costruzione del DOM XML per i partecipanti
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;

        $root = $dom->createElement('participants_data');
        $dom->appendChild($root);

        $evtNode = $dom->createElement('event');
        $evtNode->appendChild($dom->createElement('title', htmlspecialchars($event['title'])));

        $meta = json_decode($event['metadata'] ?? '{}', true) ?: [];
        $coverPath = '';
        if (!empty($meta['cover_url'])) {
            $url = $meta['cover_url'];
            $path = false;
            if (str_starts_with($url, 'http')) {
                $path = sys_get_temp_dir() . '/tmp_cover_' . md5($url) . '.jpg';
                if (!file_exists($path))
                    @file_put_contents($path, file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 5]])));
            } else {
                $path = realpath(__DIR__ . '/../../public' . $url);
            }
            if ($path && file_exists($path)) {
                require_once __DIR__ . '/../core/ImageHelper.php';
                $coverPath = ImageHelper::getCroppedBase64Image($path, 650, 250);
            }
        }
        $evtNode->appendChild($dom->createElement('cover', htmlspecialchars((string) $coverPath)));
        $root->appendChild($evtNode);

        $partsNode = $dom->createElement('participants');
        $root->appendChild($partsNode);

        foreach ($participants as $p) {
            $pNode = $dom->createElement('participant');
            $pNode->appendChild($dom->createElement('name', htmlspecialchars($p['last_name'] . ', ' . $p['first_name'])));
            $pNode->appendChild($dom->createElement('email', htmlspecialchars($p['email'])));
            $pNode->appendChild($dom->createElement('qr', htmlspecialchars($p['qr_code'])));
            $pNode->appendChild($dom->createElement('date', htmlspecialchars(date('M d, Y', strtotime($p['created_at'])))));
            $partsNode->appendChild($pNode);
        }

        // Caricamento dell' XSLT e trasformazione
        $xslt = new \DOMDocument();
        $xslt->load(__DIR__ . '/../../public/assets/xslt/participants.xslt');
        $proc = new \XSLTProcessor();
        $proc->importStylesheet($xslt);
        $html = $proc->transformToXML($dom);

        if (!class_exists('TCPDF')) {
            SessionManager::flash('error', 'PDF Rendering Engine Unreachable.');
            Auth::redirect("/events/{$eventId}");
        }

        $organizer = Auth::user();
        $orgName = ($organizer['company_name'] ?? null) ?: ($organizer['first_name'] . ' ' . $organizer['last_name']);

        $pdf = new class (PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false) extends \TCPDF {
            public $footerText = '';
            public function Footer()
            {
                $this->SetY(-15);
                $this->SetFont('helvetica', 'I', 8);
                $this->SetTextColor(100, 100, 100);
                $this->Cell(0, 10, 'Organizer: ' . $this->footerText . ' | Secure Ledger Page ' . $this->getAliasNumPage() . '/' . $this->getAliasNbPages(), 0, 0, 'C');
            }
        };
        $pdf->footerText = $orgName;
        $pdf->SetCreator('EventSphere');
        $pdf->SetTitle('Participants - ' . $event['title']);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(true);
        $pdf->AddPage();

        $pdf->writeHTML($html, true, false, true, false, '');

        // Elimina ogni byte di output accidentale per prevenire la corruzione del PDF
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $pdf->Output('Participants_' . $event['id'] . '.pdf', 'D');
        exit;
    }

    /** POST /business/events/{id}/delete */
    public function destroy(array $params = []): void
    {
        Auth::requireRole('business');
        $eventId = (int) ($params['id'] ?? 0);

        $token = $_POST['_csrf'] ?? '';
        if (!SessionManager::validateCsrf($token)) {
            SessionManager::flash('error', 'Security token expired.');
            Auth::redirect('/business');
        }

        $event = $this->events->findById($eventId);
        if (!$event || $event['organizer_id'] !== Auth::user()['id']) {
            SessionManager::flash('error', 'Event not found or unauthorized.');
            Auth::redirect('/business');
        }

        try {
            $db = Database::getInstance();
            $db->beginTransaction();
            // Manually cascade delete to bypass rigid constraints
            $db->prepare('DELETE FROM tickets WHERE event_id = :id')->execute([':id' => $eventId]);
            $db->prepare('DELETE FROM bookings WHERE event_id = :id')->execute([':id' => $eventId]);
            $db->prepare('DELETE FROM events WHERE id = :id')->execute([':id' => $eventId]);
            $db->commit();

            SessionManager::flash('success', 'Event successfully and permanently deleted.');
        } catch (\Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            SessionManager::flash('error', 'Database failure during deletion: ' . $e->getMessage());
        }

        Auth::redirect('/business');
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Funzioni di supporto
    // ─────────────────────────────────────────────────────────────────────────

    private function validateCsrf(): void
    {
        $token = $_POST['_csrf'] ?? '';
        if (!SessionManager::validateCsrf($token)) {
            SessionManager::flash('error', 'Security token expired. Please try again.');
            Auth::redirect($_SERVER['HTTP_REFERER'] ?? '/');
        }
    }
}
