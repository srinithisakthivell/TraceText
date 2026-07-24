<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' — TraceText' : 'TraceText'; ?></title>
<link rel="stylesheet" href="css/style.css">
</head>
<body class="<?php echo isset($bodyClass) ? htmlspecialchars($bodyClass) : ''; ?>">
<nav class="navbar">
    <div class="nav-links">
        <a href="login.php?role=student&next=/PlagiarCheck/submit.php">Submit Work</a>
        <a href="login.php?role=teacher&next=/PlagiarCheck/admin.php">Teacher Desk</a>
    </div>
    <a href="index.php" class="nav-brand">Trace<span>Text</span></a>
</nav>
<main class="<?php echo isset($mainClass) ? htmlspecialchars($mainClass) : 'container'; ?>">
