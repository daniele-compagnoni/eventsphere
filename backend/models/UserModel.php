<?php

/**
 * File: backend/models/UserModel.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * UserModel.php — Modello concreto per la tabella `users`
 *
 * Estende BaseModel e aggiunge query specifiche per l'utente:
 * - findByEmail()      utilizzato da AuthController per l'accesso
 * - createUser()       utilizzato da AuthController per la registrazione
 * - verifyPassword()   verifica dell'hash bcrypt
 * - updateLastLogin()  (tracciamento opzionale degli accessi)
 */

declare(strict_types = 1)
;

require_once __DIR__ . '/BaseModel.php';

class UserModel extends BaseModel
{
    protected string $table = 'users';
    protected string $primaryKey = 'id';

    // ─────────────────────────────────────────────────────────────────────────
    //  Interrogazioni (Query)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Trova un utente tramite il suo indirizzo email (senza distinzione tra maiuscole e minuscole).
     */
    public function findByEmail(string $email): ?array
    {
        $sql = 'SELECT * FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1';
        $row = $this->query($sql, [':email' => $email])->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * Trova un utente tramite UUID (utilizzato per il ripristino della password, la ricerca del profilo).
     */
    public function findByUuid(string $uuid): ?array
    {
        return $this->findBy('uuid', $uuid);
    }

    /**
     * Crea un nuovo account utente.
     *
     * @param  string  $email
     * @param  string  $plainPassword   Password in chiaro — viene sottoposta ad hashing qui prima dell'archiviazione.
     * @param  string  $role            'customer' | 'business' | 'admin'
     * @param  string  $firstName
     * @param  string  $lastName
     * @param  array   $extra           Campi extra opzionali (company_name, vat_number, …)
     *
     * @return int           Il nuovo ID utente.
     * @throws PDOException  Se l'email esiste già.
     */
    public function createUser(
        string $email,
        string $plainPassword,
        string $role,
        string $firstName,
        string $lastName,
        array $extra = []
        ): int
    {
        $data = array_merge([
            'email' => strtolower(trim($email)),
            'password_hash' => password_hash($plainPassword, PASSWORD_BCRYPT, ['cost' => 12]),
            'role' => $role,
            'first_name' => trim($firstName),
            'last_name' => trim($lastName),
        ], $extra);

        return $this->create($data);
    }

    /**
     * Verifica una password in chiaro confrontandola con l'hash bcrypt memorizzato.
     *
     * @param  string  $plain   La password inviata nel modulo.
     * @param  string  $hash    L'hash della password (password_hash) memorizzato nel DB.
     */
    public function verifyPassword(string $plain, string $hash): bool
    {
        return password_verify($plain, $hash);
    }

    /**
     * Verifica se un'email è già stata registrata.
     */
    public function emailExists(string $email): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE LOWER(email) = LOWER(:email)';
        return (int)$this->query($sql, [':email' => $email])->fetchColumn() > 0;
    }

    /**
     * Attiva l'email di un utente (chiamato da un link di verifica email).
     */
    public function verifyEmail(int $userId): void
    {
        $this->update($userId, ['email_verified' => true]);
    }

    /**
     * Restituisce tutti gli utenti di un determinato ruolo, ordinati per data di creazione.
     *
     * @return array[]
     */
    public function findAllByRole(string $role): array
    {
        $sql = 'SELECT id, uuid, email, role, first_name, last_name, is_active, created_at
                FROM users WHERE role = :role ORDER BY created_at DESC';
        return $this->query($sql, [':role' => $role])->fetchAll();
    }

    /**
     * Alterna lo stato di attivazione di un utente (azione per Amministratori).
     */
    public function setActive(int $userId, bool $active): void
    {
        $this->update($userId, ['is_active' => $active]);
    }
}