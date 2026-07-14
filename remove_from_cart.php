<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_ID'])) {
    header('Location: login.php');
    exit();
}

$user_ID = $_SESSION['user_ID'];
$item_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($item_id > 0) {
    $stmt = $conn->prepare("DELETE FROM cart WHERE id = ? AND user_ID = ?");
    $stmt->bind_param("ii", $item_id, $user_ID);
    $stmt->execute();
    $stmt->close();
}

header('Location: cart.php');
exit();
?>