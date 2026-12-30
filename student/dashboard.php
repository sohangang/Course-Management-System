<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_role('student');

$uid = (int)$_SESSION['user_id'];
$u = $conn->prepare("SELECT semester FROM users WHERE id = ?");
$u->bind_param("i", $uid);
$u->execute();
$sem = (int)$u->get_result()->fetch_assoc()['semester'];

$stmt = $conn->prepare("
    SELECT c.*,
        (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) AS total_lessons,
        (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id AND l.status = 'completed') AS done_lessons
    FROM courses c
    WHERE c.semester = ?
    ORDER BY c.course_code
");
$stmt->bind_param("i", $sem);
$stmt->execute();
$courses = $stmt->get_result();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h2>My Courses — Semester <?= $sem ?></h2>
        <p class="page-sub">Pick up where you left off. Open a course to view lessons, assignments and submissions.</p>
    </div>
</div>

<div class="grid course-grid">
    <?php while ($c = $courses->fetch_assoc()):
        $total = (int)$c['total_lessons'];
        $done = (int)$c['done_lessons'];
        $pct = $total > 0 ? round(($done / $total) * 100) : 0;
    ?>
    <article class="card course-card">
        <small class="course-meta">
            <span class="course-code"><?= e($c['course_code']) ?></span>
            <span><?= (int)$c['credit_hours'] ?> Credits</span>
        </small>
        <h3><?= e($c['title']) ?></h3>
        <p><?= e($c['description']) ?></p>
        <div class="progress-block">
            <div class="progress-bar"><div class="progress-fill" style="width: <?= $pct ?>%"></div></div>
            <small class="progress-text"><?= $done ?> / <?= $total ?> lessons completed (<?= $pct ?>%)</small>
        </div>
        <a href="course_view.php?id=<?= $c['id'] ?>" class="btn">Open Course</a>
    </article>
    <?php endwhile; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
