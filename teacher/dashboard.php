<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_role('teacher');

$iid = (int)$_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM courses WHERE teacher_id = ? ORDER BY semester, course_code");
$stmt->bind_param("i", $iid);
$stmt->execute();
$courses = $stmt->get_result();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h2>Teacher Dashboard — Assigned Courses</h2>
        <p class="page-sub">Take attendance for a class or update its lessons and assignments.</p>
    </div>
</div>
<div class="grid course-grid">
    <?php while ($c = $courses->fetch_assoc()): ?>
    <article class="card course-card teacher-card">
        <small class="course-meta">
            <span class="course-code"><?= e($c['course_code']) ?></span>
            <span>Semester <?= (int)$c['semester'] ?></span>
        </small>
        <h3><?= e($c['title']) ?></h3>
        <p><?= e($c['description']) ?></p>
        <div class="card-actions">
            <a href="attendance.php?course_id=<?= $c['id'] ?>" class="btn-sm btn-primary">Take Attendance</a>
            <a href="course_lessons.php?course_id=<?= $c['id'] ?>" class="btn-sm">Manage Lessons</a>
            <a href="course_assignments.php?course_id=<?= $c['id'] ?>" class="btn-sm">Manage Assignments</a>
        </div>
    </article>
    <?php endwhile; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
