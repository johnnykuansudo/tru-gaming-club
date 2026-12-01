<?php
// Database connection. Settings are read from the .env file in the project root.

function db(): PDO
{
    static $pdo = null; // Reuse one connection per request.

    if ($pdo === null) {
        $envFile = __DIR__ . '/../.env';
        if (!is_file($envFile)) {
            exit('Missing .env file. Copy .env.example to .env and set your database details.');
        }
        $env = parse_ini_file($envFile);
        if ($env === false) {
            exit('Could not read the .env file.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $env['DB_HOST'] ?? '127.0.0.1',
            $env['DB_PORT'] ?? '3306',
            $env['DB_NAME'] ?? 'tru_gaming_club'
        );

        try {
            $pdo = new PDO($dsn, $env['DB_USER'] ?? 'root', $env['DB_PASS'] ?? '', [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Throw on SQL errors.
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Rows as ['column' => value].
                PDO::ATTR_EMULATE_PREPARES   => false,                  // Use real prepared statements.
            ]);
        } catch (PDOException $e) {
            // Log the details for the developer, but don't show them to visitors.
            error_log('Database connection failed: ' . $e->getMessage());
            http_response_code(500);
            exit('Could not connect to the database. Check your .env settings.');
        }
    }

    return $pdo;
}

// True if a database error is a duplicate value in a UNIQUE column (MySQL error 1062).
function is_duplicate_key(PDOException $e): bool
{
    return ($e->errorInfo[1] ?? null) === 1062;
}
