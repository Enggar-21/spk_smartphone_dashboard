<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'spk_ahp_topsis';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
