<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$crashFile = '/tmp/self-healing-cloud-crash.flag';

if (file_exists($crashFile)) {
    http_response_code(500);
    error_log('[self-healing-cloud] Liveness check failed: controlled demo failure marker is present.');
    echo json_encode([
        'status' => 'unhealthy',
        'reason' => 'controlled_demo_failure',
        'message' => 'The demo failure is active. Kubernetes should restart this container.'
    ], JSON_PRETTY_PRINT);
    exit;
}

http_response_code(200);
echo json_encode([
    'status' => 'healthy',
    'service' => 'self-healing-cloud-php-app'
], JSON_PRETTY_PRINT);
