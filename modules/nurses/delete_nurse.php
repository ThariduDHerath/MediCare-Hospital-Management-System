<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

if (!isset($_GET['id'])) {
    header("Location: view_nurses.php");
    exit();
}

$id = $_GET['id'];

// Get user_id before deleting
$stmt = $pdo->prepare("SELECT user_id FROM nurses WHERE nurse_id = ?");
$stmt->execute([$id]);
$nurse = $stmt->fetch();
$user_id = $nurse['user_id'];

$stmt = $pdo->prepare("DELETE FROM nurses WHERE nurse_id = ?");
if ($stmt->execute([$id])) {
    // Delete user account
    $user_stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $user_stmt->execute([$user_id]);
    
    $_SESSION['success'] = "Nurse deleted successfully";
} else {
    $_SESSION['error'] = "Failed to delete nurse";
}

header("Location: view_nurses.php");
exit();
?>