<?php

declare(strict_types=1);

$configPath = __DIR__ . '/config.php';
$exampleConfigPath = __DIR__ . '/config.example.php';
$config = require file_exists($configPath) ? $configPath : $exampleConfigPath;

session_name($config['app']['session_name'] ?? 'BLISS_ADMIN');
session_start();

$allowedOrigin = $config['app']['allowed_origin'] ?? '';
if ($allowedOrigin !== '') {
    header('Access-Control-Allow-Origin: ' . $allowedOrigin);
    header('Access-Control-Allow-Credentials: true');
}

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: GET, POST, PATCH, PUT, DELETE, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function respond(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function readJsonBody(): array
{
    $rawBody = file_get_contents('php://input');
    $data = json_decode($rawBody ?: '{}', true);

    if (!is_array($data)) {
        respond(['error' => 'JSON inválido.'], 400);
    }

    return $data;
}

function requiredString(array $data, string $key, string $label): string
{
    $value = trim((string)($data[$key] ?? ''));

    if ($value === '') {
        respond(['error' => "Informe {$label}."], 422);
    }

    return $value;
}

function db(): PDO
{
    global $config;

    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $db = $config['database'];
    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        $db['host'],
        $db['name'],
        $db['charset'] ?? 'utf8mb4'
    );

    $pdo = new PDO($dsn, $db['user'], $db['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    return $pdo;
}

function currentAdmin(): ?array
{
    if (empty($_SESSION['admin_id'])) {
        return null;
    }

    $statement = db()->prepare('SELECT id, name, email FROM admins WHERE id = ? LIMIT 1');
    $statement->execute([$_SESSION['admin_id']]);
    $admin = $statement->fetch();

    return $admin ?: null;
}

function requireAdmin(): array
{
    $admin = currentAdmin();

    if (!$admin) {
        respond(['error' => 'Acesso não autorizado.'], 401);
    }

    return $admin;
}
