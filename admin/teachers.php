<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_role('admin');

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $del = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'teacher'");
    $del->bind_param("i", $id);
    $del->execute();
    header("Location: teachers.php");
    exit;
}

$msg = "";
$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = "teacher";

    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $pass, $role);
    if ($stmt->execute()) {
        $msg = "Teacher added.";
    } else {
        $error = "Email already exists.";
    }
}

$list = $conn->query("SELECT id, name, email FROM users WHERE role = 'teacher' ORDER BY name");
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h2>Manage Teachers</h2>
        <p class="page-sub">Add teacher accounts and review the faculty directory.</p>
    </div>
</div>
<?php if ($msg): ?><div class="alert success" role="status"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg><span><?= e($msg) ?></span></div><?php endif; ?>
<?php if ($error): ?><div class="alert error" role="alert"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg><span><?= e($error) ?></span></div><?php endif; ?>

<div class="layout-aside">
    <section class="card panel" aria-labelledby="teacher-directory-title">
        <div class="panel-head">
            <div>
                <h3 id="teacher-directory-title">Teacher directory</h3>
                <p>Everyone who can be assigned to a course.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table table-stack">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th class="cell-actions">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $list->fetch_assoc()): ?>
                    <tr>
                        <td data-label="Name" class="cell-strong"><?= e($row['name']) ?></td>
                        <td data-label="Email"><?= e($row['email']) ?></td>
                        <td class="cell-actions" data-label="Action">
                            <a href="teachers.php?delete=<?= $row['id'] ?>" class="btn-sm btn-danger" onclick="return confirm('Remove this teacher?')">Delete</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card form-card" aria-labelledby="add-teacher-title">
        <h3 id="add-teacher-title">Add Teacher</h3>
        <form method="POST" style="display:flex; flex-direction:column; gap:14px;">
            <div class="field">
                <label for="teacher-name">Full Name</label>
                <input id="teacher-name" type="text" name="name" required>
            </div>
            <div class="field">
                <label for="teacher-email">Email</label>
                <input id="teacher-email" type="email" name="email" required>
            </div>
            <div class="field">
                <label for="teacher-password">Password</label>
                <input id="teacher-password" type="password" name="password" required>
            </div>
            <button type="submit" class="btn" style="width:100%;">Add Teacher</button>
        </form>
    </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>