<?php

namespace AdmidioPlugin\Finance\Http;

/**
 * JSON success and error responses for fee and payment forms.
 * JSON-Erfolgs- und Fehlerantworten der Beitrags- und Zahlungsformulare.
 */
final class JsonResponseHeaders
{
    public static function applyForMode(string $mode): void
    {
        if (in_array($mode, array('fee_save', 'payment_save'), true)) {
            header('Content-Type: application/json; charset=utf-8');
            header('X-Content-Type-Options: nosniff');
        }
    }
}
