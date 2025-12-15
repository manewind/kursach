<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

respond(200, [
    'message' => 'Skillshare API',
    'endpoints' => [
        '/api/users.php',
        '/api/skills.php',
        '/api/exchanges.php',
        '/api/auth/register.php',
        '/api/auth/login.php',
        '/api/me.php',
        '/api/admin/users.php',
        '/api/admin/skills.php',
    ],
]);
