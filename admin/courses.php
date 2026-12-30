<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_role('admin');

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM courses WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: courses.php");
    exit;
}

$sem_filter = isset($_GET['semester']) ? (int)$_GET['semester'] : 0;
if ($sem_filter > 0) {
    $stmt = $conn->prepare("
        SELECT c.*, u.name AS teacher_name
        FROM courses c
        LEFT JOIN users u ON c.teacher_id = u.id
        WHERE c.semester = ?
        ORDER BY c.course_code
    ");
    $stmt->bind_param("i", $sem_filter);
    $stmt->execute();
    $courses = $stmt->get_result();
} else {
    $courses = $conn->query("
        SELECT c.*, u.name AS teacher_name
        FROM courses c
        LEFT JOIN users u ON c.teacher_id = u.id
        ORDER BY c.semester, c.course_code
    ");
}

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h2>Manage Courses (Subjects)</h2>
        <p class="page-sub">Create and maintain course offerings across all eight semesters.</p>
    </div>
    <a href="course_form.php" class="btn">
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
        Add Course
    </a>
</div>

<section class="card panel" aria-labelledby="course-catalogue-title">
    <div class="panel-head">
        <h3 id="course-catalogue-title">Course catalogue</h3>
        <form method="GET" class="filter-form">
            <label class="sr-only" for="semester-filter">Filter by semester</label>
            <select id="semester-filter" name="semester" onchange="this.form.submit()">
                <option value="0">All Semesters</option>
                <?php for ($s = 1; $s <= 8; $s++): ?>
                    <option value="<?= $s ?>" <?= $sem_filter === $s ? 'selected' : '' ?>>Semester <?= $s ?></option>
                <?php endfor; ?>
            </select>
        </form>
    </div>

    <div class="table-wrap">
        <table class="table table-wide table-stack">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Title</th>
                    <th>Sem</th>
                    <th>Credits</th>
                    <th>Teacher</th>
                    <th class="cell-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $courses->fetch_assoc()): ?>
                <tr>
                    <td data-label="Code" class="cell-code"><?= e($row['course_code']) ?></td>
                    <td data-label="Title" class="cell-strong"><?= e($row['title']) ?></td>
                    <td data-label="Sem" class="cell-nowrap">Sem <?= (int)$row['semester'] ?></td>
                    <td data-label="Credits" class="cell-nowrap"><?= (int)$row['credit_hours'] ?></td>
                    <td data-label="Teacher"><?= $row['teacher_name'] ? e($row['teacher_name']) : '<em>Unassigned</em>' ?></td>
                    <td class="cell-actions" data-label="Actions">
                        <a href="course_form.php?id=<?= $row['id'] ?>" class="btn-sm">Edit</a>
                        <a href="courses.php?delete=<?= $row['id'] ?>" class="btn-sm btn-danger" onclick="return confirm('Delete this course?')">Delete</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
