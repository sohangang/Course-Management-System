<?php
$host="localhost";
$user="root";
$pass="";
$dbname="cms_db";
$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error){
    die("Database connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
if (session_status()==PHP_SESSION_NONE) {
    session_start();
}
?>