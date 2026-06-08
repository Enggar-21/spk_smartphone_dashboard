<?php
$host = 'localhost';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$sql = file_get_contents('database.sql');

if ($conn->multi_query($sql)) {
    do {

        if ($result = $conn->store_result()) {
            $result->free();
        }

    } while ($conn->next_result());
    echo "Database initialized successfully.\n";
} else {
    echo "Error initializing database: " . $conn->error . "\n";
}

$conn->close();
?>