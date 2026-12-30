<?php
require_once __DIR__ . '/../config/db.php';

function require_login(){
    if (!isset($_SESSION['user_id'])) {
        header("Location:/ cms/login.php");
        exit;
    }
}

function require_role($role) {
    require_login();
    if ($_SESSION['role'] !== $role) {
        header("Location:/cms/login.php");
        exit;
    }
}

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}
?>