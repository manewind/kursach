<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: 'db';
    $dbname = getenv('DB_DATABASE') ?: 'skillshare';
    $user = getenv('DB_USERNAME') ?: 'skilluser';
    $password = getenv('DB_PASSWORD') ?: 'skillpass';

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $host, $dbname);
    $pdo = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    return $pdo;
}

function respond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function jsonBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        respond(400, ['error' => 'Invalid JSON']);
    }

    return $decoded;
}

function requireIntId($value, string $name = 'id'): int
{
    if ($value === null || $value === '') {
        respond(400, ['error' => "Missing {$name}"]);
    }

    if (!ctype_digit((string)$value)) {
        respond(400, ['error' => ucfirst($name) . ' must be a positive integer']);
    }

    $id = (int)$value;
    if ($id <= 0) {
        respond(400, ['error' => ucfirst($name) . ' must be positive']);
    }

    return $id;
}

function notAllowed(): void
{
    respond(405, ['error' => 'Method not allowed']);
}

function fetchUser(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, name, email, role, bio, created_at FROM users WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function fetchUserWithSecret(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, name, email, role, password_hash, bio, created_at FROM users WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function fetchUserByEmail(PDO $pdo, string $email): ?array
{
    $stmt = $pdo->prepare('SELECT id, name, email, role, password_hash, bio, created_at FROM users WHERE email = :email');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function fetchSkill(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT s.id, s.user_id, u.name AS owner_name, s.title, s.description, s.level, s.availability, s.created_at
         FROM skills s
         JOIN users u ON u.id = s.user_id
         WHERE s.id = :id'
    );
    $stmt->execute([':id' => $id]);
    $skill = $stmt->fetch();
    return $skill ?: null;
}

function fetchExchange(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT e.id, e.requester_id, req.name AS requester_name,
                e.skill_id, s.title AS skill_title, s.user_id AS owner_id, owner.name AS owner_name,
                req_skills.skills AS requester_skills,
                e.message, e.owner_reply, e.status, e.created_at
         FROM exchanges e
         JOIN users req ON req.id = e.requester_id
         JOIN skills s ON s.id = e.skill_id
         JOIN users owner ON owner.id = s.user_id
         LEFT JOIN (
            SELECT user_id, GROUP_CONCAT(title ORDER BY title SEPARATOR "||") AS skills
            FROM skills
            GROUP BY user_id
         ) AS req_skills ON req_skills.user_id = req.id
         WHERE e.id = :id'
    );
    $stmt->execute([':id' => $id]);
    $exchange = $stmt->fetch();
    if (!$exchange) {
        return null;
    }
    $events = fetchExchangeEvents($pdo, [$id]);
    $exchange['events'] = $events[$id] ?? [];
    return $exchange;
}

function validateLevel(string $level): void
{
    $allowed = ['beginner', 'intermediate', 'advanced'];
    if (!in_array($level, $allowed, true)) {
        respond(422, ['error' => 'Level must be beginner, intermediate, or advanced']);
    }
}

function validateStatus(string $status): void
{
    $allowed = ['pending', 'accepted', 'declined'];
    if (!in_array($status, $allowed, true)) {
        respond(422, ['error' => 'Status must be pending, accepted, or declined']);
    }
}

function logExchangeEvent(PDO $pdo, int $exchangeId, int $actorId, string $kind, ?string $body = null, ?string $status = null): void
{
    $allowedKinds = ['request', 'reply', 'status', 'note'];
    if (!in_array($kind, $allowedKinds, true)) {
        respond(422, ['error' => 'Invalid event kind']);
    }
    if ($status !== null) {
        validateStatus($status);
    }
    $stmt = $pdo->prepare(
        'INSERT INTO exchange_events (exchange_id, actor_id, kind, body, status)
         VALUES (:exchange_id, :actor_id, :kind, :body, :status)'
    );
    $stmt->execute([
        ':exchange_id' => $exchangeId,
        ':actor_id' => $actorId,
        ':kind' => $kind,
        ':body' => $body,
        ':status' => $status,
    ]);
}

function fetchExchangeEvents(PDO $pdo, array $exchangeIds, int $limitPerExchange = 20): array
{
    if (empty($exchangeIds)) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($exchangeIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT ee.id, ee.exchange_id, ee.kind, ee.body, ee.status, ee.created_at,
                ee.actor_id, u.name AS actor_name
         FROM exchange_events ee
         JOIN users u ON u.id = ee.actor_id
         WHERE ee.exchange_id IN ($placeholders)
         ORDER BY ee.created_at DESC, ee.id DESC"
    );
    $stmt->execute($exchangeIds);
    $rows = $stmt->fetchAll();

    $grouped = [];
    foreach ($rows as $row) {
        $exId = (int)$row['exchange_id'];
        if (!isset($grouped[$exId])) {
            $grouped[$exId] = [];
        }
        if (count($grouped[$exId]) >= $limitPerExchange) {
            continue;
        }
        $grouped[$exId][] = $row;
    }

    return $grouped;
}

function jwtSecret(): string
{
    return getenv('JWT_SECRET') ?: 'changeme';
}

function base64UrlEncode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64UrlDecode(string $data): string|false
{
    $padded = strtr($data, '-_', '+/');
    $padded .= str_repeat('=', (4 - strlen($padded) % 4) % 4);
    return base64_decode($padded);
}

function jwtEncode(array $payload, int $ttlSeconds = 7200): string
{
    $header = ['alg' => 'HS256', 'typ' => 'JWT'];
    $issuedAt = time();
    $payload['iat'] = $payload['iat'] ?? $issuedAt;
    $payload['exp'] = $payload['exp'] ?? ($issuedAt + $ttlSeconds);

    $segments = [
        base64UrlEncode(json_encode($header, JSON_UNESCAPED_SLASHES)),
        base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES)),
    ];
    $signingInput = implode('.', $segments);
    $signature = hash_hmac('sha256', $signingInput, jwtSecret(), true);
    $segments[] = base64UrlEncode($signature);

    return implode('.', $segments);
}

function jwtDecode(string $token): array
{
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        respond(401, ['error' => 'Unauthorized']);
    }

    [$headerB64, $payloadB64, $sigB64] = $parts;
    $header = json_decode(base64UrlDecode($headerB64) ?: '', true);
    $payload = json_decode(base64UrlDecode($payloadB64) ?: '', true);

    if (!$header || !$payload || ($header['alg'] ?? '') !== 'HS256') {
        respond(401, ['error' => 'Unauthorized']);
    }

    $expected = base64UrlEncode(hash_hmac('sha256', "$headerB64.$payloadB64", jwtSecret(), true));
    if (!hash_equals($expected, $sigB64)) {
        respond(401, ['error' => 'Unauthorized']);
    }

    if (($payload['exp'] ?? 0) < time()) {
        respond(401, ['error' => 'Unauthorized']);
    }

    return $payload;
}

function authUser(PDO $pdo): ?array
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if ($header === '' && function_exists('getallheaders')) {
        $headers = getallheaders();
        foreach ($headers as $key => $value) {
            if (strtolower($key) === 'authorization') {
                $header = $value;
                break;
            }
        }
    }
    if ($header === '' && isset($_COOKIE['skillshare_token'])) {
        $header = 'Bearer ' . $_COOKIE['skillshare_token'];
    }

    if (!str_starts_with($header, 'Bearer ')) {
        return null;
    }

    $token = trim(substr($header, 7));
    if ($token === '') {
        return null;
    }

    $payload = jwtDecode($token);
    $userId = $payload['sub'] ?? null;
    if (!$userId || !ctype_digit((string)$userId)) {
        return null;
    }

    return fetchUser($pdo, (int)$userId);
}

function requireAuth(PDO $pdo, array $roles = []): array
{
    $user = authUser($pdo);
    if (!$user) {
        respond(401, ['error' => 'Unauthorized']);
    }

    if ($roles && !in_array($user['role'] ?? 'user', $roles, true)) {
        respond(403, ['error' => 'Forbidden']);
    }

    return $user;
}
