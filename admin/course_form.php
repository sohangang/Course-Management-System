<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_role('admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$course = ['course_code' => '', 'title' => '', 'description' => '', 'semester' => 1, 'credit_hours' => 3, 'teacher_id' => ''];

if ($id > 0) {
    $stmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $course = $stmt->get_result()->fetch_assoc() ?: $course;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $desc = trim($_POST['description']);
    $sem = (int)$_POST['semester'];
    $credits = (int)$_POST['credit_hours'];
    $teacher_id = $_POST['teacher_id'] !== '' ? (int)$_POST['teacher_id'] : null;

    if ($id > 0) {
        $stmt = $conn->prepare("UPDATE courses SET title=?, description=?, semester=?, credit_hours=?, teacher_id=? WHERE id=?");
        $stmt->bind_param("ssiiii", $title, $desc, $sem, $credits, $teacher_id, $id);
    } else {
        $code = strtoupper(trim($_POST['course_code']));
        $stmt = $conn->prepare("INSERT INTO courses (course_code, title, description, semester, credit_hours, teacher_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssiii", $code, $title, $desc, $sem, $credits, $teacher_id);
    }
    $stmt->execute();
    header("Location: courses.php");
    exit;
}

$teachers = $conn->query("SELECT id, name FROM users WHERE role = 'teacher' ORDER BY name");
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h2><?= $id > 0 ? 'Edit Course' : 'Add New Course' ?></h2>
        <p class="page-sub">Set the course code, title, semester, credit hours and assigned teacher.</p>
    </div>
</div>

<div class="form-page">
    <div class="card form-card">
        <form method="POST" class="stack-form">
            <div class="field">
                <label for="course-code">Course Code <?= $id > 0 ? '(Fixed)' : '' ?></label>
                <input id="course-code" type="text"
                       name="course_code"
                       value="<?= e($course['course_code']) ?>"
                       <?= $id > 0 ? 'readonly style="background:#e5e7eb; cursor:not-allowed;"' : 'required' ?>>
            </div>

            <div class="field">
                <label for="course-title">Course Title</label>
                <input id="course-title" type="text" name="title" value="<?= e($course['title']) ?>" required>
            </div>

            <div class="form-grid-2">
                <div class="field">
                    <label for="course-semester">Semester (1–8)</label>
                    <input id="course-semester" type="number" name="semester" min="1" max="8" value="<?= (int)$course['semester'] ?>" required>
                </div>
                <div class="field">
                    <label for="course-credits">Credit Hours</label>
                    <input id="course-credits" type="number" name="credit_hours" min="1" max="6" value="<?= (int)$course['credit_hours'] ?>" required>
                </div>
            </div>

            <div class="field">
                <label for="course-teacher">Assign Teacher</label>
                <select id="course-teacher" name="teacher_id">
                    <option value="">-- Unassigned --</option>
                    <?php while ($ins = $teachers->fetch_assoc()): ?>
                        <option value="<?= $ins['id'] ?>" <?= (int)$course['teacher_id'] === (int)$ins['id'] ? 'selected' : '' ?>>
                            <?= e($ins['name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="field">
                <label for="course-description">Description</label>
                <textarea id="course-description" name="description" rows="4"><?= e($course['description']) ?></textarea>
            </div>

            <div class="form-actions">
                <a href="courses.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn">Save Course</button>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
