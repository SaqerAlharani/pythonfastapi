<?php require_once 'includes/functions.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SecureVault - Login</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="glass-card" id="login-section">
        <h1>Welcome Back</h1>
        <div id="alert-box"></div>
        <form id="login-form">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" required placeholder="name@company.com">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="••••••••">
            </div>
            <button type="submit">Continue to Face ID</button>
        </form>
        <p style="margin-top: 1.5rem; font-size: 0.85rem; opacity: 0.7;">
            New user? <a href="register.php" style="color: var(--primary);">Register here</a>
        </p>
    </div>

    <div class="glass-card" id="face-section" style="display: none; max-width: 500px;">
        <h1>Face Verification</h1>
        <p style="margin-bottom: 1rem; font-size: 0.9rem; opacity: 0.8;">Verifying biological identity...</p>
        <div id="face-alert-box"></div>
        <div id="camera-container">
            <video id="webcam" autoplay muted playsinline></video>
            <canvas id="canvas" style="display:none;"></canvas>
        </div>
        <p id="status-text" style="font-size: 0.8rem; margin: 10px 0;">Wait for camera...</p>
    </div>

    <script>
        const loginForm = document.getElementById('login-form');
        const loginSection = document.getElementById('login-section');
        const faceSection = document.getElementById('face-section');
        const alertBox = document.getElementById('alert-box');
        const faceAlertBox = document.getElementById('face-alert-box');
        const video = document.getElementById('webcam');
        const canvas = document.getElementById('canvas');
        const statusText = document.getElementById('status-text');

        loginForm.onsubmit = async (e) => {
            e.preventDefault();
            const formData = new FormData(loginForm);
            const response = await fetch('ajax/login_step1.php', { method: 'POST', body: formData });
            const data = await response.json();

            if (data.status === 'success') {
                loginSection.style.display = 'none';
                faceSection.style.display = 'block';
                initFaceVerification();
            } else {
                alertBox.innerHTML = `<div class="alert alert-error">${data.message}</div>`;
            }
        };

        async function initFaceVerification() {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ video: true });
                video.srcObject = stream;
                statusText.innerText = "Analyzing Face...";
                
                // Wait for video to be ready
                video.onloadedmetadata = () => {
                    setTimeout(captureAndVerify, 1000);
                };
            } catch (err) {
                faceAlertBox.innerHTML = `<div class="alert alert-error">Camera error: ${err.message}</div>`;
            }
        }

        async function captureAndVerify() {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);
            const image = canvas.toDataURL('image/jpeg', 0.8);

            try {
                const response = await fetch('ajax/login_step2.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ image: image })
                });
                const data = await response.json();

                if (data.status === 'success') {
                    faceAlertBox.innerHTML = `<div class="alert alert-success">Identity Verified! Redirecting...</div>`;
                    setTimeout(() => window.location.href = 'dashboard.php', 1500);
                } else {
                    faceAlertBox.innerHTML = `<div class="alert alert-error">${data.message}. Retrying...</div>`;
                    setTimeout(captureAndVerify, 2000);
                }
            } catch (err) {
                faceAlertBox.innerHTML = `<div class="alert alert-error">Verification service unavailable.</div>`;
            }
        }
    </script>
</body>
</html>
