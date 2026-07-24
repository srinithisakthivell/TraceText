<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/similarity.php';
ensureAuthSchema($conn);
requireTeacher();

$assignmentId = intval($_GET['assignment_id'] ?? 0);
if ($assignmentId <= 0) {
    die('Invalid assignment.');
}

$aStmt = $conn->prepare('SELECT threshold FROM assignments WHERE id = ?');
$aStmt->bind_param('i', $assignmentId);
$aStmt->execute();
$assignment = $aStmt->get_result()->fetch_assoc();
$aStmt->close();
if (!$assignment) {
    die('Assignment not found.');
}
$threshold = (int)$assignment['threshold'];

$stmt = $conn->prepare('SELECT id, submission_text FROM submissions WHERE assignment_id = ?');
$stmt->bind_param('i', $assignmentId);
$stmt->execute();
$res = $stmt->get_result();
$submissions = [];
while ($row = $res->fetch_assoc()) { $submissions[] = $row; }
$stmt->close();

// Clear previous results so re-running doesn't duplicate rows
$del = $conn->prepare('DELETE FROM similarity_results WHERE assignment_id = ?');
$del->bind_param('i', $assignmentId);
$del->execute();
$del->close();

$insert = $conn->prepare('INSERT INTO similarity_results
    (assignment_id, submission1_id, submission2_id, keyword_score, phrase_score, sentence_score, structural_score, final_score, flagged)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');

$count = count($submissions);
$pairsChecked = 0;

for ($i = 0; $i < $count; $i++) {
    for ($j = $i + 1; $j < $count; $j++) {
        $fp = similarityFingerprint($submissions[$i]['submission_text'], $submissions[$j]['submission_text']);
        $flagged = $fp['final'] >= $threshold ? 1 : 0;

        $sub1 = $submissions[$i]['id'];
        $sub2 = $submissions[$j]['id'];
        $insert->bind_param('iiidddddi', $assignmentId, $sub1, $sub2,
            $fp['keyword'], $fp['phrase'], $fp['sentence'], $fp['structural'], $fp['final'], $flagged);
        $insert->execute();
        $pairsChecked++;
    }
}
$insert->close();

header('Location: results.php?assignment_id=' . $assignmentId . '&checked=' . $pairsChecked);
exit;
