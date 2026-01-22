<?php
// web/includes/functions.php

session_start();

function redirect($path) {
    header("Location: $path");
    exit();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && $_SESSION['face_verified'] === true;
}

function checkSession() {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

function sendOTP($email, $otp) {
    // In a real system, you would use mail() or a library like PHPMailer.
    // For this demo/materaial, we will log it to a file or just return true.
    file_put_contents(__DIR__ . '/../../otp_log.txt', "OTP for $email: $otp\n", FILE_APPEND);
    return true;
}

function generateOTP() {
    return str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
}
?>
