<?php
declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    notAllowed();
}

$pdo = db();
$data = jsonBody();

$email = trim((string)($data['email'] ?? ''));
$password = (string)($data['password'] ?? '');

if ($email === '' || $password === '') {
    respond(422, ['error' => 'Email and password are required']);
}

$user = fetchUserByEmail($pdo, $email);
if (!$user || !password_verify($password, $user['password_hash'])) {
    respond(401, ['error' => 'Invalid credentials']);
}

$token = jwtEncode([
    'sub' => $user['id'],
    'email' => $user['email'],
    'role' => $user['role'],
]);

unset($user['password_hash']);

respond(200, ['token' => $token, 'user' => $user]);
