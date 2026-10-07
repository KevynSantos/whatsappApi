<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['error' => 'Método não permitido.'], 405);
}

$data = readJsonBody();
$email = requiredString($data, 'email', 'o email');
$password = requiredString($data, 'password', 'a senha');

$statement = db()->prepare('SELECT id, name, email, password_hash FROM admins WHERE email = ? LIMIT 1');
$statement->execute([$email]);
$admin = $statement->fetch();

if (!$admin || !isValidPassword($password, $admin['password_hash'])) {
    respond(['error' => 'Email ou senha inválidos.'], 401);
}

session_regenerate_id(true);
$_SESSION['admin_id'] = (int)$admin['id'];

respond([
    'admin' => [
        'id' => (int)$admin['id'],
        'name' => $admin['name'],
        'email' => $admin['email'],
    ],
]);

function isValidPassword(string $password, string $storedHash): bool
{
    if (strpos($storedHash, 'sha256:') === 0) {
        $hash = substr($storedHash, 7);

        return hash_equals($hash, hash('sha256', $password));
    }

    return password_verify($password, $storedHash);
}
