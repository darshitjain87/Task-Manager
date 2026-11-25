<?php

declare(strict_types=1);

require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/TaskController.php';

header('Content-Type: application/json; charset=utf-8');

function respond(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function jsonInput(): array
{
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

    if ($path === '/tasks') {
        if ($method === 'GET') {
            [$status, $body] = $tasks->list($_GET);
            respond($status, $body);
        }
        if ($method === 'POST') {
            [$status, $body] = $tasks->create(jsonInput());
            respond($status, $body);
        }
        respond(405, ['error' => 'Method not allowed']);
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
        respond(405, ['error' => 'Method not allowed']);
    }

    respond(404, ['error' => 'Not found']);
} catch (Throwable $e) {
    error_log($e->getMessage());
    respond(500, ['error' => 'Server error']);
}