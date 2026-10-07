<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    respond(['error' => 'Método não permitido.'], 405);
}

$admin = requireAdmin();
respond(['admin' => $admin]);
