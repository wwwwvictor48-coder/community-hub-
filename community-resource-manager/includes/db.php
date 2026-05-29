<?php
/**
 * Database Connection — PDO (MySQL)
 * Community Resource Manager System
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'community_resource_manager');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('SITE_NAME_EN', 'Community Resource Manager');
define('SITE_NAME_SW', 'Mfumo wa Rasilimali za Jamii');
define('BASE_URL', 'http://localhost/community-resource-manager/');
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('UPLOAD_URL',  BASE_URL . 'uploads/');

$pdo = null;

function getDB(): PDO {
    global $pdo;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;color:#c0392b;padding:2rem;background:#fdecea;border-radius:8px;margin:2rem;">
                <strong>Database Connection Failed:</strong> ' . htmlspecialchars($e->getMessage()) . '
                <br><br>Please ensure XAMPP MySQL is running and the database <em>' . DB_NAME . '</em> has been imported from <em>database.sql</em>.
            </div>');
        }
    }
    return $pdo;
}
