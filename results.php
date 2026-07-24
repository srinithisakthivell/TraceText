<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/similarity.php';
ensureAuthSchema($conn);
requireTeacher();
$pageTitle = 'Case File';

$assignmentId = intval($_GET['assignment_id'] ?? 0);
$checked = isset($_GET['checked']) ? intval($_GET['checked']) : null;
$viewPair = isset($_GET['pair']) ? intval($_GET['pair']) : null;

$assignStmt = $conn->prepare('SELECT title, threshold FROM assignments WHERE id = ?');
$assignStmt->bind_param('i', $assignmentId);
$assignStmt->execute();
$assignment = $assignStmt->get_result()->fetch_assoc();
$assignStmt->close();
if (!$assignment) { die('Case not found.'); }

$sql = "SELECT r.*, 
               s1.id AS s1_id, s1.submission_text AS s1_text, st1.name AS s1_name,
               s2.id AS s2_id, s2.submission_text AS s2_text, st2.name AS s2_name
        FROM similarity_results r
        JOIN submissions s1 ON r.submission1_id = s1.id
        JOIN submissions s2 ON r.submission2_id = s2.id
        JOIN students st1 ON s1.student_id = st1.id
        JOIN students st2 ON s2.student_id = st2.id
        WHERE r.assignment_id = ?
        ORDER BY r.final_score DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $assignmentId);
$stmt->execute();
$results = $stmt->get_result();
$rows = [];
while ($r = $results->fetch_assoc()) { $rows[] = $r; }
$stmt->close();

$overallRisk = 0;
$highCount = 0; $modCount = 0; $lowCount = 0;
foreach ($rows as $r) {
    if ($r['final_score'] > $overallRisk) $overallRisk = $r['final_score'];
    $label = riskLabel($r['final_score']);
    if ($label === 'High') $highCount++;
    elseif ($label === 'Moderate') $modCount++;
    else $lowCount++;
}
$avgKeyword = $rows ? array_sum(array_column($rows, 'keyword_score')) / count($rows) : 0;
$avgPhrase = $rows ? array_sum(array_column($rows, 'phrase_score')) / count($rows) : 0;
$avgSentence = $rows ? array_sum(array_column($rows, 'sentence_score')) / count($rows) : 0;
$avgStructural = $rows ? array_sum(array_column($rows, 'structural_score')) / count($rows) : 0;

// ---------- build node list for the similarity map ----------
$nodes = []; // submission_id => name
foreach ($rows as $r) {
    $nodes[$r['s1_id']] = $r['s1_name'];
    $nodes[$r['s2_id']] = $r['s2_name'];
}
$nodeIds = array_keys($nodes);
$n = count($nodeIds);

require_once 'includes/header.php';
?>

<span class="case-tag">Case #<?php echo str_pad($assignmentId, 3, '0', STR_PAD_LEFT); ?> · Evidence Review</span>
<p class="subtitle"><a href="admin.php">&larr; Back to Investigation Desk</a></p>
<h1><?php echo strtoupper(htmlspecialchars($assignment['title'])); ?></h1>

<?php if ($checked !== null): ?>
    <div class="alert alert-success">Analysis complete — <?php echo $checked; ?> pair(s) compared against a <?php echo (int)$assignment['threshold']; ?>% flagging threshold.</div>
<?php endif; ?>

<?php if (empty($rows)): ?>
    <div class="card empty-state">No evidence yet. Run the analysis from the Investigation Desk.</div>
<?php else: ?>

<div class="report-overview">
    <div class="risk-meter-card <?php echo riskClass($overallRisk); ?>">
        <div class="risk-meter">
            <svg viewBox="0 0 120 120">
                <circle cx="60" cy="60" r="50" class="meter-track"></circle>
                <circle cx="60" cy="60" r="50" class="meter-fill" style="stroke-dasharray: <?php echo round($overallRisk * 3.14); ?> 314;"></circle>
            </svg>
            <div class="meter-label">
                <span class="meter-score"><?php echo number_format($overallRisk, 0); ?>%</span>
                <span class="meter-tag">Overall Risk: <?php echo strtoupper(riskLabel($overallRisk)); ?></span>
            </div>
        </div>
        <div class="risk-breakdown">
            <span class="rb-high"><?php echo $highCount; ?> High</span>
            <span class="rb-mod"><?php echo $modCount; ?> Review</span>
            <span class="rb-low"><?php echo $lowCount; ?> Low</span>
        </div>
    </div>

    <div class="signal-cards">
        <div class="signal-card">
            <span class="signal-label">Words</span>
            <span class="signal-value"><?php echo number_format($avgKeyword, 0); ?>%</span>
            <div class="signal-bar"><div style="width: <?php echo min(100, $avgKeyword); ?>%"></div></div>
        </div>
        <div class="signal-card">
            <span class="signal-label">Phrases</span>
            <span class="signal-value"><?php echo number_format($avgPhrase, 0); ?>%</span>
            <div class="signal-bar"><div style="width: <?php echo min(100, $avgPhrase); ?>%"></div></div>
        </div>
        <div class="signal-card">
            <span class="signal-label">Sentences</span>
            <span class="signal-value"><?php echo number_format($avgSentence, 0); ?>%</span>
            <div class="signal-bar"><div style="width: <?php echo min(100, $avgSentence); ?>%"></div></div>
        </div>
        <div class="signal-card">
            <span class="signal-label">Structure</span>
            <span class="signal-value"><?php echo number_format($avgStructural, 0); ?>%</span>
            <div class="signal-bar"><div style="width: <?php echo min(100, $avgStructural); ?>%"></div></div>
        </div>
    </div>
</div>

<section class="map-section">
    <h2>Similarity Map</h2>
    <p class="map-note">Every line is a submission pair. Thicker, redder lines mean higher risk — click a line to open its evidence.</p>
    <div class="similarity-map">
        <?php
        $viewW = 560; $viewH = 440;
        $cx = $viewW / 2; $cy = $viewH / 2 + 10;
        $radius = min($viewW, $viewH) / 2 - 70;
        $pos = [];
        $i = 0;
        foreach ($nodeIds as $nid) {
            $angle = (2 * M_PI * $i / max(1, $n)) - (M_PI / 2);
            $pos[$nid] = [
                'x' => $cx + $radius * cos($angle),
                'y' => $cy + $radius * sin($angle),
            ];
            $i++;
        }
        ?>
        <svg viewBox="0 0 <?php echo $viewW; ?> <?php echo $viewH; ?>" xmlns="http://www.w3.org/2000/svg">
            <?php foreach ($rows as $r):
                $p1 = $pos[$r['s1_id']]; $p2 = $pos[$r['s2_id']];
                $midX = ($p1['x'] + $p2['x']) / 2; $midY = ($p1['y'] + $p2['y']) / 2;
                $score = $r['final_score'];
                $label = riskLabel($score);
                $color = $label === 'High' ? 'var(--high)' : ($label === 'Moderate' ? 'var(--review)' : 'var(--low)');
                $width = $label === 'High' ? 3 : ($label === 'Moderate' ? 2 : 1);
            ?>
                <a href="results.php?assignment_id=<?php echo $assignmentId; ?>&pair=<?php echo $r['id']; ?>#detail" class="map-edge">
                    <line x1="<?php echo $p1['x']; ?>" y1="<?php echo $p1['y']; ?>" x2="<?php echo $p2['x']; ?>" y2="<?php echo $p2['y']; ?>"
                          stroke="<?php echo $color; ?>" stroke-width="<?php echo $width; ?>" opacity="0.85"></line>
                    <rect x="<?php echo $midX - 20; ?>" y="<?php echo $midY - 9; ?>" width="40" height="16" class="map-edge-label-bg"></rect>
                    <text x="<?php echo $midX; ?>" y="<?php echo $midY + 3; ?>" text-anchor="middle" class="map-edge-label" fill="<?php echo $color; ?>"><?php echo number_format($score, 0); ?>%</text>
                </a>
            <?php endforeach; ?>

            <?php foreach ($nodeIds as $nid): $p = $pos[$nid]; ?>
                <g class="map-node">
                    <circle cx="<?php echo $p['x']; ?>" cy="<?php echo $p['y']; ?>" r="26"></circle>
                    <text x="<?php echo $p['x']; ?>" y="<?php echo $p['y'] + 4; ?>" text-anchor="middle"><?php echo htmlspecialchars(mb_strtoupper(explode(' ', $nodes[$nid])[0])); ?></text>
                </g>
            <?php endforeach; ?>
        </svg>
    </div>
</section>

<div class="report-toolbar">
    <input type="text" id="studentSearch" placeholder="Search by student name..." class="search-input">
    <div class="filter-pills" id="filterPills">
        <button class="pill active" data-filter="all">All</button>
        <button class="pill" data-filter="Low">Low</button>
        <button class="pill" data-filter="Moderate">Review</button>
        <button class="pill" data-filter="High">High</button>
    </div>
</div>

<h2 class="evidence-title">Evidence Log</h2>
<table class="results-table" id="resultsTable">
    <thead>
        <tr>
            <th>Student A</th>
            <th>Student B</th>
            <th>Risk Score</th>
            <th>Verdict</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $r):
        $label = riskLabel($r['final_score']);
    ?>
        <tr class="<?php echo riskClass($r['final_score']); ?>" data-level="<?php echo $label; ?>" data-names="<?php echo htmlspecialchars(strtolower($r['s1_name'] . ' ' . $r['s2_name'])); ?>">
            <td><?php echo htmlspecialchars($r['s1_name']); ?></td>
            <td><?php echo htmlspecialchars($r['s2_name']); ?></td>
            <td class="score-cell"><?php echo number_format($r['final_score'], 1); ?>%</td>
            <td><span class="stamp stamp-<?php echo strtolower($label); ?>"><?php echo $label === 'Moderate' ? 'Review' : $label; ?></span></td>
            <td><a href="results.php?assignment_id=<?php echo $assignmentId; ?>&pair=<?php echo $r['id']; ?>#detail">Open Evidence →</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php
if ($viewPair) {
    $detail = null;
    foreach ($rows as $r) {
        if ($r['id'] == $viewPair) { $detail = $r; break; }
    }
    if ($detail) {
        $phrases = getMatchingPhrases($detail['s1_text'], $detail['s2_text']);
        [$phraseWords, $wordOnly] = getHighlightSets($detail['s1_text'], $detail['s2_text']);
        $fp = [
            'keyword' => $detail['keyword_score'], 'phrase' => $detail['phrase_score'],
            'sentence' => $detail['sentence_score'], 'structural' => $detail['structural_score'],
        ];
        $reasons = explainFlag($fp, count($phrases));
        $detailLabel = riskLabel($detail['final_score']);
        ?>
        <section id="detail" class="detail-report">
            <div class="detail-head">
                <h2>Evidence: <?php echo htmlspecialchars($detail['s1_name']); ?> vs <?php echo htmlspecialchars($detail['s2_name']); ?></h2>
                <span class="stamp stamp-<?php echo strtolower($detailLabel); ?>">
                    <?php echo number_format($detail['final_score'], 1); ?>% — <?php echo $detailLabel === 'Moderate' ? 'Review' : $detailLabel; ?>
                </span>
            </div>

            <div class="signal-cards">
                <div class="signal-card">
                    <span class="signal-label">Words</span>
                    <span class="signal-value"><?php echo number_format($detail['keyword_score'], 0); ?>%</span>
                    <div class="signal-bar"><div style="width: <?php echo min(100, $detail['keyword_score']); ?>%"></div></div>
                </div>
                <div class="signal-card">
                    <span class="signal-label">Phrases</span>
                    <span class="signal-value"><?php echo number_format($detail['phrase_score'], 0); ?>%</span>
                    <div class="signal-bar"><div style="width: <?php echo min(100, $detail['phrase_score']); ?>%"></div></div>
                </div>
                <div class="signal-card">
                    <span class="signal-label">Sentences</span>
                    <span class="signal-value"><?php echo number_format($detail['sentence_score'], 0); ?>%</span>
                    <div class="signal-bar"><div style="width: <?php echo min(100, $detail['sentence_score']); ?>%"></div></div>
                </div>
                <div class="signal-card">
                    <span class="signal-label">Structure</span>
                    <span class="signal-value"><?php echo number_format($detail['structural_score'], 0); ?>%</span>
                    <div class="signal-bar"><div style="width: <?php echo min(100, $detail['structural_score']); ?>%"></div></div>
                </div>
            </div>

            <div class="why-panel">
                <h4>Investigator's Note — Why was this flagged?</h4>
                <p><?php echo $detail['flagged'] ? 'High risk because ' . implode(', ', $reasons) . '.' : 'Not flagged — signals stayed below the case threshold.'; ?></p>
                <?php if (!empty($phrases)): ?>
                <div class="phrase-list">
                    <?php foreach (array_slice($phrases, 0, 8) as $p): ?>
                        <span class="phrase-chip">"<?php echo htmlspecialchars($p); ?>"</span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="legend">
                <span><mark class="hl-phrase">phrase match</mark></span>
                <span><mark class="hl-word">word overlap</mark></span>
            </div>

            <div class="compare-grid">
                <div class="compare-col">
                    <h4>Exhibit A — <?php echo htmlspecialchars($detail['s1_name']); ?></h4>
                    <div class="text-box"><?php echo highlightText($detail['s1_text'], $phraseWords, $wordOnly); ?></div>
                </div>
                <div class="compare-col">
                    <h4>Exhibit B — <?php echo htmlspecialchars($detail['s2_name']); ?></h4>
                    <div class="text-box"><?php echo highlightText($detail['s2_text'], $phraseWords, $wordOnly); ?></div>
                </div>
            </div>
        </section>
        <?php
    }
}
endif;

require_once 'includes/footer.php';
?>
