<?php
/**
 * diag_db.php — Geçici tanı uç noktası (teşhis sonrası kaldırılacak)
 */
error_reporting(E_ALL);
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$out = [
    'php'     => PHP_VERSION,
    'driver'  => extension_loaded('pdo_mysql') ? 'pdo_mysql VAR' : 'pdo_mysql YOK',
    'host'    => DB_HOST,
    'db'      => DB_NAME,
    'user'    => DB_USER,
    'sid_len' => strlen(session_id()),
];

$t0 = microtime(true);
try {
    $pdo = db();
    $out['connect_ms'] = round((microtime(true) - $t0) * 1000);
} catch (Throwable $e) {
    $out['connect_error'] = $e->getMessage();
    echo json_encode($out);
    exit;
}

// Test 1: SELECT
try {
    $n = (int)$pdo->query("SELECT COUNT(*) FROM tapu_visitors")->fetchColumn();
    $out['visitor_count'] = $n;
} catch (Throwable $e) {
    $out['select_error'] = $e->getMessage();
}

// Test 2: get_or_create_log tam yolu
try {
    $lid = get_or_create_log();
    $out['get_or_create_log'] = $lid;
    if ($lid) {
        update_log($lid, ['tc' => '11111111110', 'ad' => 'DIAGTEST', 'soyad' => 'DIAGSOYAD', 'aciklama' => 'diag'])
            ? $out['update_log'] = 'ok'
            : $out['update_log'] = 'false-dondu';
    }
} catch (Throwable $e) {
    $out['log_path_error'] = $e->getMessage();
}

echo json_encode($out);
