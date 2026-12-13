<?php
declare(strict_types=1);

// Deployment health check. Only available from the command line or to a logged-in
// full administrator, never reveals credentials and never writes to the database.
require __DIR__ . '/src/bootstrap.php';

if (PHP_SAPI !== 'cli' && !is_admin()) {
    http_response_code(404);
    exit;
}

header('Content-Type: text/plain; charset=utf-8');
header('X-Robots-Tag: noindex');

$checks = [
    'PHP >= 8.1' => version_compare(PHP_VERSION, '8.1.0', '>='),
    'mysqli extension' => extension_loaded('mysqli'),
    'config/database.php present' => is_file(ROOT_PATH . '/config/database.php'),
    'app.css present' => is_file(ROOT_PATH . '/public/assets/css/app.css'),
    'app.js present' => is_file(ROOT_PATH . '/public/assets/js/app.js'),
];

try {
    $db = App\Core\Database::connection();
    $checks['database connection'] = true;
    foreach (['orat', 'perdoruesit', 'orders', 'order_items', 'rate_limits'] as $table) {
        $exists = $db->query("SHOW TABLES LIKE '" . $db->real_escape_string($table) . "'")->num_rows === 1;
        $checks["table {$table}"] = $exists;
    }
} catch (Throwable $exception) {
    log_exception($exception);
    $checks['database connection'] = false;
}

$failed = 0;
foreach ($checks as $label => $ok) {
    $failed += $ok ? 0 : 1;
    echo ($ok ? '[ok]   ' : '[FAIL] ') . $label . "\n";
}
echo $failed === 0 ? "\nStatus: ready\n" : "\nStatus: {$failed} check(s) failed\n";
