<?php
// web/ajax/enroll_face.php
require_once '../includes/db.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized.']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$images = $input['images'] ?? [];

if (empty($images)) {
    echo json_encode(['status' => 'error', 'message' => 'No images received.']);
    exit();
}

// Communicate with Python AI Agent
$api_url = 'http://localhost:8000/enroll';
$ch = curl_init($api_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['images' => $images]));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code === 200) {
    $data = json_decode($response, true);
    $embedding = $data['embedding'];

    try {
        // Save embedding to DB
        $stmt = $pdo->prepare("INSERT INTO face_data (user_id, embedding) VALUES (?, ?)");
        $stmt->execute([$_SESSION['user_id'], $embedding]);

        // Mark user as enrolled
        $stmt = $pdo->prepare("UPDATE users SET face_enrolled = 1 WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);

        $_SESSION['face_verified'] = true; // Auto-verify after enrollment
        echo json_encode(['status' => 'success', 'message' => 'تم تسجيل بصمة الوجه بنجاح']);
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    $error_data = json_decode($response, true);
    $msg = $error_data['detail'] ?? 'AI Engine failed to process images.';
    echo json_encode(['status' => 'error', 'message' => $msg]);
}
?>
