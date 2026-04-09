<?php
// Copy this file to `config.php` and adjust the credentials for your local setup.
$conn = new mysqli("localhost", "root", "", "monitoring_gizi");

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

session_start();
?>
