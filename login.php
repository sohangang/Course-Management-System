<?php
require_once __DIR__ . '/includes/auth_check.php';
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $stmt = $conn->prepare("SELECT id, name, password, role, semester FROM users WHERE email = ?");
     $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['semester'] = $user['semester'];

        if ($user['role'] === 'admin') {
            header("Location: /cms/admin/dashboard.php");
        } elseif ($user['role'] === 'teacher') {
            header("Location: /cms/teacher/dashboard.php");
        } else {
            header("Location: /cms/student/dashboard.php");
        }
        exit;
    } else {
        $error = "Invalid email or password.";
    }
}
include __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
    <section class="card auth-card" aria-labelledby="signin-title">
        <div class="auth-mark" aria-hidden="true">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
        </div>
        <h2 id="signin-title">Sign in to your account</h2>
        <p class="auth-sub">Enter your college email and password to open your Course Management System workspace.</p>
        <?php if ($error): ?><div class="alert error" role="alert"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg><span><?= e($error) ?></span></div><?php endif; ?>
        <form method="POST" class="auth-form">
            <div class="field">
                <label for="login-email">Email</label>
                <input id="login-email" type="email" name="email" placeholder="name@college.edu.np" autocomplete="username" required>
            </div>
            <div class="field">
                <label for="login-password">Password</label>
                <input id="login-password" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn">Login</button>
        </form>
        <p class="auth-note">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
            <span>Accounts are issued by the <strong>college administration office</strong>. Contact the office if you need help signing in.</span>
        </p>
    </section>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
