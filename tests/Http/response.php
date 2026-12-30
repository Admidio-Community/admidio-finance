<?php

use AdmidioPlugin\Finance\Http\JsonResponseHeaders;

require_once dirname(__DIR__) . '/autoload.php';

// EN: Exercise the real header helper without a database or session.
// DE: Den tatsächlichen Header-Helfer ohne Datenbank oder Sitzung prüfen.
$mode = is_string($_GET['mode'] ?? null) ? $_GET['mode'] : '';
JsonResponseHeaders::applyForMode($mode);

if (in_array($mode, array('fee_save', 'payment_save'), true)) {
    if (isset($_GET['error'])) {
        echo json_encode(array('status' => 'error', 'message' => 'Test error'));
    } else {
        echo json_encode(array('status' => 'success', 'url' => '/finance?mode=fees&year=2026'));
    }
} else {
    echo '<!doctype html><title>Non-JSON response</title>';
}
