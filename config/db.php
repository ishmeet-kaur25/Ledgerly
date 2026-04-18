<?php
$host     = "sql307.infinityfree.com";
$user     = "if0_41695109";
$password = "Ishaa2507";
$database = "if0_41695109_ledgerly";
$port     = 3306;

$conn = new mysqli($host, $user, $password, $database, $port);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error . " | Host: " . $host . " | User: " . $user . " | DB: " . $database);
}

$conn->set_charset("utf8mb4");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>