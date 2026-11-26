<?php
// Installation self-check. Works only when APP_ENV=local. Delete this file on a real server.
require __DIR__ . '/config/config.php';
if (APP_ENV !== 'local') { http_response_code(404); exit('Not found.'); }
function line($ok, $label, $help = '') { $icon = $ok ? '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#34d399" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" role="img" aria-label="Passed"><path d="m5 12 4 4L19 6"/></svg>' : '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#fda4af" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" role="img" aria-label="Needs attention"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg>'; echo '<tr><td>' . $icon . '</td><td>' . htmlspecialchars($label) . '</td><td>' . ($ok ? '' : htmlspecialchars($help)) . '</td></tr>'; }
echo '<!DOCTYPE html><meta charset="utf-8"><title>CURA check</title><body style="font-family:Segoe UI,Arial;max-width:820px;margin:30px auto"><h2>CURA installation check</h2><table cellpadding="8" border="1" style="border-collapse:collapse;width:100%">';
line(version_compare(PHP_VERSION, '8.2.0', '>='), 'PHP version ' . PHP_VERSION . ' (8.2+ needed)', 'Install PHP 8.2 or newer in XAMPP.');
line(extension_loaded('pdo_mysql'), 'PDO MySQL extension', 'Enable extension=pdo_mysql in php.ini');
line(extension_loaded('mbstring'), 'mbstring extension', 'Enable extension=mbstring in php.ini');
line(extension_loaded('curl'), 'cURL extension (needed for real SMS)', 'Enable extension=curl in php.ini');
line(is_file(CURA_ROOT . '/.env'), '.env file found', 'Copy .env.example to .env');
line(is_writable(CURA_ROOT . '/storage'), 'storage/ folder writable', 'Make the storage folder writable.');
$db = false; $tables = false;
try {
    $pdo = new PDO('mysql:host=' . env('DB_HOST', '127.0.0.1') . ';port=' . env('DB_PORT', '3306') . ';dbname=' . env('DB_NAME', 'cura') . ';charset=utf8mb4', env('DB_USER', 'root'), env('DB_PASS', ''));
    $db = true;
    $tables = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('users','patients','appointments','visits','consultations','medicines')")->fetchColumn() === 6;
} catch (Throwable $e) {}
line($db, 'Database connection (' . env('DB_NAME', 'cura') . ')', 'Start MySQL in XAMPP, create/import the "cura" database and check DB_ values in .env');
line($tables, 'Database tables imported', 'Import database/cura.sql in phpMyAdmin.');
echo '</table><p>SMS driver: <b>' . htmlspecialchars((string) env('SMS_DRIVER', 'none')) . '</b> &middot; Environment: <b>' . APP_ENV . '</b></p><p><a href="' . BASE_PATH . '/setup.php">Next: create the first Super Admin</a></p></body>';
