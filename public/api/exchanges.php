<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$pdo = db();
$currentUser = requireAuth($pdo);
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? requireIntId($_GET['id']) : null;

if ($method === 'GET' && $id === null) {
    $stmt = $pdo->query(
        'SELECT e.id, e.requester_id, req.name AS requester_name,
                e.skill_id, s.title AS skill_title, s.user_id AS owner_id, owner.name AS owner_name,
                req_sk.skills AS requester_skills,
                e.message, e.owner_reply, e.status, e.created_at
         FROM exchanges e
         JOIN users req ON req.id = e.requester_id
         JOIN skills s ON s.id = e.skill_id
         JOIN users owner ON owner.id = s.user_id
         LEFT JOIN (
            SELECT user_id, GROUP_CONCAT(title ORDER BY title SEPARATOR "||") AS skills
            FROM skills
            GROUP BY user_id
         ) AS req_sk ON req_sk.user_id = req.id
         ORDER BY e.id DESC'
    );
    $exchanges = $stmt->fetchAll();
    $events = fetchExchangeEvents($pdo, array_column($exchanges, 'id'));
    foreach ($exchanges as &$exchange) {
        $exchange['events'] = $events[$exchange['id']] ?? [];
    }
    unset($exchange);
    respond(200, $exchanges);
}

if ($method === 'GET' && $id !== null) {
    $exchange = fetchExchange($pdo, $id);
    if (!$exchange) {
        respond(404, ['error' => 'Exchange not found']);
    }
    respond(200, $exchange);
}

if ($method === 'POST') {
    $data = jsonBody();
    if (empty($data['requester_id']) || empty($data['skill_id'])) {
        respond(422, ['error' => 'requester_id and skill_id are required']);
    }

    $requesterId = requireIntId($data['requester_id'], 'requester_id');
    $skillId = requireIntId($data['skill_id'], 'skill_id');

    if (!fetchUser($pdo, $requesterId)) {
        respond(404, ['error' => 'Requester user not found']);
    }
    if ($requesterId !== $currentUser['id'] && ($currentUser['role'] ?? 'user') !== 'admin') {
        respond(403, ['error' => 'Forbidden']);
    }
    if (!fetchSkill($pdo, $skillId)) {
        respond(404, ['error' => 'Skill not found']);
    }

    $rawMessage = isset($data['message']) ? trim((string)$data['message']) : '';
    $message = $rawMessage === '' ? null : $rawMessage;

    $status = $data['status'] ?? 'pending';
    validateStatus($status);

    $stmt = $pdo->prepare(
        'INSERT INTO exchanges (requester_id, skill_id, message, owner_reply, status)
         VALUES (:requester_id, :skill_id, :message, :owner_reply, :status)'
    );
    $stmt->execute([
        ':requester_id' => $requesterId,
        ':skill_id' => $skillId,
        ':message' => $message,
        ':owner_reply' => null,
        ':status' => $status,
    ]);

    $newId = (int)$pdo->lastInsertId();
    logExchangeEvent($pdo, $newId, $requesterId, 'request', $message);
    if ($status !== 'pending') {
        logExchangeEvent($pdo, $newId, $requesterId, 'status', null, $status);
    }
    respond(201, fetchExchange($pdo, $newId));
}

if ($method === 'PUT' && $id !== null) {
    $existing = fetchExchange($pdo, $id);
    if (!$existing) {
        respond(404, ['error' => 'Exchange not found']);
    }
    $canEdit = ($currentUser['role'] ?? 'user') === 'admin'
        || $existing['requester_id'] === $currentUser['id']
        || ($existing['owner_id'] ?? 0) === $currentUser['id'];
    if (!$canEdit) {
        respond(403, ['error' => 'Forbidden']);
    }

    $data = jsonBody();
    $fields = [];
    $params = [':id' => $id];
    $newStatus = null;
    $newMessage = null;
    $newReply = null;

    if (array_key_exists('requester_id', $data)) {
        $requesterId = requireIntId($data['requester_id'], 'requester_id');
        if (!fetchUser($pdo, $requesterId)) {
            respond(404, ['error' => 'Requester user not found']);
        }
        $fields[] = 'requester_id = :requester_id';
        $params[':requester_id'] = $requesterId;
    }

    if (array_key_exists('skill_id', $data)) {
        $skillId = requireIntId($data['skill_id'], 'skill_id');
        if (!fetchSkill($pdo, $skillId)) {
            respond(404, ['error' => 'Skill not found']);
        }
        $fields[] = 'skill_id = :skill_id';
        $params[':skill_id'] = $skillId;
    }

    if (array_key_exists('message', $data)) {
        $isRequester = $existing['requester_id'] === $currentUser['id'];
        $isAdmin = ($currentUser['role'] ?? 'user') === 'admin';
        if (!$isRequester && !$isAdmin) {
            respond(403, ['error' => 'Only requester or admin can edit the message']);
        }
        $newMessage = trim((string)$data['message']);
        $fields[] = 'message = :message';
        $params[':message'] = $newMessage === '' ? null : $newMessage;
    }

    if (array_key_exists('owner_reply', $data)) {
        $isOwner = ($existing['owner_id'] ?? 0) === $currentUser['id'];
        $isAdmin = ($currentUser['role'] ?? 'user') === 'admin';
        if (!$isOwner && !$isAdmin) {
            respond(403, ['error' => 'Only owner or admin can edit the reply']);
        }
        $newReply = trim((string)$data['owner_reply']);
        $fields[] = 'owner_reply = :owner_reply';
        $params[':owner_reply'] = $newReply === '' ? null : $newReply;
    }

    if (array_key_exists('status', $data)) {
        validateStatus($data['status']);
        $fields[] = 'status = :status';
        $params[':status'] = $data['status'];
        $newStatus = $data['status'];
    }

    if (empty($fields)) {
        respond(400, ['error' => 'No fields to update']);
    }

    $sql = 'UPDATE exchanges SET ' . implode(', ', $fields) . ' WHERE id = :id';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    if ($newMessage !== null && $newMessage !== '') {
        $kind = $existing['requester_id'] === $currentUser['id'] ? 'request' : 'note';
        logExchangeEvent($pdo, $id, $currentUser['id'], $kind, $newMessage);
    }
    if ($newReply !== null && $newReply !== '') {
        $kind = ($existing['owner_id'] ?? 0) === $currentUser['id'] ? 'reply' : 'note';
        logExchangeEvent($pdo, $id, $currentUser['id'], $kind, $newReply);
    }
    if ($newStatus !== null && $newStatus !== $existing['status']) {
        logExchangeEvent($pdo, $id, $currentUser['id'], 'status', null, $newStatus);
    }

    respond(200, fetchExchange($pdo, $id));
}

if ($method === 'DELETE' && $id !== null) {
    $existing = fetchExchange($pdo, $id);
    if (!$existing) {
        respond(404, ['error' => 'Exchange not found']);
    }
    $canDelete = ($currentUser['role'] ?? 'user') === 'admin'
        || $existing['requester_id'] === $currentUser['id']
        || ($existing['owner_id'] ?? 0) === $currentUser['id'];
    if (!$canDelete) {
        respond(403, ['error' => 'Forbidden']);
    }

    $stmt = $pdo->prepare('DELETE FROM exchanges WHERE id = :id');
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() === 0) {
        respond(404, ['error' => 'Exchange not found']);
    }

    respond(204, ['message' => 'Deleted']);
}

notAllowed();
