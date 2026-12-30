<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_role('teacher');

$iid = (int)$_SESSION['user_id'];
$cid = (int)($_GET['course_id'] ?? 0);
$error = "";

$c_stmt = $conn->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ?");
$c_stmt->bind_param("ii", $cid, $iid);
$c_stmt->execute();
$course = $c_stmt->get_result()->fetch_assoc();
if (!$course) { die("Course not found or not assigned to you."); }

if (isset($_GET['delete'])) {
    $lid = (int)$_GET['delete'];
    $del = $conn->prepare("DELETE FROM lessons WHERE id = ? AND course_id = ?");
    $del->bind_param("ii", $lid, $cid);
    $del->execute();
    header("Location: course_lessons.php?course_id=$cid");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_lesson'])) {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $unit_no = (int)$_POST['unit_no'];

    $check = $conn->prepare("SELECT id FROM lessons WHERE course_id = ? AND unit_no = ? LIMIT 1");
    $check->bind_param("ii", $cid, $unit_no);
    $check->execute();
    if ($check->get_result()->fetch_assoc()) {
        $error = "Unit $unit_no already exists for this course. Please choose a different unit number.";
    } else {
        $ins = $conn->prepare("INSERT INTO lessons (course_id, title, content, unit_no) VALUES (?, ?, ?, ?)");
        $ins->bind_param("issi", $cid, $title, $content, $unit_no);
        $ins->execute();
        header("Location: course_lessons.php?course_id=$cid");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $lid = (int)$_POST['lesson_id'];
    $status = $_POST['status'];
    $allowed = ['not_started', 'in_progress', 'completed'];

    if (in_array($status, $allowed, true)) {
        $completed_at = ($status === 'completed') ? date('Y-m-d H:i:s') : null;
        $stmt = $conn->prepare("UPDATE lessons SET status = ?, completed_at = ? WHERE id = ? AND course_id = ?");
        $stmt->bind_param("ssii", $status, $completed_at, $lid, $cid);
        $stmt->execute();
    }
    header("Location: course_lessons.php?course_id=$cid");
    exit;
}

$l_stmt = $conn->prepare("SELECT * FROM lessons WHERE course_id = ? ORDER BY unit_no");
$l_stmt->bind_param("i", $cid);
$l_stmt->execute();
$lessons = $l_stmt->get_result();


include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h2>Lessons: <?= e($course['course_code']) ?> - <?= e($course['title']) ?></h2>
        <p class="page-sub">Publish units, update their progress and keep course notes in order.</p>
    </div>
    <a href="dashboard.php" class="btn-sm">
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
        Back to Courses
    </a>
</div>
<?php if ($error): ?><div class="alert error" role="alert"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg><span><?= e($error) ?></span></div><?php endif; ?>

<div class="layout-aside">
    <section class="card panel" aria-labelledby="course-units-title">
        <div class="panel-head">
            <div>
                <h3 id="course-units-title">Course units</h3>
                <p>Lessons appear in unit order.</p>
            </div>
        </div>

        <?php while ($l = $lessons->fetch_assoc()): ?>
        <article class="lesson-row">
            <div class="lesson-body">
                <h4>Unit <?= (int)$l['unit_no'] ?>: <?= e($l['title']) ?></h4>
                <p><?= nl2br(e($l['content'])) ?></p>
            </div>
            <div class="lesson-actions">
                <form method="POST" class="status-form">
                    <input type="hidden" name="lesson_id" value="<?= $l['id'] ?>">
                    <select name="status" class="status-select">
                        <option value="not_started" <?= $l['status'] === 'not_started' ? 'selected' : '' ?>>Not Started</option>
                        <option value="in_progress" <?= $l['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                        <option value="completed"   <?= $l['status'] === 'completed'   ? 'selected' : '' ?>>Completed</option>
                    </select>
                    <button type="submit" name="update_status" class="btn-sm">Save Status</button>
                </form>
                <a href="course_lessons.php?course_id=<?= $cid ?>&delete=<?= $l['id'] ?>" class="btn-sm btn-danger" onclick="return confirm('Delete this lesson?')">Delete</a>
            </div>
        </article>
        <?php endwhile; ?>
    </section>

    <aside class="card form-card aside-card" aria-labelledby="add-lesson-title">
        <h3 id="add-lesson-title">Add Unit / Lesson</h3>
        <form method="POST" class="stack-form">
            <div class="field">
                <label for="lesson-title">Unit / Lesson Title</label>
                <input id="lesson-title" type="text" name="title" placeholder="e.g. Process Management" required>
            </div>
            <div class="field">
                <label for="lesson-unit">Unit No</label>
                <input id="lesson-unit" type="number" name="unit_no" value="1" min="1" required>
            </div>
            <div class="field">
                <label for="lesson-content">Content / Notes</label>
                <textarea id="lesson-content" name="content" rows="3"></textarea>
            </div>
            <button type="submit" name="add_lesson" class="btn">Add Lesson</button>
        </form>
    </aside>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
