<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_role('teacher');

$iid = (int)$_SESSION['user_id'];
$cid = (int)($_GET['course_id'] ?? 0);
$date = $_GET['date'] ?? date('Y-m-d');
$msg = "";

$c_stmt = $conn->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ?");
$c_stmt->bind_param("ii", $cid, $iid);
$c_stmt->execute();
$course = $c_stmt->get_result()->fetch_assoc();
if (!$course) { die("Course not found or not assigned to you."); }

$sem = (int)$course['semester'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    $date = $_POST['attendance_date'] ?? date('Y-m-d');
    $ins = $conn->prepare("
        INSERT INTO attendance (course_id, student_id, attendance_date, status)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE status = VALUES(status)
    ");

    foreach ($_POST['status'] as $sid => $st) {
        $sid = (int)$sid;
        $st = ($st === 'absent') ? 'absent' : 'present';
        $ins->bind_param("iiss", $cid, $sid, $date, $st);
        $ins->execute();
    }
    $msg = "Attendance saved for " . $date . "!";
}

$s_stmt = $conn->prepare("
    SELECT u.id, u.name, u.roll_no, a.status AS att_status
    FROM users u
    LEFT JOIN attendance a
        ON a.student_id = u.id AND a.course_id = ? AND a.attendance_date = ?
    WHERE u.role = 'student' AND u.semester = ?
    ORDER BY u.roll_no, u.name
");
$s_stmt->bind_param("isi", $cid, $date, $sem);
$s_stmt->execute();
$students = $s_stmt->get_result();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h2>Attendance: <?= e($course['course_code']) ?> - <?= e($course['title']) ?> (Sem <?= $sem ?>)</h2>
        <p class="page-sub">Choose the class date, mark each student present or absent, then save the register.</p>
    </div>
    <a href="dashboard.php" class="btn-sm">
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
        Back
    </a>
</div>

<?php if ($msg): ?><div class="alert success" role="status"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg><span><?= e($msg) ?></span></div><?php endif; ?>

<div class="filter-bar">
    <form method="GET">
        <input type="hidden" name="course_id" value="<?= $cid ?>">
        <label for="attendance-date">Date</label>
        <input id="attendance-date" type="date" name="date" value="<?= e($date) ?>" onchange="this.form.submit()">
    </form>
</div>

<form method="POST" class="attendance-form">
    <input type="hidden" name="attendance_date" value="<?= e($date) ?>">
    <div class="card panel">
        <div class="table-wrap">
            <table class="table table-attendance table-stack">
                <thead>
                    <tr>
                        <th>Roll No</th>
                        <th>Student Name</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($students->num_rows === 0): ?>
                        <tr class="empty-row"><td colspan="3" class="empty-cell">No students found in Semester <?= $sem ?>.</td></tr>
                    <?php endif; ?>
                    <?php while ($s = $students->fetch_assoc()):
                        $current = $s['att_status'] ?? 'present';
                    ?>
                    <tr>
                        <td data-label="Roll No" class="cell-nowrap cell-muted"><?= e($s['roll_no'] ?: '-') ?></td>
                        <td data-label="Student Name" class="cell-strong"><?= e($s['name']) ?></td>
                        <td data-label="Status">
                            <div class="choice-group" role="group">
                                <label class="choice">
                                    <input type="radio" name="status[<?= $s['id'] ?>]" value="present" <?= $current === 'present' ? 'checked' : '' ?>>
                                    <span>Present</span>
                                </label>
                                <label class="choice">
                                    <input type="radio" name="status[<?= $s['id'] ?>]" value="absent" <?= $current === 'absent' ? 'checked' : '' ?>>
                                    <span>Absent</span>
                                </label>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php if ($students->num_rows > 0): ?>
            <div class="panel-foot">
                <button type="submit" class="btn">Save Attendance</button>
            </div>
        <?php endif; ?>
    </div>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
