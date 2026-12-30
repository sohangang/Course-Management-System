<?php
require_once __DIR__ . '/config/db.php';
if (isset($_SESSION['role'])){
    if ($_SESSION['role']==='admin'){
        header("Location: /cms/admin/dashboard.php");
    } elseif ($_SESSION['role']==='teacher'){
        header("Location: /cms/teacher/dashboard.php");
    } else{
        header("Location: /cms/student/dashboard.php");
    }
    exit;
}
header("Location: /cms/login.php");
exit;