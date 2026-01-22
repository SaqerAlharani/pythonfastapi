<?php
// web/logout.php
require_once 'includes/functions.php';

$reason = $_GET['reason'] ?? 'manual';

// Optional: Log the security event if reason is violation
if ($reason === 'security_violation') {
    // Logic to log in DB
}

session_unset();
session_destroy();

$msg = "";
if ($reason === 'security_violation') $msg = "Session terminated: Identity mismatch detected.";
if ($reason === 'camera_error') $msg = "Session terminated: Camera access required for security.";

?>
<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="glass-card">
        <h1>Secure Logout</h1>
        <?php if ($msg): ?>
            <div class="alert alert-error"><?php echo $msg; ?></div>
        <?php else: ?>
            <p>You have been logged out successfully.</p>
        <?php endif; ?>
        <a href="login.php" style="color: var(--primary); text-decoration: none; margin-top: 1rem; display: block;">Back to Login</a>
    </div>
</body>
</html>
