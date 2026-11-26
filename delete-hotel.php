<?php
require_once 'auth.php';

admin_require_login($conn);

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$tableCheck = $conn->query("SHOW TABLES LIKE 'hotels'");
$hasHotelsTable = $tableCheck !== false && $tableCheck->num_rows > 0;

if ($hasHotelsTable && $id > 0) {
    $stmt = $conn->prepare('DELETE FROM hotels WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
}

header('Location: hotels.php');
exit();
?>
