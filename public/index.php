<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

function respond(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$path   = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

if ($path === '/tasks') {
    if (in_array($method, ['GET', 'POST'], true)) {
        respond(501, ['error' => 'Not implemented']);
    }
    respond(405, ['error' => 'Method not allowed']);
}

if (preg_match('#^/tasks/(\d+)$#', $path)) {
    if (in_array($method, ['PUT', 'DELETE'], true)) {
        respond(501, ['error' => 'Not implemented']);
    }
    respond(405, ['error' => 'Method not allowed']);
}

respond(404, ['error' => 'Not found']);