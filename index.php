<?php
require_once 'includes/config.php';
$pageTitle = 'TraceText — Are These Submissions Too Similar?';
$bodyClass = 'landing';

$stats = $conn->query("SELECT
    (SELECT COUNT(*) FROM assignments) AS assignments,
    (SELECT COUNT(*) FROM submissions) AS submissions,
    (SELECT COUNT(*) FROM similarity_results WHERE flagged = 1) AS flagged")->fetch_assoc();

require_once 'includes/header.php';
?>

<section class="hero">
    <span class="case-tag">TraceText Case File · Open Investigation</span>
    <h1>Are these two submissions too similar?</h1>
    <p class="hero-sub">TraceText builds a similarity fingerprint from four independent signals — words, phrases,
    sentences, and structure — instead of guessing from a single overlap score.</p>

    <div class="evidence-board">
        <div class="doc-slip doc-a">
            <span class="doc-label">Exhibit A — Submission #014</span>
            "...rising temperatures, melting ice caps, and extreme weather events are direct consequences
            of human activity, especially the burning of fossil fuels..."
        </div>
        <div class="fingerprint-node">
            <span class="fp-score">76%</span>
            <span class="fp-label">Match</span>
        </div>
        <div class="doc-slip doc-b">
            <span class="doc-label">Exhibit B — Submission #017</span>
            "...rising global temperatures, melting glaciers, and extreme weather are direct results
            of human activity, particularly the burning of fossil fuels..."
        </div>
    </div>

    <div class="signal-strip">
        <span>WORDS <strong>64%</strong></span>
        <span>PHRASES <strong>82%</strong></span>
        <span>SENTENCES <strong>58%</strong></span>
        <span>STRUCTURE <strong>71%</strong></span>
    </div>

    <div class="hero-actions">
        <a href="login.php?role=teacher&next=/PlagiarCheck/admin.php" class="btn btn-primary btn-lg">Open Investigation Desk</a>
        <a href="login.php?role=student&next=/PlagiarCheck/submit.php" class="btn btn-outline btn-lg">Submit Work</a>
    </div>
</section>

<section class="features">
    <div class="feature-card">
        <div class="feature-icon">TXT</div>
        <h3>Phrase Detection</h3>
        <p>3 and 4-word n-gram matching surfaces copied phrasing, not just shared vocabulary.</p>
    </div>
    <div class="feature-card">
        <div class="feature-icon">AI</div>
        <h3>Multi-Signal Scoring</h3>
        <p>Keyword, phrase, sentence, and structural signals combine into one weighted risk score.</p>
    </div>
    <div class="feature-card">
        <div class="feature-icon">MAP</div>
        <h3>Evidence-Style Comparison</h3>
        <p>A document-style side-by-side view highlights exact phrase matches vs. loose word overlap.</p>
    </div>
    <div class="feature-card">
        <div class="feature-icon">ID</div>
        <h3>Unique Roll Lock</h3>
        <p>Roll numbers are unique, so students cannot create repeated accounts for repeated attempts.</p>
    </div>
    <div class="feature-card">
        <div class="feature-icon">1X</div>
        <h3>One Active Submission</h3>
        <p>A student can resubmit, but the previous file is replaced instead of creating duplicate records.</p>
    </div>
    <div class="feature-card">
        <div class="feature-icon">T</div>
        <h3>Teacher Workspace</h3>
        <p>Assignment management, analysis, and evidence review stay inside the teacher workspace.</p>
    </div>
</section>

<section class="how-it-works">
    <h2>How the fingerprint is built</h2>
    <div class="formula-card">
        <span class="formula-term">30% KEYWORD OVERLAP</span>
        <span class="formula-plus">+</span>
        <span class="formula-term">40% PHRASE OVERLAP</span>
        <span class="formula-plus">+</span>
        <span class="formula-term">20% SENTENCE SIMILARITY</span>
        <span class="formula-plus">+</span>
        <span class="formula-term">10% STRUCTURAL SIMILARITY</span>
    </div>
    <p class="formula-note">Each case can also set its own flagging threshold, so a creative-writing brief
    and a lab-report template don't need to share one rigid cutoff.
    Right now this case system holds <strong><?php echo (int)$stats['assignments']; ?> open case(s)</strong>,
    <strong><?php echo (int)$stats['submissions']; ?> submitted document(s)</strong>, and
    <strong><?php echo (int)$stats['flagged']; ?> flagged pair(s)</strong> awaiting review.</p>
</section>

<?php require_once 'includes/footer.php'; ?>
