<?php
 
// web/ajax/register.php
require_once '../includes/db.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        echo json_encode(['status' => 'error', 'message' => 'Please fill all fields.']);
        exit();
    }

    // Check if user exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['status' => 'error', 'message' => 'Email already registered.']);
        exit();
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $otp = generateOTP();

    try {
        $stmt = $pdo->prepare("INSERT INTO users (email, password, otp_code) VALUES (?, ?, ?)");
        $stmt->execute([$email, $hashedPassword, $otp]);
        
        sendOTP($email, $otp);

        $_SESSION['temp_email'] = $email;
        echo json_encode(['status' => 'success', 'message' => 'Registration successful. OTP sent to email.']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Registration failed: ' . $e->getMessage()]);
    }
}
?>
