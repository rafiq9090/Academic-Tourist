<?php
// MySQL connection and bootstrap for users table
// Configure via environment or constants below

declare(strict_types=1);

// Configuration (override via env vars if desired)
if (!defined('DB_HOST')) {
    define('DB_HOST', getenv('DB_HOST') !== false ? getenv('DB_HOST') : '127.0.0.1');
}
if (!defined('DB_PORT')) {
    define('DB_PORT', getenv('DB_PORT') !== false ? getenv('DB_PORT') : '3306');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', getenv('DB_NAME') !== false ? getenv('DB_NAME') : 'pprojectt');
}
if (!defined('DB_USER')) {
    define('DB_USER', getenv('DB_USER') !== false ? getenv('DB_USER') : 'root');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
}

function get_db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    // Attempt to connect to the target database; create it if missing
    $dsnWithDb = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    try {
        $pdo = new PDO($dsnWithDb, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } catch (PDOException $e) {
        // Try to create the database, then reconnect
        $dsnNoDb = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4';
        $bootstrapPdo = new PDO($dsnNoDb, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $dbNameEscaped = str_replace('`', '``', DB_NAME);
        $bootstrapPdo->exec('CREATE DATABASE IF NOT EXISTS `' . $dbNameEscaped . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $pdo = new PDO($dsnWithDb, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    ensure_schema($pdo);
    return $pdo;
}

function ensure_schema(PDO $pdo): void {
    // Create users table if not exists (MySQL)
    $pdo->exec('CREATE TABLE IF NOT EXISTS users (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        email VARCHAR(191) NOT NULL UNIQUE,
        phone VARCHAR(50) NULL,
        password_hash VARCHAR(255) NOT NULL,
        date_of_birth DATE NULL,
        country VARCHAR(100) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        is_admin TINYINT(1) NOT NULL DEFAULT 0,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

    // Ensure is_admin exists for older installs (MySQL 8 supports IF NOT EXISTS)
    try {
        $pdo->exec('ALTER TABLE users ADD COLUMN IF NOT EXISTS is_admin TINYINT(1) NOT NULL DEFAULT 0');
    } catch (Throwable $e) {
        try {
            $stmt = $pdo->prepare('SELECT COUNT(*) AS cnt FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = :db AND TABLE_NAME = "users" AND COLUMN_NAME = "is_admin"');
            $stmt->execute([':db' => DB_NAME]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row || (int)$row['cnt'] === 0) {
                $pdo->exec('ALTER TABLE users ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0');
            }
        } catch (Throwable $e2) {
            // Ignore; assume column exists
        }
    }

    // Create packages table if not exists (MySQL)
    $pdo->exec('CREATE TABLE IF NOT EXISTS packages (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        title VARCHAR(150) NOT NULL,
        location VARCHAR(150) NOT NULL,
        duration_days INT UNSIGNED NOT NULL DEFAULT 1,
        group_size INT UNSIGNED NOT NULL DEFAULT 1,
        price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        image_path VARCHAR(255) NULL,
        description TEXT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

    // Create bookings table if not exists (MySQL)
    $pdo->exec('CREATE TABLE IF NOT EXISTS bookings (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id INT UNSIGNED NOT NULL,
        package_id INT UNSIGNED NOT NULL,
        num_people INT UNSIGNED NOT NULL DEFAULT 1,
        start_date DATE NULL,
        status ENUM("pending","confirmed","cancelled") NOT NULL DEFAULT "pending",
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_user (user_id),
        KEY idx_package (package_id),
        CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        CONSTRAINT fk_bookings_package FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
}

function start_session(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        // Ensure session cookie is available across the whole site
        if (!headers_sent()) {
            if (function_exists('session_set_cookie_params')) {
                // Use broad, safe defaults
                $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? null) == 443);
                // Set a custom, consistent session name to avoid collisions with other apps
                if (session_name() !== 'TOURISTSESSID') {
                    session_name('TOURISTSESSID');
                }

                $cookieParams = [
                    'lifetime' => 0,
                    'path' => '/',
                    'httponly' => true,
                    'secure' => $isHttps,
                ];
                // Add SameSite for modern browsers to ensure cookie is sent on navigation
                // Lax allows normal top-level navigations (links, redirects) to include the cookie
                // Avoid 'secure' here since local dev may use http; configure via php.ini for production
                if (PHP_VERSION_ID >= 70300) {
                    $cookieParams['samesite'] = 'Lax';
                }
                session_set_cookie_params($cookieParams);
            }
        }
        // Prevent caching of pages that might confuse session state in some browsers
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
        }
        session_start();
    }
}

function is_user_admin(int $userId): bool {
    try {
        $db = get_db();
        $stmt = $db->prepare('SELECT is_admin FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return isset($row['is_admin']) && (int)$row['is_admin'] === 1;
    } catch (Throwable $e) {
        return false;
    }
}

