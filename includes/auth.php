<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function columnExists($conn, $table, $column) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS found
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?");
    $stmt->bind_param('ss', $table, $column);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int)$row['found'] > 0;
}

function indexExists($conn, $table, $indexName) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS found
        FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND INDEX_NAME = ?");
    $stmt->bind_param('ss', $table, $indexName);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int)$row['found'] > 0;
}

function ensureAuthSchema($conn) {
    $conn->query("SELECT GET_LOCK('tracetext_auth_schema_upgrade', 10)");

    $conn->query("CREATE TABLE IF NOT EXISTS teachers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(120) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    if (!columnExists($conn, 'students', 'password_hash')) {
        $conn->query("ALTER TABLE students ADD COLUMN password_hash VARCHAR(255) NULL AFTER roll_no");
    }
    if (!columnExists($conn, 'students', 'created_at')) {
        $conn->query("ALTER TABLE students ADD COLUMN created_at DATETIME DEFAULT CURRENT_TIMESTAMP");
    }
    if (!columnExists($conn, 'submissions', 'original_file')) {
        $conn->query("ALTER TABLE submissions ADD COLUMN original_file VARCHAR(255) NULL AFTER submission_text");
    }
    if (!columnExists($conn, 'submissions', 'stored_file')) {
        $conn->query("ALTER TABLE submissions ADD COLUMN stored_file VARCHAR(255) NULL AFTER original_file");
    }
    if (!indexExists($conn, 'submissions', 'uniq_student_assignment')) {
        $dupes = $conn->query("SELECT student_id, assignment_id
            FROM submissions
            GROUP BY student_id, assignment_id
            HAVING COUNT(*) > 1");

        while ($dupe = $dupes->fetch_assoc()) {
            $studentId = (int)$dupe['student_id'];
            $assignmentId = (int)$dupe['assignment_id'];
            $keepStmt = $conn->prepare("SELECT id FROM submissions
                WHERE student_id = ? AND assignment_id = ?
                ORDER BY submitted_at DESC, id DESC
                LIMIT 1");
            $keepStmt->bind_param('ii', $studentId, $assignmentId);
            $keepStmt->execute();
            $keep = $keepStmt->get_result()->fetch_assoc();
            $keepStmt->close();

            if ($keep) {
                $keepId = (int)$keep['id'];
                $deleteStmt = $conn->prepare('DELETE FROM submissions WHERE student_id = ? AND assignment_id = ? AND id <> ?');
                $deleteStmt->bind_param('iii', $studentId, $assignmentId, $keepId);
                $deleteStmt->execute();
                $deleteStmt->close();
            }
        }

        $conn->query("ALTER TABLE submissions ADD UNIQUE KEY uniq_student_assignment (student_id, assignment_id)");
    }

    $teacherEmail = 'teacher@tracetext.local';
    $stmt = $conn->prepare('SELECT id FROM teachers WHERE email = ?');
    $stmt->bind_param('s', $teacherEmail);
    $stmt->execute();
    $teacherExists = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$teacherExists) {
        $name = 'Demo Teacher';
        $hash = password_hash('teacher123', PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO teachers (name, email, password_hash) VALUES (?, ?, ?)');
        $stmt->bind_param('sss', $name, $teacherEmail, $hash);
        $stmt->execute();
        $stmt->close();
    }

    $defaultStudentHash = password_hash('student123', PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE students SET password_hash = ? WHERE password_hash IS NULL OR password_hash = ''");
    $stmt->bind_param('s', $defaultStudentHash);
    $stmt->execute();
    $stmt->close();

    $conn->query("SELECT RELEASE_LOCK('tracetext_auth_schema_upgrade')");
}

function currentUserRole() {
    return $_SESSION['role'] ?? null;
}

function currentStudentId() {
    return $_SESSION['student_id'] ?? null;
}

function currentTeacherId() {
    return $_SESSION['teacher_id'] ?? null;
}

function currentUserName() {
    return $_SESSION['user_name'] ?? '';
}

function requireStudent() {
    if (currentUserRole() !== 'student' || !currentStudentId()) {
        header('Location: login.php?role=student&next=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function requireTeacher() {
    if (currentUserRole() !== 'teacher' || !currentTeacherId()) {
        header('Location: login.php?role=teacher&next=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function redirectAfterLogin($fallback) {
    $next = $_POST['next'] ?? $_GET['next'] ?? '';
    if ($next !== '' && strpos($next, '/') === 0) {
        header('Location: ' . $next);
    } else {
        header('Location: ' . $fallback);
    }
    exit;
}
