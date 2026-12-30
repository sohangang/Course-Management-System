<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_role('student');

$uid = (int)$_SESSION['user_id'];
$cid = (int)($_GET['id'] ?? 0);
$today = date('Y-m-d');
$msg = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assignment_id'])) {
    $aid = (int)$_POST['assignment_id'];
    $answer = trim($_POST['answer_text'] ?? '');
    $file_path = null;

    // Check due date
    $d_chk = $conn->prepare("SELECT due_date FROM assignments WHERE id = ?");
    $d_chk->bind_param("i", $aid);
    $d_chk->execute();
    $ass_row = $d_chk->get_result()->fetch_assoc();

    // Check existing submission status
    $chk = $conn->prepare("SELECT status FROM submissions WHERE assignment_id = ? AND student_id = ?");
    $chk->bind_param("ii", $aid, $uid);
    $chk->execute();
    $existing = $chk->get_result()->fetch_assoc();

    if ($existing && $existing['status'] === 'approved') {
        $error = "This assignment is already approved.";
    } elseif ($ass_row && $ass_row['due_date'] < $today) {
        $error = "This assignment has expired (due date passed).";
    } else {
        if (!empty($_FILES['file']['name']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
            $allowed = ['pdf', 'doc', 'docx', 'txt', 'zip', 'png', 'jpg', 'jpeg'];

            if (!in_array($ext, $allowed, true)) {
                $error = "Invalid file type. Allowed: pdf, doc, docx, txt, zip, png, jpg.";
            } else {
                $upload_dir = __DIR__ . '/../uploads/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                $new_name = 'sub_' . $aid . '_' . $uid . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['file']['tmp_name'], $upload_dir . $new_name)) {
                    $file_path = $new_name;
                }
            }
        }

        if ($error === "") {
            $stmt = $conn->prepare("
                INSERT INTO submissions (assignment_id, student_id, answer_text, file_path, status, submitted_at)
                VALUES (?, ?, ?, ?, 'pending', NOW())
                ON DUPLICATE KEY UPDATE
                    answer_text = VALUES(answer_text),
                    file_path = COALESCE(VALUES(file_path), file_path),
                    status = 'pending',
                    submitted_at = NOW()
            ");
            $stmt->bind_param("iiss", $aid, $uid, $answer, $file_path);
            $stmt->execute();
            $msg = "Assignment submitted! Waiting for teacher review.";
        }
    }
}

$c_stmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
$c_stmt->bind_param("i", $cid);
$c_stmt->execute();
$course = $c_stmt->get_result()->fetch_assoc();
if (!$course) { die("Course not found."); }

$l_stmt = $conn->prepare("SELECT * FROM lessons WHERE course_id = ? ORDER BY unit_no");
$l_stmt->bind_param("i", $cid);
$l_stmt->execute();
$lessons = $l_stmt->get_result();
$a_stmt = $conn->prepare("
    SELECT a.*, a.file_path AS ass_file, s.answer_text, s.file_path, s.status AS sub_status, s.submitted_at
    FROM assignments a
    LEFT JOIN submissions s ON s.assignment_id = a.id AND s.student_id = ?
    WHERE a.course_id = ?
    ORDER BY a.due_date
");
$a_stmt->bind_param("ii", $uid, $cid);
$a_stmt->execute();
$assignments = $a_stmt->get_result();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h2><?= e($course['course_code']) ?>: <?= e($course['title']) ?></h2>
        <p class="page-sub"><?= e($course['description']) ?></p>
    </div>
    <a href="dashboard.php" class="btn-sm">
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
        Back to My Courses
    </a>
</div>

<?php if ($msg): ?><div class="alert success" role="status"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg><span><?= e($msg) ?></span></div><?php endif; ?>
<?php if ($error): ?><div class="alert error" role="alert"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg><span><?= e($error) ?></span></div><?php endif; ?>

<div class="course-layout">
    <div class="course-column">
        <h3 class="section-title">Units / Lessons</h3>
        <div class="card panel list-panel">
            <?php while ($l = $lessons->fetch_assoc()): ?>
            <article class="lesson-entry">
                <div class="entry-head">
                    <h4>Unit <?= (int)$l['unit_no'] ?>: <?= e($l['title']) ?></h4>
                </div>
                <p><?= nl2br(e($l['content'])) ?></p>
                <?php if ($l['status'] === 'completed'): ?>
                    <span class="badge badge-done entry-badge">Completed</span>
                <?php elseif ($l['status'] === 'in_progress'): ?>
                    <span class="badge badge-in_progress entry-badge">In Progress</span>
                <?php else: ?>
                    <span class="badge badge-not_started entry-badge">Not Started</span>
                <?php endif; ?>
            </article>
            <?php endwhile; ?>
        </div>
    </div>

    <div class="course-column">
        <h3 class="section-title">Assignments</h3>
        <div class="assignment-list">
            <?php while ($a = $assignments->fetch_assoc()):
                $is_expired = ($a['due_date'] < $today);
            ?>
            <article class="card assignment-card">
                <div class="entry-head">
                    <h4><?= e($a['title']) ?></h4>
                    <span class="badge badge-info">Due: <?= e($a['due_date']) ?></span>
                </div>
                                <p class="assignment-desc"><?= nl2br(e($a['description'])) ?></p>

                <?php if ($a['ass_file']): ?>
                    <p><a href="/cms/uploads/<?= e($a['ass_file']) ?>" target="_blank" class="btn-sm">Download Attachment</a></p>
                <?php endif; ?>

                <?php if ($a['sub_status'] === 'approved'): ?>
                    <div class="alert success"><strong>Approved</strong> (Submitted on <?= e($a['submitted_at']) ?>)</div>
                <?php elseif ($is_expired): ?>
                    <div class="alert error"><strong>Expired</strong> — Due date (<?= e($a['due_date']) ?>) has passed. You can no longer submit this assignment.</div>
                <?php else: ?>
                    <?php if ($a['sub_status'] === 'disapproved'): ?>
                        <div class="alert error"><strong>Disapproved</strong> — Please update and resubmit your assignment.</div>
                    <?php elseif ($a['sub_status'] === 'pending'): ?>
                        <p class="submission-note">Submitted on <?= e($a['submitted_at']) ?> — <strong>Pending Review</strong></p>
                    <?php endif; ?>

                    <?php if ($a['file_path']): ?>
                        <p class="uploaded-file">Uploaded File: <a href="/cms/uploads/<?= e($a['file_path']) ?>" target="_blank" rel="noopener"><?= e($a['file_path']) ?></a></p>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data" class="submission-form">
                        <input type="hidden" name="assignment_id" value="<?= $a['id'] ?>">
                        <div class="field">
                            <label>Your Answer / Note</label>
                            <textarea name="answer_text" rows="2" placeholder="Write your answer or notes..."><?= e($a['answer_text'] ?? '') ?></textarea>
                        </div>
                        <div class="field">
                            <label>Upload File (PDF, DOC, ZIP, Image)</label>
                            <input type="file" name="file">
                        </div>
                        <button type="submit" class="btn">
                            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/></svg>
                            <?= $a['submitted_at'] ? 'Resubmit Assignment' : 'Submit Assignment' ?>
                        </button>
                    </form>
                <?php endif; ?>
            </article>
            <?php endwhile; ?>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
