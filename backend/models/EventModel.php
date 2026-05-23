<?php

/**
 * File: backend/models/EventModel.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * EventModel.php — Gestisce la logica per la tabella `events`
 *
 * Estende BaseModel per le operazioni CRUD generali.
 * La logica specifica include:
 * - Join con la tabella `categories`.
 * - Gestione della colonna `metadata` in formato JSONB.
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class EventModel extends BaseModel
{
    protected string $table      = 'events';
    protected string $primaryKey = 'id';

    /**
     * Trova un singolo evento tramite ID, unendo il nome della categoria e i dettagli dell'organizzatore.
     */
    public function findByIdWithDetails(int $id): ?array
    {
        $sql = '
            SELECT e.*, 
                   c.name AS category_name, c.slug AS category_slug,
                   u.first_name AS organizer_first_name, u.last_name AS organizer_last_name,
                   u.company_name AS organizer_company,
                   u.role AS organizer_role,
                   u.avatar_url AS organizer_avatar
            FROM events e
            LEFT JOIN categories c ON e.category_id = c.id
            LEFT JOIN users u ON e.organizer_id = u.id
            WHERE e.id = :id
            LIMIT 1
        ';
        $row = $this->query($sql, [':id' => $id])->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * Recupera tutti gli eventi per uno specifico utente aziendale (organizzatore).
     */
    public function findByOrganizer(int $organizerId): array
    {
        $sql = '
            SELECT e.*, c.name AS category_name
            FROM events e
            LEFT JOIN categories c ON e.category_id = c.id
            WHERE e.organizer_id = :org_id
            ORDER BY e.start_at ASC
        ';
        return $this->query($sql, [':org_id' => $organizerId])->fetchAll();
    }

    /**
     * Recupera gli eventi futuri e pubblicati per la visualizzazione pubblica.
     * Filtra facoltativamente per categoria.
     */
    public function findAllActive(?int $categoryId = null, ?string $search = null, int $limit = 50): array
    {
        $params = [':status' => 'published'];
        
        $sql = '
            SELECT e.*, c.name AS category_name, c.slug AS category_slug,
                   u.first_name AS organizer_first_name, u.last_name AS organizer_last_name, 
                   u.company_name as organizer_company,
                   u.role as organizer_role,
                   u.avatar_url as organizer_avatar
            FROM events e
            LEFT JOIN categories c ON e.category_id = c.id
            LEFT JOIN users u ON e.organizer_id = u.id
            WHERE e.status = :status AND e.start_at >= NOW()
        ';

        if ($categoryId !== null) {
            $sql .= ' AND e.category_id = :cat_id';
            $params[':cat_id'] = $categoryId;
        }

        if (!empty($search)) {
            $sql .= ' AND (e.title ILIKE :search OR e.location ILIKE :search OR u.first_name ILIKE :search OR u.last_name ILIKE :search OR u.company_name ILIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }

        $sql .= ' ORDER BY e.start_at ASC LIMIT ' . (int)$limit;

        return $this->query($sql, $params)->fetchAll();
    }

    /**
     * Recupera gli eventi futuri e pubblicati per uno specifico organizzatore PUBBLICO.
     */
    public function findAllActiveByOrganizer(int $organizerId, int $limit = 50): array
    {
        $sql = '
            SELECT e.*, c.name AS category_name, c.slug AS category_slug,
                   u.first_name AS organizer_first_name, u.last_name AS organizer_last_name, 
                   u.company_name as organizer_company,
                   u.role as organizer_role
            FROM events e
            LEFT JOIN categories c ON e.category_id = c.id
            LEFT JOIN users u ON e.organizer_id = u.id
            WHERE e.organizer_id = :org_id AND e.status = :status AND e.start_at >= NOW()
            ORDER BY e.start_at ASC LIMIT ' . (int)$limit;
        
        return $this->query($sql, [':org_id' => $organizerId, ':status' => 'published'])->fetchAll();
    }

    /**
     * Recupera tutti gli eventi registrati sulla piattaforma, unendo i dettagli dell'organizzatore.
     */
    public function findAllWithDetails(): array
    {
        $sql = '
            SELECT e.*, c.name AS category_name, c.slug AS category_slug,
                   u.first_name AS organizer_first_name, u.last_name AS organizer_last_name,
                   u.company_name AS organizer_company,
                   u.role AS organizer_role,
                   u.avatar_url AS organizer_avatar
            FROM events e
            LEFT JOIN categories c ON e.category_id = c.id
            LEFT JOIN users u ON e.organizer_id = u.id
            ORDER BY e.created_at DESC
        ';
        return $this->query($sql)->fetchAll();
    }

    /**
     * Crea un nuovo evento, gestendo il payload dei metadati JSONB e generando automaticamente lo slug.
     */
    public function createEvent(array $data, array $metadata = []): int
    {
        $data['metadata'] = json_encode($metadata ?: new stdClass());
        
        // Genera automaticamente uno slug di base se non fornito
        if (empty($data['slug']) && !empty($data['title'])) {
            $baseSlug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $data['title']), '-'));
            $data['slug'] = $baseSlug . '-' . uniqid(); // suffisso univoco per evitare collisioni
        }

        return $this->create($data);
    }

    /**
     * Aggiorna un evento e i suoi metadati.
     */
    public function updateEvent(int $id, array $data, array $metadata = []): void
    {
        if (!empty($metadata)) {
            $data['metadata'] = json_encode($metadata);
        }
        $this->update($id, $data);
    }
}