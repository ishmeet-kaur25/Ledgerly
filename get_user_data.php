<?php
require_once 'config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit();
}

$uid = $_SESSION['user_id'];
$user = $conn->query("SELECT shop_name, phone, address FROM users WHERE id=$uid")->fetch_assoc();

echo json_encode([
    'shop_name' => $user['shop_name'],
    'phone' => $user['phone'] ?? '',
    'address' => $user['address'] ?? ''
]);
?>