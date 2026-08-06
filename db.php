<?php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "devixo_task_4";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}
?>