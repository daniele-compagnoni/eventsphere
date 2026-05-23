<?php
/**
 * File: backend/controllers/TicketController.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * TicketController.php — Gestisce la generazione dei biglietti PDF tramite XML/XSLT
 * 
 * Il i dati necessari per la stampa del biglietto utente vengono recuperati dal
 * database mediante query sicure, ogni singolo dato viene inserito come nuovo nodo
 * nel DOM del payload XML.
 * Dal payload XML e il relativo foglio di stile XSLT viene generato l'HTML del biglietto.
 * Viene iniettato in codice a barre univoco per il biglietto
 * L'HTML viene infine inviato a TCPDF che ne genera un file PDF scaricabile dall'utente
 */

declare(strict_types=1);

require_once __DIR__ . '/../models/BookingModel.php';
require_once __DIR__ . '/../models/EventModel.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/SessionManager.php';
require_once __DIR__ . '/../core/DateFormatter.php';

class TicketController
{
    private BookingModel $bookings;

    public function __construct()
    {
        $this->bookings = new BookingModel();
    }

    /** GET /tickets/{id}/download */
    public function download(array $params = []): void
    {
        Auth::requireRole('customer');
        $user = Auth::user();
        $ticketId = (int)($params['id'] ?? 0);

        // Recupero dei dati del biglietto direttamente tramite DB poiché non disponiamo di un TicketModel
        $db = Database::getInstance();
        $stmt = $db->prepare('
            SELECT t.*, b.quantity, e.title as event_title, e.start_at, e.location, e.metadata as event_metadata
            FROM tickets t
            JOIN bookings b ON t.booking_id = b.id
            JOIN events e ON t.event_id = e.id
            WHERE t.id = :id AND t.user_id = :uid AND t.ticket_status = \'active\'
        ');
        $stmt->execute([':id' => $ticketId, ':uid' => $user['id']]);
        $ticket = $stmt->fetch();

        if (!$ticket) {
            SessionManager::flash('error', 'Ticket not found or no longer active.');
            Auth::redirect('/dashboard/tickets');
        }

        
        /**                                   Costruzione del DOM XML                                  */
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;
        
        $root = $dom->createElement('ticket_data');
        $dom->appendChild($root);

        // Aggiunta del nodo Utente
        $usrNode = $dom->createElement('user');
        $usrNode->appendChild($dom->createElement('name', htmlspecialchars($user['first_name'] . ' ' . $user['last_name'])));
        $usrNode->appendChild($dom->createElement('email', htmlspecialchars($user['email'])));
        $root->appendChild($usrNode);

        // Aggiunta del nodo Evento
        $evtNode = $dom->createElement('event');
        $evtNode->appendChild($dom->createElement('title', htmlspecialchars($ticket['event_title'])));
        $evtNode->appendChild($dom->createElement('location', htmlspecialchars($ticket['location'])));
        $evtNode->appendChild($dom->createElement('date', htmlspecialchars(DateFormatter::format((string)$ticket['start_at']))));
        
        $meta = json_decode($ticket['event_metadata'] ?? '{}', true) ?: [];
        $coverPath = '';
        if (!empty($meta['cover_url'])) {
            $url = $meta['cover_url'];
            $path = false;
            if (str_starts_with($url, 'http')) {
                $path = sys_get_temp_dir() . '/tmp_cover_' . md5($url) . '.jpg';
                if (!file_exists($path)) @file_put_contents($path, file_get_contents($url, false, stream_context_create(['http'=>['timeout'=>5]])));
            } else {
                $path = realpath(__DIR__ . '/../../public' . $url);
            }
            if ($path && file_exists($path)) {
                require_once __DIR__ . '/../core/ImageHelper.php';
                $coverPath = ImageHelper::getCroppedBase64Image($path, 650, 250);
            }
        }
        $evtNode->appendChild($dom->createElement('cover', htmlspecialchars((string)$coverPath)));
        $root->appendChild($evtNode);

        // Aggiunta del nodo Biglietto
        $tktNode = $dom->createElement('ticket');
        $tktNode->appendChild($dom->createElement('id', (string)$ticket['id']));
        $tktNode->appendChild($dom->createElement('qr', htmlspecialchars($ticket['qr_code'])));
        $root->appendChild($tktNode);


        // Caricamento del file XSLT
        $xslt = new \DOMDocument();
        $xslt->load(__DIR__ . '/../../public/assets/xslt/ticket.xslt');

        // Trasformazione da XML a HTML
        $proc = new \XSLTProcessor();
        $proc->importStylesheet($xslt);
        $html = $proc->transformToXML($dom);
        
        // Estrazione esplicita tramite TCPDF, se la libreria è disponibile
        if (class_exists('TCPDF')) {
            $pdf = new \TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
            
            $pdf->SetCreator('EventSphere');
            $pdf->SetAuthor($user['first_name'] . ' ' . $user['last_name']);
            $pdf->SetTitle('Ticket - ' . $ticket['event_title']);
            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(false);
            $pdf->AddPage();

            $pdf->writeHTML($html, true, false, true, false, '');
            
            // Aggiunta del codice a barre 1D nativo di TCPDF
            $pdf->Ln(5);
            $style = array(
                'position' => '',
                'align' => 'C',
                'stretch' => false,
                'fitwidth' => true,
                'cellfitalign' => '',
                'border' => false,
                'hpadding' => 'auto',
                'vpadding' => 'auto',
                'fgcolor' => array(44, 62, 80),
                'bgcolor' => false,
                'text' => true,
                'font' => 'dejavusans',
                'fontsize' => 10,
                'stretchtext' => 4
            );
            $pdf->write1DBarcode($ticket['qr_code'], 'C128B', '', '', '', 25, 0.4, $style, 'N');
            
            // Svuota gli eventuali byte bufferizzati accidentalmente per prevenire la corruzione del flusso PDF
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            
            // Forza il download del file PDF
            $pdf->Output('Ticket_' . $ticket['qr_code'] . '.pdf', 'D');
            exit;
        } else {
            SessionManager::flash('error', 'PDF Rendering Engine Unreachable.');
            Auth::redirect('/dashboard/tickets');
        }
    }
}