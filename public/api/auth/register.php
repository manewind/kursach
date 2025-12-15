<?php
declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    notAllowed();
}

$pdo = db();
$data = jsonBody();

$name = trim((string)($data['name'] ?? ''));
$email = trim((string)($data['email'] ?? ''));
$password = (string)($data['password'] ?? '');
$bioRaw = trim((string)($data['bio'] ?? ''));
$bio = $bioRaw === '' ? null : $bioRaw;
$skillTitle = trim((string)($data['skill_title'] ?? ''));
$skillDescriptionRaw = trim((string)($data['skill_description'] ?? ''));
$skillDescription = $skillDescriptionRaw === '' ? null : $skillDescriptionRaw;
$skillLevel = $data['skill_level'] ?? 'beginner';
$skillAvailabilityRaw = trim((string)($data['skill_availability'] ?? ''));
$skillAvailability = $skillAvailabilityRaw === '' ? null : $skillAvailabilityRaw;

if ($name === '' || $email === '' || $password === '') {
    respond(422, ['error' => 'Name, email, and password are required']);
}
if (strlen($password) < 6) {
    respond(422, ['error' => 'Password must be at least 6 characters']);
}
if ($skillTitle === '') {
    respond(422, ['error' => 'Skill title is required to register']);
}
validateLevel($skillLevel);

if (fetchUserByEmail($pdo, $email)) {
    respond(409, ['error' => 'Email already exists']);
}

$hash = password_hash($password, PASSWORD_BCRYPT);
$role = 'user';

$stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role, bio) VALUES (:name, :email, :password_hash, :role, :bio)');
$stmt->execute([
    ':name' => $name,
    ':email' => $email,
    ':password_hash' => $hash,
    ':role' => $role,
    ':bio' => $bio,
]);

$id = (int)$pdo->lastInsertId();
$user = fetchUser($pdo, $id);

$stmtSkill = $pdo->prepare(
    'INSERT INTO skills (user_id, title, description, level, availability)
     VALUES (:user_id, :title, :description, :level, :availability)'
);
$stmtSkill->execute([
    ':user_id' => $id,
    ':title' => $skillTitle,
    ':description' => $skillDescription,
    ':level' => $skillLevel,
    ':availability' => $skillAvailability,
]);
$createdSkill = fetchSkill($pdo, (int)$pdo->lastInsertId());

$token = jwtEncode([
    'sub' => $id,
    'email' => $user['email'],
    'role' => $user['role'],
]);

respond(201, ['token' => $token, 'user' => $user, 'skill' => $createdSkill]);
