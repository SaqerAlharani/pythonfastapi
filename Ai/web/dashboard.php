<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';

checkSession();

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT email FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Fetch notes
$stmt = $pdo->prepare("SELECT * FROM notes WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$notes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SecureVault - Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .dashboard-container {
            width: 90%;
            max-width: 1000px;
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 2rem;
            height: 80vh;
        }
        .sidebar {
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 20px;
            display: flex;
            flex-direction: column;
        }
        .main-content {
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 30px;
            overflow-y: auto;
        }
        .note-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 1rem;
            position: relative;
        }
        .note-card h3 { margin: 0 0 10px 0; font-size: 1.1rem; color: #818cf8; }
        .note-card p { margin: 0; font-size: 0.9rem; opacity: 0.8; line-height: 1.5; }
        .note-date { font-size: 0.75rem; opacity: 0.5; margin-top: 10px; display: block; }
        
        .security-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.75rem;
            background: rgba(34, 197, 94, 0.1);
            color: #4ade80;
            padding: 4px 10px;
            border-radius: 20px;
            margin-bottom: 1rem;
        }
        .btn-add {
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            margin-top: auto;
        }
        
        #mini-camera {
            width: 150px;
            border-radius: 10px;
            border: 2px solid var(--primary);
            margin-top: 10px;
        }
        
        .logout-link { color: var(--danger); text-decoration: none; font-size: 0.85rem; margin-top: 10px; display: block;}
    </style>
</head>
<body>
    <div class="dashboard-container">
        <aside class="sidebar">
            <div class="security-badge">
                <span id="security-status-icon">●</span> AI Protected Session
            </div>
            <p style="font-size: 0.85rem; opacity: 0.7;">User: <?php echo htmlspecialchars($user['email']); ?></p>
            
            <div style="text-align: center;">
                <video id="mini-webcam" autoplay muted playsinline style="width: 100%; border-radius: 15px; background: #000;"></video>
                <canvas id="mini-canvas" style="display:none;"></canvas>
                <p id="monitoring-text" style="font-size: 0.7rem; color: #4ade80; margin: 5px 0;">Monitoring Identity...</p>
            </div>

            <a href="logout.php" class="logout-link">Secure Logout</a>
            
            <button class="btn-add" onclick="showAddNote()">+ New Secure Note</button>
        </aside>

        <main class="main-content">
            <h1>My Private Notes</h1>
            <div id="notes-list">
                <?php if (empty($notes)): ?>
                    <p style="opacity: 0.5; text-align: center; margin-top: 3rem;">No notes yet. Create your first secure note.</p>
                <?php else: ?>
                    <?php foreach ($notes as $note): ?>
                        <div class="note-card">
                            <h3><?php echo htmlspecialchars($note['title']); ?></h3>
                            <p><?php echo nl2br(htmlspecialchars($note['content'])); ?></p>
                            <span class="note-date">Saved on <?php echo $note['created_at']; ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Add Note Modal -->
    <div id="note-modal" style="display:none; position: fixed; top: 0; left:0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 100; justify-content: center; align-items: center;">
        <div class="glass-card" style="width: 400px;">
            <h2>New Note</h2>
            <form id="note-form">
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" id="note-title" required>
                </div>
                <div class="form-group">
                    <label>Content</label>
                    <textarea id="note-content" style="width: 100%; height: 100px; padding: 10px; border-radius: 10px; background: rgba(255,255,255,0.05); color: white; border: 1px solid var(--glass-border);" required></textarea>
                </div>
                <button type="submit">Verify & Save</button>
                <button type="button" onclick="hideAddNote()" style="background:transparent; color: #94a3b8; margin-top: 5px;">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        const video = document.getElementById('mini-webcam');
        const canvas = document.getElementById('mini-canvas');
        const monitoringText = document.getElementById('monitoring-text');
        const statusIcon = document.getElementById('security-status-icon');

        async function initMonitoring() {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ video: true });
                video.srcObject = stream;
                
                // Continuous check every 15 seconds
                setInterval(backgroundVerify, 15000);
            } catch (err) {
                console.error("Camera monitoring failed", err);
                window.location.href = 'logout.php?reason=camera_error';
            }
        }

        async function backgroundVerify() {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);
            const image = canvas.toDataURL('image/jpeg', 0.6);

            monitoringText.innerText = "Verifying...";
            monitoringText.style.color = "#fbbf24";

            try {
                const response = await fetch('ajax/login_step2.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ image: image })
                });
                const data = await response.json();

                if (data.status === 'success') {
                    monitoringText.innerText = "Identity Valid";
                    monitoringText.style.color = "#4ade80";
                    statusIcon.style.color = "#4ade80";
                } else {
                    // Identity mismatch or no face
                    window.location.href = 'logout.php?reason=security_violation';
                }
            } catch (err) {
                console.error("Background verification error", err);
            }
        }

        function showAddNote() { document.getElementById('note-modal').style.display = 'flex'; }
        function hideAddNote() { document.getElementById('note-modal').style.display = 'none'; }

        document.getElementById('note-form').onsubmit = async (e) => {
            e.preventDefault();
            
            // Re-verify before action
            monitoringText.innerText = "Final Action Check...";
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);
            const image = canvas.toDataURL('image/jpeg', 0.8);

            const verifyRes = await fetch('ajax/login_step2.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ image: image })
            });
            const verifyData = await verifyRes.json();

            if (verifyData.status !== 'success') {
                window.location.href = 'logout.php?reason=unauthorized_action';
                return;
            }

            // If verified, save note
            const title = document.getElementById('note-title').value;
            const content = document.getElementById('note-content').value;

            const saveRes = await fetch('ajax/add_note.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `title=${encodeURIComponent(title)}&content=${encodeURIComponent(content)}`
            });
            const saveData = await saveRes.json();

            if (saveData.status === 'success') {
                location.reload();
            } else {
                alert(saveData.message);
            }
        };

        initMonitoring();
    </script>
</body>
</html>
