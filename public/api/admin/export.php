<?php
declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

$pdo = db();
requireAuth($pdo, ['admin']);

$type = $_GET['type'] ?? 'users';
if ($type !== 'users') {
    respond(400, ['error' => 'Only users export is available']);
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="skillshare_users_' . date('Ymd_His') . '.csv"');

// UTF-8 BOM чтобы кириллица корректно открывалась в Excel.
echo "\xEF\xBB\xBF";

$out = fopen('php://output', 'w');
if ($out === false) {
    respond(500, ['error' => 'Cannot open output stream']);
}

$writeRow = function (array $row) use ($out): void {
    fputcsv($out, $row, ';');
};

$writeRow(['ID', 'Имя', 'Email', 'Роль', 'О себе', 'Навыков', 'Список навыков', 'Исходящих откликов', 'Входящих откликов', 'Создан']);
$stmt = $pdo->query(
    'SELECT u.id, u.name, u.email, u.role, u.bio, u.created_at,
            COALESCE(ss.skills_count, 0) AS skills_count,
            COALESCE(ss.skills_list, "") AS skills_list,
            COALESCE(out_ex.count, 0) AS sent_exchanges,
            COALESCE(in_ex.count, 0) AS incoming_exchanges
     FROM users u
     LEFT JOIN (
        SELECT user_id, COUNT(*) AS skills_count, GROUP_CONCAT(title ORDER BY id SEPARATOR ", ") AS skills_list
        FROM skills GROUP BY user_id
     ) AS ss ON ss.user_id = u.id
     LEFT JOIN (
        SELECT requester_id AS user_id, COUNT(*) AS count FROM exchanges GROUP BY requester_id
     ) AS out_ex ON out_ex.user_id = u.id
     LEFT JOIN (
        SELECT s.user_id AS user_id, COUNT(*) AS count
        FROM exchanges e
        JOIN skills s ON s.id = e.skill_id
        GROUP BY s.user_id
     ) AS in_ex ON in_ex.user_id = u.id
     ORDER BY u.id ASC'
);
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $writeRow([
        $row['id'],
        $row['name'],
        $row['email'],
        $row['role'],
        $row['bio'],
        $row['skills_count'],
        $row['skills_list'],
        $row['sent_exchanges'],
        $row['incoming_exchanges'],
        $row['created_at'],
    ]);
}
exit;
