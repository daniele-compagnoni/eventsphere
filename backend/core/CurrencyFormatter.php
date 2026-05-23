<?php

/**
 * File: backend/core/CurrencyFormatter.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * CurrencyFormatter.php — Servizio per la conversione e formattazione delle valute
 */

declare(strict_types=1);

class CurrencyFormatter {

    public static function getRates(): array {
        // Tassi di conversione standard medi hardcoded rispetto all'EUR
        return [
            'EUR' => 1.0,
            'USD' => 1.08,
            'GBP' => 0.85,
            'JPY' => 160.5,
            'AUD' => 1.65
        ];
    }

    // Ottieni la preferenza di valuta impostata dall'utente
    public static function getUserCurrency(?string $override = null): string {
        $currency = 'EUR';
        if ($override !== null) {
            return $override;
        }
        if (class_exists('Auth') && Auth::check()) {
            $user = Auth::user();
            if (isset($user['preferences']) && is_string($user['preferences'])) {
                $prefs = json_decode($user['preferences'], true);
                if (is_array($prefs) && isset($prefs['currency'])) {
                    $currency = $prefs['currency'];
                }
            }
        }
        return strtoupper($currency);
    }

    // Conversione della valuta secondo tasso attuale (API) || tasso default
    public static function convert(float $amount, string $sourceCurrency = 'EUR', ?string $targetCurrencyOverride = null): float {
        $target = self::getUserCurrency($targetCurrencyOverride);
        if ($sourceCurrency === $target) return $amount;

        $rates = self::getRates();
        $sourceRate = $rates[strtoupper($sourceCurrency)] ?? 1.0;
        $targetRate = $rates[$target] ?? 1.0;

        $amountInEur = $amount / $sourceRate;
        return $amountInEur * $targetRate;
    }

    // Convertitore da valuta a relativo simbolo
    public static function symbol(?string $currencyOverride = null): string {
        $currency = self::getUserCurrency($currencyOverride);
        $symbols = [
            'EUR' => '€',
            'USD' => '$',
            'GBP' => '£',
            'JPY' => '¥',
            'AUD' => 'A$'
        ];
        return $symbols[$currency] ?? ($currency . ' ');
    }

    public static function format(float $amount, string $sourceCurrency = 'EUR', ?string $targetCurrencyOverride = null): string {
        $converted = self::convert($amount, $sourceCurrency, $targetCurrencyOverride);

        $target = self::getUserCurrency($targetCurrencyOverride);

        // Lo JPY non utilizza sottounità decimali
        $decimals = ($target === 'JPY') ? 0 : 2;

        return self::symbol($targetCurrencyOverride) . number_format($converted, $decimals);
    }

    public static function formatOriginal(float $amount, string $currency): string {
        $decimals = (strtoupper($currency) === 'JPY') ? 0 : 2;

        $symbols = [
            'EUR' => '€',
            'USD' => '$',
            'GBP' => '£',
            'JPY' => '¥',
            'AUD' => 'A$'
        ];
        $sym = $symbols[strtoupper($currency)] ?? (strtoupper($currency) . ' ');

        return $sym . number_format($amount, $decimals);
    }
}
