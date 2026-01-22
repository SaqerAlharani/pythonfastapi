<?php
// web/ajax/verify_otp.php
require_once '../includes/db.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = $_POST['otp'] ?? '';
    $email = $_SESSION['temp_email'] ?? '';

    if (empty($otp) || empty($email)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request.']);
        exit();
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND otp_code = ?");
    $stmt->execute([$email, $otp]);
    $user = $stmt->fetch();

    if ($user) {
        $stmt = $pdo->prepare("UPDATE users SET email_verified = 1, otp_code = NULL WHERE id = ?");
        $stmt->execute([$user['id']]);
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['email'] = $email;
        
        echo json_encode(['status' => 'success', 'message' => 'Email verified. Proceed to face enrollment.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid OTP.']);
    }
}
?>
