<?php
declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

$pdo = db();
$currentUser = requireAuth($pdo, ['admin']);
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? requireIntId($_GET['id']) : null;

if ($method === 'GET' && $id === null) {
    $stmt = $pdo->query(
        'SELECT s.id, s.user_id, u.name AS owner_name, s.title, s.description, s.level, s.availability, s.created_at
         FROM skills s
         JOIN users u ON u.id = s.user_id
         ORDER BY s.id DESC'
    );
    respond(200, $stmt->fetchAll());
}

if ($method === 'GET' && $id !== null) {
    $skill = fetchSkill($pdo, $id);
    if (!$skill) {
        respond(404, ['error' => 'Skill not found']);
    }
    respond(200, $skill);
}

if ($method === 'POST') {
    $data = jsonBody();
    if (empty($data['title']) || empty($data['user_id'])) {
        respond(422, ['error' => 'Title and user_id are required']);
    }

    $ownerId = requireIntId($data['user_id'], 'user_id');
    if (!fetchUser($pdo, $ownerId)) {
        respond(404, ['error' => 'Owner user not found']);
    }

    $level = $data['level'] ?? 'beginner';
    validateLevel($level);

    $stmt = $pdo->prepare(
        'INSERT INTO skills (user_id, title, description, level, availability)
         VALUES (:user_id, :title, :description, :level, :availability)'
    );
    $stmt->execute([
        ':user_id' => $ownerId,
        ':title' => trim((string)$data['title']),
        ':description' => $data['description'] ?? null,
        ':level' => $level,
        ':availability' => $data['availability'] ?? null,
    ]);

    $newId = (int)$pdo->lastInsertId();
    respond(201, fetchSkill($pdo, $newId));
}

if ($method === 'PUT' && $id !== null) {
    if (!fetchSkill($pdo, $id)) {
        respond(404, ['error' => 'Skill not found']);
    }

    $data = jsonBody();
    $fields = [];
    $params = [':id' => $id];

    if (array_key_exists('user_id', $data)) {
        $ownerId = requireIntId($data['user_id'], 'user_id');
        if (!fetchUser($pdo, $ownerId)) {
            respond(404, ['error' => 'Owner user not found']);
        }
        $fields[] = 'user_id = :user_id';
        $params[':user_id'] = $ownerId;
    }

    foreach (['title', 'description', 'availability'] as $field) {
        if (array_key_exists($field, $data)) {
            $fields[] = "$field = :$field";
            $params[":$field"] = $data[$field];
        }
    }

    if (array_key_exists('level', $data)) {
        validateLevel($data['level']);
        $fields[] = 'level = :level';
        $params[':level'] = $data['level'];
    }

    if (empty($fields)) {
        respond(400, ['error' => 'No fields to update']);
    }

    $sql = 'UPDATE skills SET ' . implode(', ', $fields) . ' WHERE id = :id';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    respond(200, fetchSkill($pdo, $id));
}

if ($method === 'DELETE' && $id !== null) {
    $stmt = $pdo->prepare('DELETE FROM skills WHERE id = :id');
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() === 0) {
        respond(404, ['error' => 'Skill not found']);
    }

    respond(204, ['message' => 'Deleted']);
}

notAllowed();
