<?php require_once 'includes/functions.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SecureVault - Register</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="glass-card" id="register-section">
        <h1>Create Account</h1>
        <div id="alert-box"></div>
        <form id="register-form">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" required placeholder="name@company.com">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="••••••••">
            </div>
            <button type="submit">Sign Up</button>
        </form>
        <p style="margin-top: 1.5rem; font-size: 0.85rem; opacity: 0.7;">
            Already have an account? <a href="login.php" style="color: var(--primary);">Login</a>
        </p>
    </div>

    <div class="glass-card" id="otp-section" style="display: none;">
        <h1>Verify Email</h1>
        <p style="margin-bottom: 1.5rem; font-size: 0.9rem; opacity: 0.8;">Enter the 6-digit code sent to your email.</p>
        <div id="otp-alert-box"></div>
        <form id="otp-form">
            <div class="form-group">
                <input type="text" name="otp" maxlength="6" required placeholder="000000" style="text-align: center; font-size: 1.5rem; letter-spacing: 5px;">
            </div>
            <button type="submit">Verify & Continue</button>
        </form>
    </div>

    <script>
        const registerForm = document.getElementById('register-form');
        const otpForm = document.getElementById('otp-form');
        const alertBox = document.getElementById('alert-box');
        const otpAlertBox = document.getElementById('otp-alert-box');

        registerForm.onsubmit = async (e) => {
            e.preventDefault();
            const formData = new FormData(registerForm);
            const response = await fetch('ajax/register.php', { method: 'POST', body: formData });
            const data = await response.json();

            if (data.status === 'success') {
                document.getElementById('register-section').style.display = 'none';
                document.getElementById('otp-section').style.display = 'block';
            } else {
                alertBox.innerHTML = `<div class="alert alert-error">${data.message}</div>`;
            }
        };

        otpForm.onsubmit = async (e) => {
            e.preventDefault();
            const formData = new FormData(otpForm);
            const response = await fetch('ajax/verify_otp.php', { method: 'POST', body: formData });
            const data = await response.json();

            if (data.status === 'success') {
                window.location.href = 'enroll.php';
            } else {
                otpAlertBox.innerHTML = `<div class="alert alert-error">${data.message}</div>`;
            }
        };
    </script>
</body>
</html>
