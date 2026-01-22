<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    redirect('register.php');
}

// Check if already enrolled
$stmt = $pdo->prepare("SELECT face_enrolled FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if ($user['face_enrolled']) {
    redirect('dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SecureVault - Face Enrollment</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="glass-card" style="max-width: 500px;">
        <h1>Face Enrollment</h1>
        <p style="margin-bottom: 1rem; font-size: 0.9rem; opacity: 0.8;">
            Please look directly at the camera. We will capture 10 frames to build your security profile.
        </p>
        
        <div id="enroll-alert-box"></div>

        <div id="camera-container">
            <video id="webcam" autoplay muted playsinline></video>
            <canvas id="canvas" style="display:none;"></canvas>
        </div>

        <div class="progress-bar-container" id="progress-container" style="display: block;">
            <div class="progress-bar" id="progress-bar"></div>
        </div>
        <p id="status-text" style="font-size: 0.8rem; margin: 10px 0;">Wait for camera...</p>

        <button id="start-btn" disabled>Start Enrollment</button>
    </div>

    <script>
        const video = document.getElementById('webcam');
        const canvas = document.getElementById('canvas');
        const startBtn = document.getElementById('start-btn');
        const progressBar = document.getElementById('progress-bar');
        const statusText = document.getElementById('status-text');
        const alertBox = document.getElementById('enroll-alert-box');

        const MAX_FRAMES = 10;
        let capturedFrames = [];

        async function initCamera() {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ video: true });
                video.srcObject = stream;
                startBtn.disabled = false;
                statusText.innerText = "Ready to start.";
            } catch (err) {
                alertBox.innerHTML = `<div class="alert alert-error">Camera access denied: ${err.message}</div>`;
                statusText.innerText = "Camera Error.";
            }
        }

        startBtn.onclick = async () => {
            startBtn.disabled = true;
            capturedFrames = [];
            statusText.innerText = "Enrolling... Please keep your head still.";
            
            for (let i = 0; i < MAX_FRAMES; i++) {
                // Capture frame
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                canvas.getContext('2d').drawImage(video, 0, 0);
                capturedFrames.push(canvas.toDataURL('image/jpeg', 0.8));
                
                // Update progress
                let progress = ((i + 1) / MAX_FRAMES) * 100;
                progressBar.style.width = progress + '%';
                
                await new Promise(resolve => setTimeout(resolve, 300)); // Delay between captures
            }

            statusText.innerText = "Processing biological data...";
            submitEnrollment();
        };

        async function submitEnrollment() {
            try {
                const response = await fetch('ajax/enroll_face.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ images: capturedFrames })
                });
                const data = await response.json();

                if (data.status === 'success') {
                    alertBox.innerHTML = `<div class="alert alert-success">Enrollment Complete! Redirecting...</div>`;
                    setTimeout(() => window.location.href = 'dashboard.php', 2000);
                } else {
                    alertBox.innerHTML = `<div class="alert alert-error">${data.message}</div>`;
                    startBtn.disabled = false;
                    statusText.innerText = "Failed. Try again.";
                }
            } catch (err) {
                alertBox.innerHTML = `<div class="alert alert-error">Communication error: ${err.message}</div>`;
                startBtn.disabled = false;
            }
        }

        initCamera();
    </script>
</body>
</html>
