<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_role('admin');

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $del = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'student'");
    $del->bind_param("i", $id);
    $del->execute();
    header("Location: students.php");
    exit;
}

$msg = "";
$error = "";

// Add new student (starts at Semester 1)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $batch = trim($_POST['batch']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = "student";
    $semester = 1;

    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, semester, batch) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssis", $name, $email, $password, $role, $semester, $batch);
    if ($stmt->execute()) {
        $msg = "Student added successfully (Semester 1).";
    } else {
        $error = "Email already exists.";
    }
}

// Update Roll No, TU Reg No & Semester
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_student'])) {
    $sid = (int)$_POST['student_id'];
    $roll_no = trim($_POST['roll_no']) !== '' ? trim($_POST['roll_no']) : null;
    $tu_reg_no = trim($_POST['tu_reg_no']) !== '' ? trim($_POST['tu_reg_no']) : null;
    $sem = (int)$_POST['semester'];

    $stmt = $conn->prepare("UPDATE users SET roll_no = ?, tu_reg_no = ?, semester = ? WHERE id = ? AND role = 'student'");
    $stmt->bind_param("ssii", $roll_no, $tu_reg_no, $sem, $sid);
    $stmt->execute();
    header("Location: students.php");
    exit;
}

$sem_filter = isset($_GET['semester']) ? (int)$_GET['semester'] : 0;
if ($sem_filter > 0) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE role = 'student' AND semester = ? ORDER BY roll_no");
    $stmt->bind_param("i", $sem_filter);
    $stmt->execute();
    $students = $stmt->get_result();
} else {
    $students = $conn->query("SELECT * FROM users WHERE role = 'student' ORDER BY semester, roll_no");
}
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h2>Manage Students</h2>
        <p class="page-sub">Admit new Semester 1 students and maintain roll numbers, TU registration numbers, and semesters.</p>
    </div>
</div>
<?php if ($msg): ?><div class="alert success" role="status"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg><span><?= e($msg) ?></span></div><?php endif; ?>
<?php if ($error): ?><div class="alert error" role="alert"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg><span><?= e($error) ?></span></div><?php endif; ?>

<div class="layout-aside">
    <section class="card panel" aria-labelledby="student-roster-title">
        <div class="panel-head">
            <div>
                <h3 id="student-roster-title">Student records</h3>
                <p>Update a student's details inline and save each row individually.</p>
            </div>
            <form method="GET" class="filter-form">
                <label class="sr-only" for="student-semester-filter">Filter by semester</label>
                <select id="student-semester-filter" name="semester" onchange="this.form.submit()">
                    <option value="0">All Semesters</option>
                    <?php for ($s_opt = 1; $s_opt <= 8; $s_opt++): ?>
                        <option value="<?= $s_opt ?>" <?= $sem_filter === $s_opt ? 'selected' : '' ?>>Semester <?= $s_opt ?></option>
                    <?php endfor; ?>
                </select>
            </form>
        </div>
        <div class="table-wrap">
            <table class="table table-wide table-stack">
                <thead>
                    <tr><th>Student</th><th>Batch</th><th>Roll No</th><th>TU Reg No</th><th>Semester</th><th class="cell-actions">Action</th></tr>
                </thead>
                <tbody>
                    <?php while ($s = $students->fetch_assoc()): ?>
                    <tr>
                        <form method="POST">
                            <input type="hidden" name="student_id" value="<?= $s['id'] ?>">
                            <td data-label="Student">
                                <span class="cell-strong"><?= e($s['name']) ?></span>
                                <span class="cell-sub"><?= e($s['email']) ?></span>
                            </td>
                            <td data-label="Batch" class="cell-nowrap"><?= e($s['batch']) ?></td>
                            <td data-label="Roll No"><input type="text" name="roll_no" value="<?= e($s['roll_no']) ?>" placeholder="e.g. 12" style="min-width: 82px;"></td>
                            <td data-label="TU Reg No"><input type="text" name="tu_reg_no" value="<?= e($s['tu_reg_no']) ?>" placeholder="6-2-xxx-xx-2024" style="min-width: 155px;"></td>
                            <td data-label="Semester">
                                <select name="semester" style="min-width: 98px;">
                                    <?php for ($i = 1; $i <= 8; $i++): ?>
                                        <option value="<?= $i ?>" <?= (int)$s['semester'] === $i ? 'selected' : '' ?>>Sem <?= $i ?></option>
                                    <?php endfor; ?>
                                </select>
                            </td>
                            <td class="cell-actions" data-label="Action">
                                <button type="submit" name="update_student" class="btn-sm">Save</button>
                                <a href="students.php?delete=<?= $s['id'] ?>" class="btn-sm btn-danger" onclick="return confirm('Remove this student?')">Delete</a>
                            </td>
                        </form>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card form-card" aria-labelledby="add-student-title">
        <h3 id="add-student-title">Add Student (Semester 1 Admission)</h3>
        <form method="POST" style="display:flex; flex-direction:column; gap:14px;">
            <div class="field">
                <label for="student-name">Full Name *</label>
                <input id="student-name" type="text" name="name" required>
            </div>
            <div class="field">
                <label for="student-email">Email *</label>
                <input id="student-email" type="email" name="email" required>
            </div>
            <div class="field">
                <label for="student-batch">Batch (BS)</label>
                <input id="student-batch" type="text" name="batch" placeholder="e.g. 2081 BS">
            </div>
            <div class="field">
                <label for="student-password">Password *</label>
                <input id="student-password" type="password" name="password" required>
            </div>
            <button type="submit" name="add_student" class="btn" style="width:100%;">Add Student</button>
        </form>
    </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>