<?php
require_once __DIR__ . '/../config.php';

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Database unavailable</title></head><body>';
        echo '<h1>Database unavailable</h1>';
        echo '<p>Import <code>database.sql</code> in phpMyAdmin, confirm MySQL is running, and check credentials in <code>config.php</code>.</p>';
        echo '<p>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
        echo '</body></html>';
        exit;
    }

    seed_default_admin($pdo);

    return $pdo;
}

/**
 * First-run convenience: create the dispatcher login if users is empty.
 * Credentials: admin / admin123  (change after first login).
 */
function seed_default_admin(PDO $pdo): void
{
    try {
        $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($count > 0) {
            return;
        }
        $hash = password_hash(DEFAULT_ADMIN_PASS, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            'INSERT INTO users (username, password_hash, full_name, email, role)
             VALUES (:username, :hash, :name, :email, :role)'
        );
        $stmt->execute([
            ':username' => DEFAULT_ADMIN_USER,
            ':hash'     => $hash,
            ':name'     => 'System Administrator',
            ':email'    => 'admin@swiftroute.local',
            ':role'     => 'admin',
        ]);
    } catch (PDOException $e) {
        // Tables may not exist yet; pages that need the DB will surface a clearer error.
    }
}
