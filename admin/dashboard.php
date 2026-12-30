<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_role('admin');

$total_courses = $conn->query("SELECT COUNT(*) AS c FROM courses")->fetch_assoc()['c'];
$total_students = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='student'")->fetch_assoc()['c'];
$total_teachers = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='teacher'")->fetch_assoc()['c'];
$total_lessons = $conn->query("SELECT COUNT(*) AS c FROM lessons")->fetch_assoc()['c'];

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h2>Admin Dashboard</h2>
        <p class="page-sub">A snapshot of the courses, teachers, students and lessons in your system.</p>
    </div>
</div>

<div class="stats-panel">
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
        </span>
        <h3><?= $total_courses ?></h3>
        <p>Total Courses</p>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6"/><path d="M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
        </span>
        <h3><?= $total_teachers ?></h3>
        <p>Teachers</p>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </span>
        <h3><?= $total_students ?></h3>
        <p>Students</p>
    </div>
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 2 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5"/><path d="m3 17 9 5 9-5"/></svg>
        </span>
        <h3><?= $total_lessons ?></h3>
        <p>Total Lessons</p>
    </div>
</div>

<section class="card quick-panel" aria-labelledby="quick-actions-title">
    <div class="panel-head">
        <div>
            <h3 id="quick-actions-title">Quick actions</h3>
            <p>Jump straight to the records you manage most often.</p>
        </div>
    </div>
    <div class="quick-grid">
        <a href="/cms/admin/courses.php" class="quick-link">
            <span class="quick-icon" aria-hidden="true">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
            </span>
            <span class="quick-copy">
                <strong>Courses</strong>
                <span>Add, edit or remove course offerings</span>
            </span>
            <svg class="icon quick-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
        </a>
        <a href="/cms/admin/teachers.php" class="quick-link">
            <span class="quick-icon" aria-hidden="true">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6"/><path d="M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
            </span>
            <span class="quick-copy">
                <strong>Teachers</strong>
                <span>Add teachers and review the directory</span>
            </span>
            <svg class="icon quick-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
        </a>
        <a href="/cms/admin/students.php" class="quick-link">
            <span class="quick-icon" aria-hidden="true">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
            <span class="quick-copy">
                <strong>Students</strong>
                <span>Admit students and update semester records</span>
            </span>
            <svg class="icon quick-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
        </a>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
