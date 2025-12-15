<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$pdo = db();
$currentUser = authUser($pdo);
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? requireIntId($_GET['id']) : null;

if ($method === 'GET' && $id === null) {
    $stmt = $pdo->query('SELECT id, name, email, role, bio, created_at FROM users ORDER BY id DESC');
    respond(200, $stmt->fetchAll());
}

if ($method === 'GET' && $id !== null) {
    $user = fetchUser($pdo, $id);
    if (!$user) {
        respond(404, ['error' => 'User not found']);
    }
    respond(200, $user);
}

if ($method === 'POST') {
    requireAuth($pdo, ['admin']);

    $data = jsonBody();
    if (empty($data['name']) || empty($data['email'])) {
        respond(422, ['error' => 'Name and email are required']);
    }

    $passwordPlain = (string)($data['password'] ?? '');
    $role = $data['role'] ?? 'user';
    if (!in_array($role, ['user', 'admin'], true)) {
        respond(422, ['error' => 'Role must be user or admin']);
    }

    $passwordHash = $passwordPlain !== ''
        ? password_hash($passwordPlain, PASSWORD_BCRYPT)
        : password_hash(bin2hex(random_bytes(6)), PASSWORD_BCRYPT);

    $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role, bio) VALUES (:name, :email, :password_hash, :role, :bio)');
    try {
        $stmt->execute([
            ':name' => trim((string)$data['name']),
            ':email' => trim((string)$data['email']),
            ':password_hash' => $passwordHash,
            ':role' => $role,
            ':bio' => $data['bio'] ?? null,
        ]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            respond(409, ['error' => 'Email already exists']);
        }
        throw $e;
    }

    $newId = (int)$pdo->lastInsertId();
    respond(201, fetchUser($pdo, $newId));
}

if ($method === 'PUT' && $id !== null) {
    if (!fetchUser($pdo, $id)) {
        respond(404, ['error' => 'User not found']);
    }

    if (!$currentUser) {
        respond(401, ['error' => 'Unauthorized']);
    }
    if (($currentUser['role'] ?? 'user') !== 'admin' && $currentUser['id'] !== $id) {
        respond(403, ['error' => 'Forbidden']);
    }

    $data = jsonBody();
    $fields = [];
    $params = [':id' => $id];

    foreach (['name', 'email', 'bio', 'role'] as $field) {
        if (array_key_exists($field, $data)) {
            if ($field === 'role') {
                if (($currentUser['role'] ?? 'user') !== 'admin') {
                    continue;
                }
                if (!in_array($data[$field], ['user', 'admin'], true)) {
                    respond(422, ['error' => 'Role must be user or admin']);
                }
            }
            $fields[] = "$field = :$field";
            $params[":$field"] = $field === 'bio' ? $data[$field] : trim((string)$data[$field]);
        }
    }

    if (array_key_exists('password', $data) && $data['password'] !== '') {
        $fields[] = 'password_hash = :password_hash';
        $params[':password_hash'] = password_hash((string)$data['password'], PASSWORD_BCRYPT);
    }

    if (empty($fields)) {
        respond(400, ['error' => 'No fields to update']);
    }

    $sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = :id';
    $stmt = $pdo->prepare($sql);

    try {
        $stmt->execute($params);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            respond(409, ['error' => 'Email already exists']);
        }
        throw $e;
    }

    respond(200, fetchUser($pdo, $id));
}

if ($method === 'DELETE' && $id !== null) {
    if (!$currentUser) {
        respond(401, ['error' => 'Unauthorized']);
    }
    if (($currentUser['role'] ?? 'user') !== 'admin') {
        respond(403, ['error' => 'Forbidden']);
    }

    $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() === 0) {
        respond(404, ['error' => 'User not found']);
    }

    respond(204, ['message' => 'Deleted']);
}

notAllowed();
