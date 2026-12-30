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
    $aid = (int)$_GET['delete'];
    $del = $conn->prepare("DELETE FROM assignments WHERE id = ? AND course_id = ?");
    $del->bind_param("ii", $aid, $cid);
    $del->execute();
    header("Location: course_assignments.php?course_id=$cid");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $desc = trim($_POST['description']);
    $due = $_POST['due_date'];
    $file_path = null;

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
            $new_name = 'ass_' . $cid . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['file']['tmp_name'], $upload_dir . $new_name)) {
                $file_path = $new_name;
            }
        }
    }

    if ($error === "") {
        $ins = $conn->prepare("INSERT INTO assignments (course_id, title, description, file_path, due_date) VALUES (?, ?, ?, ?, ?)");
        $ins->bind_param("issss", $cid, $title, $desc, $file_path, $due);
        $ins->execute();
        header("Location: course_assignments.php?course_id=$cid");
        exit;
    }
}

$a_stmt = $conn->prepare("SELECT * FROM assignments WHERE course_id = ? ORDER BY due_date");
$a_stmt->bind_param("i", $cid);
$a_stmt->execute();
$ass_list = $a_stmt->get_result();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h2>Assignments: <?= e($course['course_code']) ?> - <?= e($course['title']) ?></h2>
        <p class="page-sub">Publish coursework, set due dates, and review student submissions.</p>
    </div>
    <a href="dashboard.php" class="btn-sm">
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
        Back to Courses
    </a>
</div>
<?php if ($error): ?><div class="alert error" role="alert"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg><span><?= e($error) ?></span></div><?php endif; ?>

<div class="layout-aside">
    <section class="card panel" aria-labelledby="assignment-list-title">
        <div class="panel-head">
            <div>
                <h3 id="assignment-list-title">Assignment list</h3>
                <p>Ordered by due date, earliest first.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table table-wide table-stack">
                <thead>
                    <tr><th>Title</th><th>Description</th><th>File</th><th>Due Date</th><th class="cell-actions">Action</th></tr>
                </thead>
                <tbody>
                    <?php while ($a = $ass_list->fetch_assoc()): ?>
                    <tr>
                        <td data-label="Title" class="cell-strong"><?= e($a['title']) ?></td>
                        <td data-label="Description"><?= e($a['description']) ?></td>
                        <td data-label="File">
                            <?php if ($a['file_path']): ?>
                                <a href="/cms/uploads/<?= e($a['file_path']) ?>" target="_blank" class="btn-sm">View File</a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td data-label="Due Date" class="cell-nowrap"><?= e($a['due_date']) ?></td>
                        <td class="cell-actions" data-label="Action">
                            <a href="submissions.php?assignment_id=<?= $a['id'] ?>" class="btn-sm">Submissions</a>
                            <a href="course_assignments.php?course_id=<?= $cid ?>&delete=<?= $a['id'] ?>" class="btn-sm btn-danger" onclick="return confirm('Delete assignment?')">Delete</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card form-card" aria-labelledby="add-assignment-title">
        <h3 id="add-assignment-title">Add Assignment</h3>
        <form method="POST" enctype="multipart/form-data" style="display:flex; flex-direction:column; gap:14px;">
            <div class="field">
                <label for="assignment-title">Title</label>
                <input id="assignment-title" type="text" name="title" required>
            </div>
            <div class="field">
                <label for="assignment-due">Due Date</label>
                <input id="assignment-due" type="date" name="due_date" required>
            </div>
            <div class="field">
                <label for="assignment-desc">Description</label>
                <textarea id="assignment-desc" name="description" rows="3"></textarea>
            </div>
            <div class="field">
                <label for="assignment-file">Attach File (Optional: PDF, DOC, ZIP, Image)</label>
                <input id="assignment-file" type="file" name="file">
            </div>
            <button type="submit" class="btn" style="width:100%;">Add Assignment</button>
        </form>
    </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>