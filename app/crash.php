<?php
declare(strict_types=1);
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method Not Allowed');
}

$expectedPassword = getenv('CRASH_PASSWORD');
$providedPassword = $_POST['crash_password'] ?? '';
$submittedToken = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['csrf_token'] ?? '';

if (!is_string($expectedPassword) || $expectedPassword === '') {
    http_response_code(503);
    exit('Crash simulation is not configured.');
}

if (!is_string($submittedToken) || !is_string($sessionToken) ||
    $sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    http_response_code(403);
    exit('Invalid request token. Return to the dashboard and try again.');
}

if (!is_string($providedPassword) || !hash_equals($expectedPassword, $providedPassword)) {
    http_response_code(401);
    exit('Incorrect demo password. Return to the dashboard and try again.');
}

$crashFile = '/tmp/self-healing-cloud-crash.flag';
$written = file_put_contents($crashFile, "controlled_failure\n", LOCK_EX);

if ($written === false) {
    http_response_code(500);
    exit('Could not create the demo failure marker.');
}

error_log('[self-healing-cloud] Controlled demo failure triggered. Liveness endpoint will return HTTP 500.');
header('Location: index.php?crash=triggered', true, 303);
exit;
