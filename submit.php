<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
ensureAuthSchema($conn);
requireStudent();

$pageTitle = 'Submit Assignment';
$studentId = (int)currentStudentId();
$successMsg = '';
$errorMsg = '';

$studentStmt = $conn->prepare('SELECT name, roll_no FROM students WHERE id = ?');
$studentStmt->bind_param('i', $studentId);
$studentStmt->execute();
$student = $studentStmt->get_result()->fetch_assoc();
$studentStmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $assignmentId = intval($_POST['assignment_id'] ?? 0);
    $text = trim($_POST['submission_text'] ?? '');
    $storedFile = null;
    $originalFile = null;

    if (!empty($_FILES['submission_file']['name'])) {
        $upload = $_FILES['submission_file'];
        $allowed = ['txt', 'pdf', 'doc', 'docx'];
        $ext = strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));

        if ($upload['error'] !== UPLOAD_ERR_OK) {
            $errorMsg = 'File upload failed. Please try again.';
        } elseif (!in_array($ext, $allowed, true)) {
            $errorMsg = 'Upload a TXT, PDF, DOC, or DOCX file only.';
        } elseif ($upload['size'] > 5 * 1024 * 1024) {
            $errorMsg = 'File must be 5 MB or smaller.';
        } else {
            $uploadDir = __DIR__ . '/uploads/submissions';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }

            $safeName = 'student_' . $studentId . '_assignment_' . $assignmentId . '_' . time() . '.' . $ext;
            $destination = $uploadDir . '/' . $safeName;

            if (move_uploaded_file($upload['tmp_name'], $destination)) {
                $originalFile = basename($upload['name']);
                $storedFile = 'uploads/submissions/' . $safeName;
                if ($text === '' && $ext === 'txt') {
                    $text = trim(file_get_contents($destination));
                }
            } else {
                $errorMsg = 'Could not save the uploaded file.';
            }
        }
    }

    if ($errorMsg === '' && ($assignmentId <= 0 || $text === '')) {
        $errorMsg = 'Select an assignment and paste text for checking. TXT uploads can fill the text automatically.';
    }

    if ($errorMsg === '') {
        $oldStmt = $conn->prepare('SELECT id, stored_file, original_file FROM submissions WHERE student_id = ? AND assignment_id = ?');
        $oldStmt->bind_param('ii', $studentId, $assignmentId);
        $oldStmt->execute();
        $existingSubmission = $oldStmt->get_result()->fetch_assoc();
        $oldStmt->close();

        if ($existingSubmission && $storedFile === null) {
            $storedFile = $existingSubmission['stored_file'];
            $originalFile = $existingSubmission['original_file'];
        }

        if ($existingSubmission) {
            if ($storedFile !== $existingSubmission['stored_file'] && !empty($existingSubmission['stored_file'])) {
                $oldPath = __DIR__ . '/' . $existingSubmission['stored_file'];
                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }
            $stmt = $conn->prepare('UPDATE submissions SET submission_text = ?, original_file = ?, stored_file = ?, submitted_at = CURRENT_TIMESTAMP WHERE id = ?');
            $stmt->bind_param('sssi', $text, $originalFile, $storedFile, $existingSubmission['id']);
        } else {
            $stmt = $conn->prepare('INSERT INTO submissions (student_id, assignment_id, submission_text, original_file, stored_file) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('iisss', $studentId, $assignmentId, $text, $originalFile, $storedFile);
        }

        if ($stmt->execute()) {
            $clear = $conn->prepare('DELETE FROM similarity_results WHERE assignment_id = ?');
            $clear->bind_param('i', $assignmentId);
            $clear->execute();
            $clear->close();

            $successMsg = $existingSubmission
                ? 'Your previous submission was replaced successfully. The teacher can rerun analysis now.'
                : 'Assignment submitted successfully.';
        } else {
            $errorMsg = 'Something went wrong: ' . $conn->error;
        }
        $stmt->close();
    }
}

$assignments = $conn->query('SELECT id, title, deadline FROM assignments ORDER BY deadline DESC');

$previousStmt = $conn->prepare("SELECT s.assignment_id, s.submitted_at, s.original_file, a.title
    FROM submissions s
    JOIN assignments a ON a.id = s.assignment_id
    WHERE s.student_id = ?
    ORDER BY s.submitted_at DESC");
$previousStmt->bind_param('i', $studentId);
$previousStmt->execute();
$previousSubmissions = $previousStmt->get_result();

require_once 'includes/header.php';
?>

<span class="case-tag">Student Evidence Intake</span>
<h1>Submit Your Work</h1>
<p class="subtitle">Logged in as <strong><?php echo htmlspecialchars($student['name']); ?></strong>
(<?php echo htmlspecialchars($student['roll_no']); ?>). You can submit once per assignment; a new upload replaces your old one.</p>

<?php if ($successMsg): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($successMsg); ?></div>
<?php endif; ?>
<?php if ($errorMsg): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($errorMsg); ?></div>
<?php endif; ?>

<?php if ($assignments->num_rows === 0): ?>
    <div class="alert alert-error">No assignments have been opened yet. Ask your teacher to create one from the Teacher Desk.</div>
<?php endif; ?>

<div class="student-layout">
    <form method="POST" enctype="multipart/form-data" class="card form">
        <label for="assignment_id">Assignment</label>
        <select name="assignment_id" id="assignment_id" required>
            <option value="">-- Select an assignment --</option>
            <?php while ($a = $assignments->fetch_assoc()): ?>
                <option value="<?php echo $a['id']; ?>"><?php echo htmlspecialchars($a['title']); ?> (due <?php echo date('d M Y', strtotime($a['deadline'])); ?>)</option>
            <?php endwhile; ?>
        </select>

        <label for="submission_file">Attach File</label>
        <input type="file" name="submission_file" id="submission_file" accept=".txt,.pdf,.doc,.docx">
        <p class="field-note">TXT files can fill the text automatically. For PDF/DOC/DOCX, paste the readable text below for checking.</p>

        <label for="submission_text">Document Text</label>
        <textarea name="submission_text" id="submission_text" rows="10" placeholder="Paste or type your assignment text here..." required></textarea>
        <div class="word-count" id="wordCount">0 words</div>

        <button type="submit" class="btn btn-primary">Submit or Replace</button>
    </form>

    <aside class="card submission-status">
        <h3>Your Submission Status</h3>
        <?php if ($previousSubmissions->num_rows === 0): ?>
            <p class="muted-text">No submissions yet.</p>
        <?php else: ?>
            <?php while ($prev = $previousSubmissions->fetch_assoc()): ?>
                <div class="status-item">
                    <strong><?php echo htmlspecialchars($prev['title']); ?></strong>
                    <span><?php echo date('d M Y, h:i A', strtotime($prev['submitted_at'])); ?></span>
                    <em><?php echo $prev['original_file'] ? htmlspecialchars($prev['original_file']) : 'Text only'; ?></em>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </aside>
</div>

<?php
$previousStmt->close();
require_once 'includes/footer.php';
?>
