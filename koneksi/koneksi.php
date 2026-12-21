<?php
    $host = "localhost";
    $username = "root";
    $password = "";
    $database = "zoostreetskaters";

    try {
        $conn = mysqli_connect($host, $username, $password, $database);
        mysqli_set_charset($conn, "utf8mb4");
    } catch (Exception $e) {
        die("Koneksi gagal: " . $e->getMessage());
    }
?>