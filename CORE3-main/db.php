<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "hospital_core3";
$port = 3306; // ✅ Your custom MySQL port

$conn = new mysqli($host, $user, $pass, $db, $port);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
