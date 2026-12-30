<?php
/**
 ***********************************************************************************************
 * Loads the classes of the plugin for tests that run without the plugin loader
 *
 * @copyright 2026 Fritze1974
 * @see https://github.com/Admidio-Community/admidio-finance
 * @license https://www.gnu.org/licenses/gpl-2.0.html GNU General Public License v2.0 only
 ***********************************************************************************************
 */

spl_autoload_register(static function (string $class): void {
    $prefix = 'AdmidioPlugin\\Finance\\';
    if (str_starts_with($class, $prefix) && !str_starts_with($class, $prefix . 'Tests\\')) {
        $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    }
});
