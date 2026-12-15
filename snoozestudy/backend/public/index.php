<?php

// Bootstrap Lumen first so values from the backend .env file are available.
$app = require __DIR__.'/../bootstrap/app.php';

// Allow the Angular development server from localhost or 127.0.0.1.
// FRONTEND_ORIGIN can contain additional comma-separated origins when needed.
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$configuredOrigins = $_ENV['FRONTEND_ORIGIN'] ?? $_SERVER['FRONTEND_ORIGIN'] ?? 'http://localhost:4200';
$allowedOrigins = array_filter(array_map('trim', explode(',', $configuredOrigins)));
$allowedOrigins = array_unique(array_merge(
    $allowedOrigins,
    ['http://localhost:4200', 'http://127.0.0.1:4200']
));

if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: '.$origin);
    header('Vary: Origin');
}
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Max-Age: 86400');
header('Content-Type: application/json; charset=utf-8');

// Browsers send this preflight request before cross-origin JSON requests.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$app->run();
