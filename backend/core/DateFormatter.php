<?php

/**
 * File: backend/core/DateFormatter.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * DateFormatter.php — Utility per la formattazione delle date in base alle preferenze dell'utente.
 */

declare(strict_types=1);

require_once __DIR__ . '/Auth.php';

class DateFormatter
{
    /**
     * Formatta una determinata data in base a:
     * - preferenze di fuso orario dell'utente
     * - preferenze di formato data dell'utente
     * 
     * I valori predefiniti sono UTC e Y-m-d H:i.
     */
    public static function format(?string $isoDate): string
    {
        if (empty($isoDate)) {
            return '';
        }

        $user = Auth::user();
        $prefs = [];
        if ($user) {
            $prefs = json_decode($user['preferences'] ?? '{}', true) ?: [];
        }

        $tzStr     = $prefs['timezone'] ?? 'UTC';
        $formatStr = $prefs['date_format'] ?? 'Y-m-d H:i';

        try {
            $date = new \DateTime($isoDate);
            $date->setTimezone(new \DateTimeZone($tzStr));
            return $date->format($formatStr);
        } catch (\Exception $e) {
            // Ripiega sulla stringa grezza in caso di fallimento dell'analisi (parsing)
            return $isoDate;
        }
    }
}