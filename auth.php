<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';

$db = new Database();
$conn = $db->connect();

function admin_auth_table_exists(mysqli $conn, string $table): bool
{
    $safeTable = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '{$safeTable}'");

    return $result !== false && $result->num_rows > 0;
}

function admin_auth_ensure_admins_table(mysqli $conn): bool
{
    return $conn->query("
        CREATE TABLE IF NOT EXISTS admins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('super_admin', 'admin', 'manager') DEFAULT 'admin',
            profile_picture VARCHAR(255) DEFAULT NULL,
            last_login TIMESTAMP NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ") !== false;
}

function admin_auth_find_by_email(mysqli $conn, string $email): ?array
{
    if (!admin_auth_table_exists($conn, 'admins')) {
        return null;
    }

    $stmt = $conn->prepare('SELECT * FROM admins WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $admin ?: null;
}

function admin_auth_find_by_id(mysqli $conn, int $adminId): ?array
{
    if (!admin_auth_table_exists($conn, 'admins')) {
        return null;
    }

    $stmt = $conn->prepare('SELECT * FROM admins WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $adminId);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $admin ?: null;
}

function admin_auth_sync_session(array $admin): void
{
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_id'] = (int) $admin['id'];
    $_SESSION['admin_name'] = $admin['name'] ?? 'Administrator';
    $_SESSION['admin_username'] = $admin['name'] ?? 'Administrator';
    $_SESSION['admin_email'] = $admin['email'] ?? '';
    $_SESSION['admin_role'] = $admin['role'] ?? 'admin';
    $_SESSION['admin_profile_picture'] = $admin['profile_picture'] ?? '';
    $_SESSION['login_type'] = 'admin';
}

function admin_require_login(mysqli $conn): array
{
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header('Location: login.php');
        exit();
    }

    $adminId = (int) ($_SESSION['admin_id'] ?? 0);
    if ($adminId <= 0) {
        $_SESSION = [];
        session_destroy();
        header('Location: login.php');
        exit();
    }

    $admin = admin_auth_find_by_id($conn, $adminId);
    if (!$admin) {
        $_SESSION = [];
        session_destroy();
        header('Location: login.php');
        exit();
    }

    admin_auth_sync_session($admin);

    return $admin;
}
