<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Management System</title>
    <link rel="stylesheet" href="/cms/assets/css/style.css">
</head>
<body>
    <nav class="navbar" aria-label="Primary navigation">
        <div class="nav-inner">
            <div class="nav-brand">
                <img src="/cms/tribhuvan-university-tu-seeklogo.png" alt="TU Logo" class="brand-mark" style="background:transparent; box-shadow:none; object-fit:contain; padding:0;">
                <span class="brand-name">TU BCA - CMS</span>
            </div>
            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="nav-links">
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                         <a href="/cms/admin/dashboard.php">Dashboard</a>
                        <a href="/cms/admin/courses.php">Courses</a>
                        <a href="/cms/admin/teachers.php">Teachers</a>
                        <a href="/cms/admin/students.php">Students</a>
                        <a href="/cms/admin/admins.php">Admins</a>
                    <?php elseif ($_SESSION['role']=='teacher'): ?>
                        <a href="/cms/teacher/dashboard.php">Assigned Courses</a>
                    <?php else: ?>
                        <a href="/cms/student/dashboard.php">My Courses</a>
                        <a href="/cms/student/profile.php">Profile</a>
                    <?php endif; ?>
                </div>
                <a href="/cms/logout.php" class="nav-logout">
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                    <span>Logout (<?= e($_SESSION['name']) ?>)</span>
                </a>
            <?php endif; ?>
        </div>
    </nav>
    <main class="container">
