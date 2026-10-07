<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

requireAdmin();

$allowedStatuses = ['novo', 'em_analise', 'respondido', 'fechado', 'cancelado'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $statement = db()->query(
        'SELECT id, name, email, phone, service, event_date, event_time, address,
            event_type, guest_count, details, status,
            DATE_FORMAT(created_at, "%d/%m/%Y %H:%i") AS created_at
        FROM quote_requests
        ORDER BY created_at DESC'
    );

    respond(['quotes' => $statement->fetchAll()]);
}

if ($_SERVER['REQUEST_METHOD'] === 'PATCH') {
    $data = readJsonBody();
    $id = (int)($data['id'] ?? 0);
    $status = trim((string)($data['status'] ?? ''));

    if ($id <= 0 || !in_array($status, $allowedStatuses, true)) {
        respond(['error' => 'Dados inválidos para atualização.'], 422);
    }

    $statement = db()->prepare('UPDATE quote_requests SET status = ? WHERE id = ?');
    $statement->execute([$status, $id]);

    $select = db()->prepare(
        'SELECT id, name, email, phone, service, event_date, event_time, address,
            event_type, guest_count, details, status,
            DATE_FORMAT(created_at, "%d/%m/%Y %H:%i") AS created_at
        FROM quote_requests
        WHERE id = ?'
    );
    $select->execute([$id]);
    $quote = $select->fetch();

    if (!$quote) {
        respond(['error' => 'Orçamento não encontrado.'], 404);
    }

    respond(['quote' => $quote]);
}

respond(['error' => 'Método não permitido.'], 405);
