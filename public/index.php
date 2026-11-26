<?php

declare(strict_types=1);

require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/TaskController.php';
require __DIR__ . '/../src/AuthController.php';

header('Content-Type: application/json; charset=utf-8');

function respond(int $status, array $data = [], array $headers = []): void
{
    http_response_code($status);
    foreach ($headers as $header) {
        header($header);
    }
    if ($status !== 204) {
        echo json_encode($data);
    }
    exit;
}

function jsonInput(): array
{
    $type = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($type, 'application/json') !== 0) {
        respond(415, ['error' => 'Content-Type must be application/json']);
    }

    $data = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($data)) {
        respond(400, ['error' => 'Invalid JSON body']);
    }
    return $data;
}

$method = $_SERVER['REQUEST_METHOD'];
$path   = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

try {
    $tasks = new TaskController(Database::connection());

    $auth = new AuthController(Database::connection());

    if ($path === '/auth/register' || $path === '/auth/login') {
        if ($method !== 'POST') {
            respond(405, ['error' => 'Method not allowed'], ['Allow: POST']);
        }
        [$status, $body] = $path === '/auth/register'
            ? $auth->register(jsonInput())
            : $auth->login(jsonInput());
        respond($status, $body);
    }

    if ($path === '/tasks') {
        if ($method === 'GET') {
            [$status, $body] = $tasks->list($_GET);
            respond($status, $body);
        }
        if ($method === 'POST') {
            [$status, $body] = $tasks->create(jsonInput());
            respond($status, $body, $status === 201 ? ['Location: /tasks/' . $body['id']] : []);
        }
        respond(405, ['error' => 'Method not allowed'], ['Allow: GET, POST']);
    }

    if (preg_match('#^/tasks/(\d+)$#', $path, $m)) {
        $id = (int) $m[1];
        if ($method === 'PUT') {
            [$status, $body] = $tasks->update($id, jsonInput());
            respond($status, $body);
        }
        if ($method === 'DELETE') {
            [$status, $body] = $tasks->delete($id);
            respond($status, $body);
        }
        respond(405, ['error' => 'Method not allowed'], ['Allow: PUT, DELETE']);
    }

    respond(404, ['error' => 'Not found']);
} catch (Throwable $e) {
    error_log($e->getMessage());
    respond(500, ['error' => 'Server error']);
}