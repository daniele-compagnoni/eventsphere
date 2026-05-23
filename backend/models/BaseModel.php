<?php

/**
 * File: backend/models/BaseModel.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * BaseModel.php — Modello Base Astratto OOP per i Modelli del MVC
 *
 * Tutti i modelli concreti (UserModel, EventModel, ecc.) estendono questa classe:
 *  - mantiene l'istanza PDO condivisa
 *  - espone un helper protetto query()
 *  - dichiara il contratto CRUD che ogni modello deve implementare.
 *
 * Utilizzo (sottoclasse concreta ereditante):
 * class EventModel extends BaseModel
 * {
 * protected string $table = 'events';
 * // ... implementazione concreta dei metodi astratti
 * }
 */

declare(strict_types = 1)
;

// Assicura che il singleton Database sia disponibile
require_once __DIR__ . '/../config/Database.php';

abstract class BaseModel
{
    // ── Connessione PDO condivisa con le sottoclassi concrete ─────────────────
    protected PDO $db;

    // ── I modelli concreti devono dichiarare il nome della propria tabella ────
    protected string $table;

    // ── Colonna della chiave primaria (sovrascrivibile se non standard) ───────
    protected string $primaryKey = 'id';

    // ─────────────────────────────────────────────────────────────────────────
    //  Costruttore
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Accetta un'istanza PDO opzionale (utile per i test / dependency injection).
     * Se non fornita, ripiega sul singleton a livello di applicazione.
     */
    public function __construct(?PDO $pdo = null)
    {
        $this->db = $pdo ?? Database::getInstance();
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Helper Principale per le Query
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Prepara, associa ed esegue un'istruzione SQL.
     *
     * @param  string  $sql     Stringa SQL parametrizzata.
     * @param  array   $params  Array associativo o indicizzato dei valori da associare.
     *
     * @return PDOStatement     Istruzione pronta per il fetch.
     * @throws PDOException     In caso di qualsiasi errore del database/query.
     */
    protected function query(string $sql, array $params = []): PDOStatement
    {
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        }
        catch (PDOException $e) {
            throw new PDOException(
                sprintf(
                '[%s] Query failed: %s | SQL: %s',
                static::class ,
                $e->getMessage(),
                $sql
            ),
                (int)$e->getCode(),
                $e
                );
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  CRUD Generico — implementato da BaseModel affinché le sottoclassi lo ereditino,
    //  ma può essere sovrascritto per logiche personalizzate.
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Trova una singola riga tramite la chiave primaria.
     *
     * @param  int|string  $id
     * @return array|null       Riga associativa oppure null se non trovata.
     */
    public function findById(int|string $id): ?array
    {
        $sql = sprintf('SELECT * FROM %s WHERE %s = :id LIMIT 1', $this->table, $this->primaryKey);
        $row = $this->query($sql, [':id' => $id])->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * Trova una singola riga tramite una colonna arbitraria.
     *
     * @param  string      $column  Nome della colonna (il chiamante deve garantirne la sicurezza).
     * @param  mixed       $value
     * @return array|null
     */
    public function findBy(string $column, mixed $value): ?array
    {
        $sql = sprintf('SELECT * FROM %s WHERE %s = :val LIMIT 1', $this->table, $column);
        $row = $this->query($sql, [':val' => $value])->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * Restituisce tutte le righe della tabella.
     * Da usare con parsimonia su tabelle grandi — preferire query filtrate nei modelli concreti.
     *
     * @return array[]
     */
    public function findAll(): array
    {
        $sql = sprintf('SELECT * FROM %s ORDER BY %s DESC', $this->table, $this->primaryKey);
        return $this->query($sql)->fetchAll();
    }

    /**
     * Inserisce una nuova riga.
     *
     * @param  array  $data  Array associativo di coppie colonna => valore.
     * @return int           ID della riga appena inserita.
     */
    public function create(array $data): int
    {
        $columns = array_keys($data);
        $placeholders = array_map(fn($col) => ':' . $col, $columns);

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s) RETURNING %s',
            $this->table,
            implode(', ', $columns),
            implode(', ', $placeholders),
            $this->primaryKey
        );

        // Riassocia i parametri (re-key) con il prefisso dei due punti per il binding
        $params = [];
        foreach ($data as $col => $val) {
            $params[':' . $col] = $this->serializeValue($val);
        }

        $row = $this->query($sql, $params)->fetch();
        return (int)$row[$this->primaryKey];
    }

    /**
     * Aggiorna una riga esistente tramite la chiave primaria.
     *
     * @param  int|string  $id
     * @param  array       $data  Solo le colonne che si desidera modificare.
     * @return int                Numero di righe interessate dall'operazione.
     */
    public function update(int|string $id, array $data): int
    {
        $setParts = [];
        $params = [':id' => $id];

        foreach ($data as $col => $val) {
            $placeholder = ':' . $col;
            $setParts[] = "$col = $placeholder";
            $params[$placeholder] = $this->serializeValue($val);
        }

        $sql = sprintf(
            'UPDATE %s SET %s WHERE %s = :id',
            $this->table,
            implode(', ', $setParts),
            $this->primaryKey
        );

        return $this->query($sql, $params)->rowCount();
    }

    /**
     * Elimina una riga tramite la chiave primaria (hard delete).
     * Per il comportamento di soft-delete, sovrascrivere nel modello concreto.
     *
     * @param  int|string  $id
     * @return int           Numero di righe interessate dall'operazione.
     */
    public function delete(int|string $id): int
    {
        $sql = sprintf('DELETE FROM %s WHERE %s = :id', $this->table, $this->primaryKey);
        return $this->query($sql, [':id' => $id])->rowCount();
    }

    /**
     * Conta il totale delle righe (facoltativamente con una clausola WHERE).
     *
     * @param  string  $where   es. "status = :status"
     * @param  array   $params  es. [':status' => 'published']
     * @return int
     */
    public function count(string $where = '', array $params = []): int
    {
        $whereClause = $where !== '' ? 'WHERE ' . $where : '';
        $sql = sprintf('SELECT COUNT(*) FROM %s %s', $this->table, $whereClause);
        return (int)$this->query($sql, $params)->fetchColumn();
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Helper per le Transazioni
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Esegue un callable all'interno di una transazione del database.
     * Esegue automaticamente il commit in caso di successo, e il rollback in caso di eccezione.
     *
     * Utilizzo:
     * $model->transaction(function () use ($data) {
     * $this->create($data['user']);
     * $this->create($data['profile']);
     * });
     *
     * @param  callable  $callback
     * @return mixed     Valore di ritorno del callable.
     * @throws Throwable Rilancia qualsiasi eccezione dopo il rollback.
     */
    public function transaction(callable $callback): mixed
    {
        $this->db->beginTransaction();
        try {
            $result = $callback();
            $this->db->commit();
            return $result;
        }
        catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Utilità
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Serializza un valore prima del binding.
     * Gli array/oggetti vengono codificati in JSON in modo da corrispondere alle colonne JSONB di PostgreSQL.
     *
     * @param  mixed  $value
     * @return mixed
     */
    protected function serializeValue(mixed $value): mixed
    {
        if (is_array($value) || (is_object($value) && !($value instanceof \Stringable))) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }

        return $value;
    }

    /**
     * Decodifica il valore di una colonna JSONB da una riga recuperata.
     * Chiamare esplicitamente nei modelli concreti durante la lettura dei campi JSONB.
     *
     * @param  string|null  $json  Stringa JSON grezza da PostgreSQL.
     * @return array
     */
    protected function decodeJson(?string $json): array
    {
        if ($json === null || $json === '') {
            return [];
        }

        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Sanitizza una stringa per l'utilizzo come URL slug.
     *
     * @param  string  $text
     * @return string
     */
    protected static function slugify(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
        $text = preg_replace('/[\s-]+/', '-', $text);
        return trim($text, '-');
    }
}