<?php
declare(strict_types=1);

/**
 * File: backend/controllers/StaticController.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * StaticController.php — Gestore delle Viste Statiche
 *
 * Controllore per le viste statiche del sito (termini, linee guide, informativa
 * sulla privacy)
 */
class StaticController
{
    public function terms(array $params = []): void
    {
        require __DIR__ . '/../../public/views/static/terms.php';
    }

    public function privacy(array $params = []): void
    {
        require __DIR__ . '/../../public/views/static/privacy.php';
    }

    public function guidelines(array $params = []): void
    {
        require __DIR__ . '/../../public/views/static/guidelines.php';
    }
}