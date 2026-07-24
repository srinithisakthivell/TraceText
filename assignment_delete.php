<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
ensureAuthSchema($conn);
requireTeacher();

$id = intval($_GET['id'] ?? 0);
if ($id > 0) {
    // Foreign keys are ON DELETE CASCADE, so submissions + similarity_results clean up automatically
    $stmt = $conn->prepare('DELETE FROM assignments WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
}

header('Location: admin.php');
exit;
