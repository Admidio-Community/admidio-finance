<?php
// EN: Analysis-only equivalents of Admidio's runtime constants; no application or database bootstrap.
// DE: Ausschließlich Analyse-Entsprechungen der Admidio-Laufzeitkonstanten; kein Anwendungs- oder Datenbankstart.
define('DATE_NOW', date('Y-m-d'));
define('DATETIME_NOW', date('Y-m-d H:i:s'));
define('TABLE_PREFIX', 'adm');
define('ADMIDIO_URL', 'http://localhost');
define('ADMIDIO_PATH', dirname(__DIR__, 3));
