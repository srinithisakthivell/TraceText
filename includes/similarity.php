<?php
// TraceText Similarity Fingerprint Engine
// Final Risk Score = 30% keyword overlap + 40% phrase overlap + 20% sentence similarity + 10% structural similarity

$STOP_WORDS = ['the','is','a','an','and','of','to','in','it','on','for','with',
    'as','are','was','were','be','by','that','this','at','from','or','has',
    'have','had','not','but','their','its'];

// ---------- tokenizing helpers ----------

function cleanWords($text) {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9\s]/', ' ', $text);
    return array_values(array_filter(explode(' ', $text)));
}

function getWordSet($text) {
    global $STOP_WORDS;
    $words = array_diff(cleanWords($text), $STOP_WORDS);
    return array_values(array_unique($words));
}

function getSentences($text) {
    $text = trim($text);
    if ($text === '') return [];
    $parts = preg_split('/(?<=[.!?])\s+/', $text);
    return array_values(array_filter(array_map('trim', $parts)));
}

function getNgrams($text, $n) {
    $words = cleanWords($text); // keep stop words — phrasing matters here
    $grams = [];
    $count = count($words);
    for ($i = 0; $i <= $count - $n; $i++) {
        $grams[] = implode(' ', array_slice($words, $i, $n));
    }
    return array_values(array_unique($grams));
}

function jaccard(array $a, array $b) {
    if (empty($a) && empty($b)) return 0;
    $intersection = count(array_intersect($a, $b));
    $union = count(array_unique(array_merge($a, $b)));
    return $union > 0 ? ($intersection / $union) * 100 : 0;
}

// ---------- signal 1: keyword overlap ----------

function keywordScore($text1, $text2) {
    return jaccard(getWordSet($text1), getWordSet($text2));
}

// ---------- signal 2: phrase overlap (3-gram + 4-gram) ----------

function phraseScore($text1, $text2) {
    $g3a = getNgrams($text1, 3); $g3b = getNgrams($text2, 3);
    $g4a = getNgrams($text1, 4); $g4b = getNgrams($text2, 4);
    $s3 = jaccard($g3a, $g3b);
    $s4 = jaccard($g4a, $g4b);
    return ($s3 + $s4) / 2;
}

// ---------- signal 3: sentence similarity ----------
// For each sentence, find its best-matching sentence in the other doc (word overlap),
// then average the best-match scores across both directions.

function bestSentenceMatchAvg($sentencesA, $sentencesB) {
    if (empty($sentencesA)) return 0;
    $total = 0;
    foreach ($sentencesA as $sa) {
        $best = 0;
        $setA = getWordSet($sa);
        foreach ($sentencesB as $sb) {
            $score = jaccard($setA, getWordSet($sb));
            if ($score > $best) $best = $score;
        }
        $total += $best;
    }
    return $total / count($sentencesA);
}

function sentenceScore($text1, $text2) {
    $s1 = getSentences($text1);
    $s2 = getSentences($text2);
    if (empty($s1) || empty($s2)) return 0;
    $a = bestSentenceMatchAvg($s1, $s2);
    $b = bestSentenceMatchAvg($s2, $s1);
    return ($a + $b) / 2;
}

// ---------- signal 4: structural similarity ----------
// Compares sentence count, average sentence length, and paragraph count.

function ratioSimilarity($a, $b) {
    $max = max($a, $b, 1);
    return (1 - abs($a - $b) / $max) * 100;
}

function structuralScore($text1, $text2) {
    $s1 = getSentences($text1);
    $s2 = getSentences($text2);
    $sentCountScore = ratioSimilarity(count($s1), count($s2));

    $w1 = cleanWords($text1);
    $w2 = cleanWords($text2);
    $avgLen1 = count($s1) > 0 ? count($w1) / count($s1) : 0;
    $avgLen2 = count($s2) > 0 ? count($w2) / count($s2) : 0;
    $avgLenScore = ratioSimilarity($avgLen1, $avgLen2);

    $para1 = max(1, count(array_filter(preg_split('/\n\s*\n/', trim($text1)))));
    $para2 = max(1, count(array_filter(preg_split('/\n\s*\n/', trim($text2)))));
    $paraScore = ratioSimilarity($para1, $para2);

    return ($sentCountScore + $avgLenScore + $paraScore) / 3;
}

// ---------- fingerprint: combine all signals ----------

function similarityFingerprint($text1, $text2) {
    $keyword = keywordScore($text1, $text2);
    $phrase = phraseScore($text1, $text2);
    $sentence = sentenceScore($text1, $text2);
    $structural = structuralScore($text1, $text2);

    $final = (0.30 * $keyword) + (0.40 * $phrase) + (0.20 * $sentence) + (0.10 * $structural);

    return [
        'keyword' => round($keyword, 1),
        'phrase' => round($phrase, 1),
        'sentence' => round($sentence, 1),
        'structural' => round($structural, 1),
        'final' => round($final, 1),
    ];
}

function riskLabel($score) {
    if ($score >= 70) return 'High';
    if ($score >= 40) return 'Moderate';
    return 'Low';
}

function riskClass($score) {
    if ($score >= 70) return 'risk-high';
    if ($score >= 40) return 'risk-medium';
    return 'risk-low';
}

// ---------- for the comparison view: matching phrases + word-level highlight sets ----------

function getMatchingPhrases($text1, $text2, $limit = 12) {
    $g4a = getNgrams($text1, 4); $g4b = getNgrams($text2, 4);
    $matches = array_values(array_intersect($g4a, $g4b));
    if (count($matches) < 3) {
        // fall back to 3-grams if not much long-phrase overlap
        $g3a = getNgrams($text1, 3); $g3b = getNgrams($text2, 3);
        $matches = array_values(array_unique(array_merge($matches, array_intersect($g3a, $g3b))));
    }
    usort($matches, fn($a, $b) => strlen($b) - strlen($a));
    return array_slice(array_unique($matches), 0, $limit);
}

// Returns [phraseWords => set, wordOnlyMatches => set] for two-tier highlighting
function getHighlightSets($text1, $text2) {
    $phrases = getMatchingPhrases($text1, $text2, 999);
    $phraseWords = [];
    foreach ($phrases as $p) {
        foreach (explode(' ', $p) as $w) { $phraseWords[$w] = true; }
    }
    $wordSet1 = getWordSet($text1);
    $wordSet2 = getWordSet($text2);
    $wordOverlap = array_intersect($wordSet1, $wordSet2);
    $wordOnly = [];
    foreach ($wordOverlap as $w) {
        if (!isset($phraseWords[$w])) $wordOnly[$w] = true;
    }
    return [$phraseWords, $wordOnly];
}

function highlightText($text, $phraseWords, $wordOnly) {
    $tokens = preg_split('/(\s+)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    $out = '';
    foreach ($tokens as $t) {
        $clean = strtolower(preg_replace('/[^a-z0-9]/i', '', $t));
        if ($clean === '') { $out .= $t; continue; }
        if (isset($phraseWords[$clean])) {
            $out .= '<mark class="hl-phrase">' . htmlspecialchars($t) . '</mark>';
        } elseif (isset($wordOnly[$clean])) {
            $out .= '<mark class="hl-word">' . htmlspecialchars($t) . '</mark>';
        } else {
            $out .= htmlspecialchars($t);
        }
    }
    return $out;
}

// Human-readable explanation for the "Why was this flagged?" panel
function explainFlag($fp, $phraseCount) {
    $reasons = [];
    if ($fp['phrase'] >= 40) {
        $reasons[] = $phraseCount . ' matching phrase' . ($phraseCount == 1 ? '' : 's') . ' of 3+ words detected';
    }
    if ($fp['sentence'] >= 50) {
        $reasons[] = 'several sentences are highly similar in wording';
    }
    if ($fp['keyword'] >= 50) {
        $reasons[] = 'a large share of vocabulary overlaps';
    }
    if ($fp['structural'] >= 80) {
        $reasons[] = 'document structure (sentence count/length) closely matches';
    }
    if (empty($reasons)) {
        $reasons[] = 'combined signal score crossed the assignment threshold';
    }
    return $reasons;
}
