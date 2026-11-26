<?php

declare(strict_types=1);

require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/TaskController.php';
require __DIR__ . '/../src/AuthController.php';

header('Content-Type: application/json; charset=utf-8');

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();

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

function requireAuth(PDO $db): array
{
    if (!isset($_SESSION['user_id'])) {
        respond(401, ['error' => 'Authentication required']);
    }
    $stmt = $db->prepare('SELECT id, email, role FROM users WHERE id = :id');
    $stmt->execute(['id' => $_SESSION['user_id']]);
    $user = $stmt->fetch();

    if ($user === false) {
        session_destroy();
        respond(401, ['error' => 'Authentication required']);
    }
    return ['id' => (int) $user['id'], 'email' => $user['email'], 'role' => $user['role']];
}

$method = $_SERVER['REQUEST_METHOD'];
$path   = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

try {
    $db   = Database::connection();
    $auth = new AuthController($db);

    if ($path === '/auth/register' || $path === '/auth/login') {
        if ($method !== 'POST') {
            respond(405, ['error' => 'Method not allowed'], ['Allow: POST']);
        }
        if ($path === '/auth/register') {
            [$status, $body] = $auth->register(jsonInput());
        } else {
            [$status, $body] = $auth->login(jsonInput());
            if ($status === 200) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $body['id'];
            }
        }
        respond($status, $body);
    }
    if ($path === '/auth/me') {
        if ($method !== 'GET') {
            respond(405, ['error' => 'Method not allowed'], ['Allow: GET']);
        }
        respond(200, requireAuth($db));
    }

    if ($path === '/auth/logout') {
        if ($method !== 'POST') {
            respond(405, ['error' => 'Method not allowed'], ['Allow: POST']);
        }
        $_SESSION = [];
        session_destroy();
        respond(204);
    }

    if ($path === '/tasks') {
        $tasks = new TaskController($db, requireAuth($db));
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
        $tasks = new TaskController($db, requireAuth($db));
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