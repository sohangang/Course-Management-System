<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_role('teacher');

$iid = (int)$_SESSION['user_id'];
$aid = (int)($_GET['assignment_id'] ?? 0);

// Verify this assignment belongs to a course taught by this teacher
$a_stmt = $conn->prepare("
    SELECT a.*, c.course_code, c.title AS course_title, c.id AS course_id
    FROM assignments a
    JOIN courses c ON a.course_id = c.id
    WHERE a.id = ? AND c.teacher_id = ?
");
$a_stmt->bind_param("ii", $aid, $iid);
$a_stmt->execute();
$assignment = $a_stmt->get_result()->fetch_assoc();
if (!$assignment) { die("Assignment not found or not assigned to you."); }

// Handle Approve / Disapprove
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submission_id'], $_POST['action'])) {
    $sid = (int)$_POST['submission_id'];
    $action = $_POST['action'];
    if ($action === 'approved' || $action === 'disapproved') {
        $up = $conn->prepare("UPDATE submissions SET status = ? WHERE id = ? AND assignment_id = ?");
        $up->bind_param("sii", $action, $sid, $aid);
        $up->execute();
    }
    header("Location: submissions.php?assignment_id=$aid");
    exit;
}

$s_stmt = $conn->prepare("
    SELECT s.*, u.name, u.roll_no
    FROM submissions s
    JOIN users u ON s.student_id = u.id
    WHERE s.assignment_id = ?
    ORDER BY s.submitted_at DESC
");
$s_stmt->bind_param("i", $aid);
$s_stmt->execute();
$subs = $s_stmt->get_result();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h2>Submissions: <?= e($assignment['title']) ?></h2>
    </div>
    <a href="course_assignments.php?course_id=<?= (int)$assignment['course_id'] ?>" class="btn-sm">
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
        Back to Assignments
    </a>
</div>
<p class="meta-line"><strong>Course:</strong> <?= e($assignment['course_code']) ?> - <?= e($assignment['course_title']) ?> | <strong>Due:</strong> <?= e($assignment['due_date']) ?></p>

<section class="card panel" aria-labelledby="submissions-title">
    <div class="panel-head">
        <div>
            <h3 id="submissions-title">Student submissions</h3>
            <p>Review the answer and file, then approve or disapprove each submission.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="table table-wide table-stack">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Roll No</th>
                    <th>Answer / Note</th>
                    <th>File</th>
                    <th>Status</th>
                    <th class="cell-actions">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($subs->num_rows === 0): ?>
                    <tr class="empty-row"><td colspan="6" class="empty-cell">No submissions yet.</td></tr>
                <?php endif; ?>
                <?php while ($row = $subs->fetch_assoc()): ?>
                <tr>
                    <td data-label="Student" class="cell-strong"><?= e($row['name']) ?></td>
                    <td data-label="Roll No" class="cell-nowrap cell-muted"><?= e($row['roll_no'] ?: '-') ?></td>
                    <td data-label="Answer / Note" class="cell-wrap"><?= nl2br(e($row['answer_text'] ?: '-')) ?></td>
                    <td data-label="File">
                        <?php if ($row['file_path']): ?>
                            <a href="/cms/uploads/<?= e($row['file_path']) ?>" target="_blank" rel="noopener" class="btn-sm">View File</a>
                        <?php else: ?>
                            <span class="cell-muted">-</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="Status"><span class="badge"><strong><?= ucfirst(e($row['status'])) ?></strong></span></td>
                    <td class="cell-actions" data-label="Action">
                        <form method="POST" class="inline-form">
                            <input type="hidden" name="submission_id" value="<?= $row['id'] ?>">
                            <button type="submit" name="action" value="approved" class="btn-sm btn-success">Approve</button>
                            <button type="submit" name="action" value="disapproved" class="btn-sm btn-danger">Disapprove</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
