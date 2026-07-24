<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
ensureAuthSchema($conn);
requireTeacher();
$pageTitle = 'Investigation Desk';

$statsRow = $conn->query("SELECT
    (SELECT COUNT(*) FROM assignments) AS total_assignments,
    (SELECT COUNT(*) FROM submissions) AS total_submissions,
    (SELECT COUNT(*) FROM students) AS total_students,
    (SELECT COUNT(*) FROM similarity_results WHERE flagged = 1) AS total_flagged,
    (SELECT COALESCE(MAX(final_score), 0) FROM similarity_results) AS highest_match")->fetch_assoc();

$sql = "SELECT a.id, a.title, a.deadline, a.threshold,
               COUNT(DISTINCT s.id) AS submission_count,
               (SELECT COUNT(*) FROM similarity_results r WHERE r.assignment_id = a.id AND r.flagged = 1) AS flagged_count,
               (SELECT COALESCE(MAX(r2.final_score), 0) FROM similarity_results r2 WHERE r2.assignment_id = a.id) AS top_score
        FROM assignments a
        LEFT JOIN submissions s ON s.assignment_id = a.id
        GROUP BY a.id
        ORDER BY a.deadline DESC";
$assignments = $conn->query($sql);

require_once 'includes/header.php';
?>

<div class="workspace-head">
    <div>
        <div class="caseboard-title">Caseboard / CS-2026</div>
        <h1>Teacher Investigation Desk</h1>
        <p class="subtitle">Open new cases, run analysis, and review flagged evidence.</p>
    </div>
    <a href="assignment_form.php" class="btn btn-primary">+ Open New Case</a>
</div>

<div class="stat-cards">
    <div class="stat-card">
        <span class="stat-value"><?php echo (int)$statsRow['total_assignments']; ?></span>
        <span class="stat-label">Open Cases</span>
    </div>
    <div class="stat-card">
        <span class="stat-value"><?php echo (int)$statsRow['total_submissions']; ?></span>
        <span class="stat-label">Active Submissions</span>
    </div>
    <div class="stat-card">
        <span class="stat-value"><?php echo (int)$statsRow['total_students']; ?></span>
        <span class="stat-label">Registered Students</span>
    </div>
    <div class="stat-card stat-card-flag">
        <span class="stat-value"><?php echo (int)$statsRow['total_flagged']; ?></span>
        <span class="stat-label">Need Review</span>
    </div>
    <div class="stat-card stat-card-high">
        <span class="stat-value"><?php echo number_format($statsRow['highest_match'], 0); ?>%</span>
        <span class="stat-label">Highest Match</span>
    </div>
</div>

<div class="grid">
<?php if ($assignments->num_rows === 0): ?>
    <div class="card empty-state">No cases opened yet. Click <strong>+ Open New Case</strong> to start one.</div>
<?php endif; ?>
<?php $caseNum = 1; while ($a = $assignments->fetch_assoc()): ?>
    <div class="case-folder">
        <span class="case-number">CASE #<?php echo str_pad($a['id'], 3, '0', STR_PAD_LEFT); ?></span>
        <div class="assignment-card-head">
            <h3><?php echo strtoupper(htmlspecialchars($a['title'])); ?></h3>
            <span class="badge badge-threshold">Threshold <?php echo (int)$a['threshold']; ?>%</span>
        </div>
        <p class="case-deadline">Deadline: <?php echo date('d M Y, h:i A', strtotime($a['deadline'])); ?></p>

        <div class="case-meta">
            <span><?php echo (int)$a['submission_count']; ?> submissions</span>
            <span class="<?php echo $a['flagged_count'] > 0 ? 'flag-text' : ''; ?>"><?php echo (int)$a['flagged_count']; ?> suspicious pairs</span>
            <span>Top match <?php echo number_format($a['top_score'], 0); ?>%</span>
        </div>

        <div class="card-actions">
            <a class="btn btn-primary btn-sm" href="check.php?assignment_id=<?php echo $a['id']; ?>">Run Analysis</a>
            <a class="btn btn-secondary btn-sm" href="results.php?assignment_id=<?php echo $a['id']; ?>">Open Case →</a>
            <a class="btn btn-ghost btn-sm" href="assignment_form.php?id=<?php echo $a['id']; ?>">Edit</a>
            <a class="btn btn-ghost btn-sm btn-danger-text" href="assignment_delete.php?id=<?php echo $a['id']; ?>"
               onclick="return confirm('Delete this case and all its submissions/evidence?');">Delete</a>
        </div>
    </div>
<?php $caseNum++; endwhile; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
