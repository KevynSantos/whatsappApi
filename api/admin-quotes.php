<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

requireAdmin();

$allowedStatuses = ['novo', 'em_analise', 'respondido', 'fechado', 'cancelado'];

function selectQuoteSql(string $suffix = ''): string
{
    return 'SELECT id, name, email, phone, address,
            event_type, guest_count, details, status,
            DATE_FORMAT(created_at, "%Y-%m-%d") AS created_date,
            DATE_FORMAT(created_at, "%d/%m/%Y %H:%i") AS created_at
        FROM quote_requests ' . $suffix;
}

function fetchQuote(int $id): ?array
{
    $select = db()->prepare(selectQuoteSql('WHERE id = ? AND deleted_at IS NULL'));
    $select->execute([$id]);
    $quote = $select->fetch();

    return $quote ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $statement = db()->query(selectQuoteSql('WHERE deleted_at IS NULL ORDER BY created_at DESC'));

    respond(['quotes' => $statement->fetchAll()]);
}

if ($_SERVER['REQUEST_METHOD'] === 'PATCH') {
    $data = readJsonBody();
    $id = (int)($data['id'] ?? 0);
    $status = trim((string)($data['status'] ?? ''));

    if ($id <= 0 || !in_array($status, $allowedStatuses, true)) {
        respond(['error' => 'Dados inválidos para atualização.'], 422);
    }

    $statement = db()->prepare('UPDATE quote_requests SET status = ? WHERE id = ? AND deleted_at IS NULL');
    $statement->execute([$status, $id]);

    $quote = fetchQuote($id);

    if (!$quote) {
        respond(['error' => 'Orçamento não encontrado.'], 404);
    }

    respond(['quote' => $quote]);
}

if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $data = readJsonBody();
    $id = (int)($data['id'] ?? 0);

    if ($id <= 0) {
        respond(['error' => 'Orçamento inválido para edição.'], 422);
    }

    $name = requiredString($data, 'name', 'o nome');
    $email = requiredString($data, 'email', 'o email');
    $phone = requiredString($data, 'phone', 'o telefone');
    $address = requiredString($data, 'address', 'o endereço');
    $status = trim((string)($data['status'] ?? ''));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        respond(['error' => 'Informe um email válido.'], 422);
    }

    if (!in_array($status, $allowedStatuses, true)) {
        respond(['error' => 'Selecione um status válido.'], 422);
    }

    $eventType = trim((string)($data['eventType'] ?? ''));
    $guestCount = trim((string)($data['guestCount'] ?? ''));
    $details = trim((string)($data['details'] ?? ''));
    $guestCountValue = $guestCount === '' ? null : max(0, (int)$guestCount);

    $statement = db()->prepare(
        'UPDATE quote_requests
         SET name = ?, email = ?, phone = ?, address = ?, event_type = ?,
             guest_count = ?, details = ?, status = ?
         WHERE id = ? AND deleted_at IS NULL'
    );

    $statement->execute([
        $name,
        $email,
        $phone,
        $address,
        $eventType !== '' ? $eventType : null,
        $guestCountValue,
        $details !== '' ? $details : null,
        $status,
        $id,
    ]);

    $quote = fetchQuote($id);

    if (!$quote) {
        respond(['error' => 'Orçamento não encontrado.'], 404);
    }

    respond(['quote' => $quote]);
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $data = readJsonBody();
    $id = (int)($data['id'] ?? 0);

    if ($id <= 0) {
        respond(['error' => 'Orçamento inválido para remoção.'], 422);
    }

    $statement = db()->prepare('UPDATE quote_requests SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL');
    $statement->execute([$id]);

    if ($statement->rowCount() === 0) {
        respond(['error' => 'Orçamento não encontrado.'], 404);
    }

    respond(['message' => 'Orçamento removido.']);
}

respond(['error' => 'Método não permitido.'], 405);
