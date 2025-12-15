<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$pdo = db();
$user = requireAuth($pdo);

$skillsStmt = $pdo->prepare(
    'SELECT s.id, s.title, s.description, s.level, s.availability, s.created_at
     FROM skills s WHERE s.user_id = :uid ORDER BY s.id DESC'
);
$skillsStmt->execute([':uid' => $user['id']]);
$skills = $skillsStmt->fetchAll();

respond(200, ['user' => $user, 'skills' => $skills]);
