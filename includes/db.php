<?php

$conn = new mysqli("localhost", "root", "", "veterinaria");
$conn->set_charset('utf8mb4');

if ($conn->connect_error) {
    die('<div style="padding:20px;color:red;font-family:sans-serif;">
        Error de conexión: ' . $conn->connect_error . '
    </div>');
}
?>
