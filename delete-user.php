<?php
require_once 'auth.php';

admin_require_login($conn);

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$tableCheck = $conn->query("SHOW TABLES LIKE 'register'");
$hasUsersTable = $tableCheck !== false && $tableCheck->num_rows > 0;

if (!$hasUsersTable) {
    set_flash('error', 'Register table was not found in the database.');
    header('Location: users.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('error', 'Invalid delete request.');
    header('Location: users.php');
    exit();
}

if ($id <= 0) {
    set_flash('error', 'Invalid user selected.');
    header('Location: users.php');
    exit();
}

$stmt = $conn->prepare('DELETE FROM register WHERE id = ?');
$stmt->bind_param('i', $id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        set_flash('success', 'User deleted successfully.');
    } else {
        set_flash('error', 'User not found.');
    }
} else {
    set_flash('error', 'Could not delete the user.');
}

$stmt->close();

header('Location: users.php');
exit();
