<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
ensureAuthSchema($conn);

$role = $_GET['role'] ?? 'student';
$role = in_array($role, ['student', 'teacher'], true) ? $role : 'student';
$pageTitle = $role === 'teacher' ? 'Teacher Login' : 'Student Login';
$next = $_GET['next'] ?? '';
$errorMsg = '';
$successMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';
    $role = $_POST['role'] ?? 'student';
    $next = $_POST['next'] ?? '';

    if ($action === 'register_student') {
        $name = trim($_POST['name'] ?? '');
        $roll = strtoupper(trim($_POST['roll_no'] ?? ''));
        $password = $_POST['password'] ?? '';

        if ($name === '' || $roll === '' || strlen($password) < 6) {
            $errorMsg = 'Use your name, roll number, and a password of at least 6 characters.';
        } else {
            $stmt = $conn->prepare('SELECT id FROM students WHERE roll_no = ?');
            $stmt->bind_param('s', $roll);
            $stmt->execute();
            $existing = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($existing) {
                $errorMsg = 'This roll number already has an account. Please log in instead of creating another user.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('INSERT INTO students (name, roll_no, password_hash) VALUES (?, ?, ?)');
                $stmt->bind_param('sss', $name, $roll, $hash);
                $stmt->execute();
                $_SESSION['role'] = 'student';
                $_SESSION['student_id'] = $stmt->insert_id;
                $_SESSION['user_name'] = $name;
                $stmt->close();
                redirectAfterLogin('submit.php');
            }
        }
    } elseif ($role === 'teacher') {
        $email = strtolower(trim($_POST['teacher_email'] ?? ''));
        $password = $_POST['teacher_password'] ?? '';

        $stmt = $conn->prepare('SELECT id, name, password_hash FROM teachers WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $teacher = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($teacher && password_verify($password, $teacher['password_hash'])) {
            $_SESSION['role'] = 'teacher';
            $_SESSION['teacher_id'] = $teacher['id'];
            $_SESSION['user_name'] = $teacher['name'];
            redirectAfterLogin('admin.php');
        } else {
            $errorMsg = 'Teacher email or password is incorrect.';
        }
    } else {
        $roll = strtoupper(trim($_POST['student_roll_no'] ?? ''));
        $password = $_POST['student_login_password'] ?? '';

        $stmt = $conn->prepare('SELECT id, name, password_hash FROM students WHERE roll_no = ?');
        $stmt->bind_param('s', $roll);
        $stmt->execute();
        $student = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($student && password_verify($password, $student['password_hash'])) {
            $_SESSION['role'] = 'student';
            $_SESSION['student_id'] = $student['id'];
            $_SESSION['user_name'] = $student['name'];
            redirectAfterLogin('submit.php');
        } else {
            $errorMsg = 'Roll number or password is incorrect.';
        }
    }
}

require_once 'includes/header.php';
?>

<section class="login-shell login-<?php echo htmlspecialchars($role); ?>">
    <div class="login-intro">
        <span class="case-tag"><?php echo $role === 'teacher' ? 'Teacher Access' : 'Student Access'; ?></span>
        <h1><?php echo $role === 'teacher' ? 'Teacher Login' : 'Student Login'; ?></h1>
        <p class="subtitle"><?php echo $role === 'teacher' ? 'Manage assignments, run similarity analysis, and review evidence.' : 'Submit your assignment once, or replace your previous submission for the same assignment.'; ?></p>
        <div class="credential-card">
            <?php if ($role === 'teacher'): ?>
                <strong>Demo teacher:</strong> teacher@tracetext.local / teacher123
            <?php else: ?>
                <strong>Demo students:</strong> R101, R102, R103, R104 / student123
            <?php endif; ?>
        </div>
    </div>

    <div class="login-panel card">
        <?php if ($errorMsg): ?><div class="alert alert-error"><?php echo htmlspecialchars($errorMsg); ?></div><?php endif; ?>
        <?php if ($successMsg): ?><div class="alert alert-success"><?php echo htmlspecialchars($successMsg); ?></div><?php endif; ?>

        <?php if ($role === 'teacher'): ?>
            <form method="POST" class="form compact-form login-form" autocomplete="off">
                <input type="hidden" name="role" value="teacher">
                <input type="hidden" name="next" value="<?php echo htmlspecialchars($next); ?>">
                <label for="email">Teacher Email</label>
                <input type="email" name="teacher_email" id="email" value="" placeholder="teacher@tracetext.local" autocomplete="off" data-clear-login="true" required>
                <label for="teacher_password">Password</label>
                <input type="password" name="teacher_password" id="teacher_password" value="" autocomplete="new-password" data-clear-login="true" required>
                <button type="submit" class="btn btn-primary">Open Teacher Desk</button>
            </form>
        <?php else: ?>
            <form method="POST" class="form compact-form login-form" autocomplete="off">
                <input type="hidden" name="role" value="student">
                <input type="hidden" name="next" value="<?php echo htmlspecialchars($next); ?>">
                <label for="roll_no">Roll Number</label>
                <input type="text" name="student_roll_no" id="roll_no" value="" placeholder="R101" autocomplete="off" data-clear-login="true" required>
                <label for="student_password">Password</label>
                <input type="password" name="student_login_password" id="student_password" value="" autocomplete="new-password" data-clear-login="true" required>
                <button type="submit" class="btn btn-primary">Continue to Submit</button>
            </form>

            <div class="divider">New student?</div>
            <form method="POST" class="form compact-form register-form">
                <input type="hidden" name="action" value="register_student">
                <input type="hidden" name="role" value="student">
                <input type="hidden" name="next" value="<?php echo htmlspecialchars($next); ?>">
                <label for="name">Full Name</label>
                <input type="text" name="name" id="name" autocomplete="name" required>
                <label for="new_roll_no">Roll Number</label>
                <input type="text" name="roll_no" id="new_roll_no" value="" autocomplete="off" data-clear-login="true" required>
                <label for="new_password">Create Password</label>
                <input type="password" name="password" id="new_password" value="" autocomplete="new-password" data-clear-login="true" minlength="6" required>
                <button type="submit" class="btn btn-secondary">Create Student Account</button>
            </form>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
