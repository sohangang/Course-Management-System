<?php
require_once __DIR__ . '/config/db.php';

$name = "System Admin";
$email = "admin@bca.edu.np";
$password = password_hash("admin123", PASSWORD_DEFAULT);
$role = "admin";
$stmt = $conn->prepare("INSERT IGNORE INTO users (name, email, password, role) VALUES (?,?,?,?)");
$stmt->bind_param("ssss", $name, $email, $password, $role);
$stmt->execute();

echo "Admin created! Email: <b>admin@bca.edu.np</b> | Password: <b>admin123</b><br>";
echo "<a href='login.php'>Go to Login</a>";