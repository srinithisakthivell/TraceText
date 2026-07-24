<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
ensureAuthSchema($conn);
requireTeacher();

$editId = intval($_GET['id'] ?? 0);
$isEdit = $editId > 0;
$pageTitle = $isEdit ? 'Edit Case File' : 'Open New Case';

$title = '';
$description = '';
$deadline = date('Y-m-d\TH:i', strtotime('+7 days'));
$threshold = 40;
$errorMsg = '';

if ($isEdit) {
    $stmt = $conn->prepare('SELECT * FROM assignments WHERE id = ?');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) {
        die('Assignment not found.');
    }
    $title = $row['title'];
    $description = $row['description'];
    $deadline = date('Y-m-d\TH:i', strtotime($row['deadline']));
    $threshold = $row['threshold'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $deadlineInput = $_POST['deadline'] ?? '';
    $threshold = intval($_POST['threshold'] ?? 40);

    if ($title === '' || $deadlineInput === '') {
        $errorMsg = 'Title and deadline are required.';
    } else {
        $deadlineSql = date('Y-m-d H:i:s', strtotime($deadlineInput));
        $threshold = max(1, min(100, $threshold));

        if ($isEdit) {
            $stmt = $conn->prepare('UPDATE assignments SET title=?, description=?, deadline=?, threshold=? WHERE id=?');
            $stmt->bind_param('sssii', $title, $description, $deadlineSql, $threshold, $editId);
        } else {
            $stmt = $conn->prepare('INSERT INTO assignments (title, description, deadline, threshold) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('sssi', $title, $description, $deadlineSql, $threshold);
        }
        $stmt->execute();
        $stmt->close();
        header('Location: admin.php');
        exit;
    }
}

require_once 'includes/header.php';
?>

<span class="case-tag"><?php echo $isEdit ? 'Amend Case File' : 'New Case File'; ?></span>
<h1><?php echo $isEdit ? 'Edit Case' : 'Open New Case'; ?></h1>
<p class="subtitle"><a href="admin.php">&larr; Back to Investigation Desk</a></p>

<?php if ($errorMsg): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($errorMsg); ?></div>
<?php endif; ?>

<form method="POST" class="card form">
    <label for="title">Case Title / Topic</label>
    <input type="text" name="title" id="title" value="<?php echo htmlspecialchars($title); ?>" placeholder="e.g. Essay: Impact of Climate Change" required>

    <label for="description">Description / Instructions</label>
    <textarea name="description" id="description" rows="4" placeholder="Brief instructions for students..."><?php echo htmlspecialchars($description); ?></textarea>

    <div class="form-row">
        <div>
            <label for="deadline">Deadline</label>
            <input type="datetime-local" name="deadline" id="deadline" value="<?php echo htmlspecialchars($deadline); ?>" required>
        </div>
        <div>
            <label for="threshold">Flagging Threshold (%)</label>
            <input type="number" name="threshold" id="threshold" min="1" max="100" value="<?php echo (int)$threshold; ?>" required>
        </div>
    </div>

    <button type="submit" class="btn btn-primary"><?php echo $isEdit ? 'Save Changes' : 'Open Case'; ?></button>
</form>

<?php require_once 'includes/footer.php'; ?>
