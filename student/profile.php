<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_role('student');

$uid = (int)$_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$sem = (int)$user['semester'];
$c_stmt = $conn->prepare("
    SELECT c.course_code, c.title,
        (SELECT COUNT(*) FROM assignments a WHERE a.course_id = c.id) AS total_assignments,
        (SELECT COUNT(*) FROM submissions s
         JOIN assignments a ON s.assignment_id = a.id
         WHERE a.course_id = c.id AND s.student_id = ? AND s.status = 'approved') AS approved_assignments,
        (SELECT COUNT(*) FROM attendance att WHERE att.course_id = c.id AND att.student_id = ?) AS total_classes,
        (SELECT COUNT(*) FROM attendance att WHERE att.course_id = c.id AND att.student_id = ? AND att.status = 'present') AS present_classes
    FROM courses c
    WHERE c.semester = ?
    ORDER BY c.course_code
");
$c_stmt->bind_param("iiii", $uid, $uid, $uid, $sem);
$c_stmt->execute();
$subjects = $c_stmt->get_result();

include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h2>Student Profile</h2>
        <p class="page-sub">Your enrollment details and a semester summary of assignment and attendance progress.</p>
    </div>
</div>

<div class="profile-layout">
    <section class="card panel" aria-labelledby="profile-details-title">
        <div class="panel-head">
            <div>
                <h3 id="profile-details-title">Enrollment details</h3>
                <p>Issued by the college administration office.</p>
            </div>
        </div>
        <div class="profile-card">
            <div class="detail-row">
                <strong>Name</strong>
                <span class="detail-value"><?= e($user['name']) ?></span>
            </div>
            <div class="detail-row">
                <strong>Email</strong>
                <span class="detail-value"><?= e($user['email']) ?></span>
            </div>
            <div class="detail-row">
                <strong>Roll No</strong>
                <span class="detail-value"><?= e($user['roll_no'] ?: 'Not assigned yet') ?></span>
            </div>
            <div class="detail-row">
                <strong>TU Reg No</strong>
                <span class="detail-value"><?= e($user['tu_reg_no'] ?: 'Not assigned yet') ?></span>
            </div>
            <div class="detail-row">
                <strong>Batch</strong>
                <span class="detail-value"><?= e($user['batch'] ?: '-') ?></span>
            </div>
            <div class="detail-row">
                <strong>Current Semester</strong>
                <span class="detail-value">Semester <?= $sem ?></span>
            </div>
        </div>
    </section>

    <section class="card panel" aria-labelledby="subject-summary-title">
        <div class="panel-head">
            <div>
                <h3 id="subject-summary-title">Semester <?= $sem ?> — Subject Summary</h3>
                <p>Approved assignments and attendance for each registered subject.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table table-wide table-stack">
                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Subject</th>
                        <th>Assignments Completed</th>
                        <th>Attendance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($sub = $subjects->fetch_assoc()):
                        $total_cls = (int)$sub['total_classes'];
                        $present_cls = (int)$sub['present_classes'];
                        $att_pct = $total_cls > 0 ? round(($present_cls / $total_cls) * 100) : 0;
                        $low_att = ($total_cls > 0 && $att_pct < 75);
                    ?>
                    <tr>
                        <td data-label="Course Code" class="cell-code"><?= e($sub['course_code']) ?></td>
                        <td data-label="Subject" class="cell-strong"><?= e($sub['title']) ?></td>
                        <td data-label="Assignments Completed" class="cell-nowrap"><strong><?= (int)$sub['approved_assignments'] ?> / <?= (int)$sub['total_assignments'] ?></strong></td>
                        <td data-label="Attendance" class="cell-nowrap" style="<?= $low_att ? 'color:#dc2626; font-weight:bold;' : '' ?>">
                            <?= $present_cls ?> / <?= $total_cls ?> (<?= $att_pct ?>%)
                            <?= $low_att ? '— Low!' : '' ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
