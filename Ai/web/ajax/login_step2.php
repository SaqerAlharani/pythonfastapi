<?php
// web/ajax/login_step2.php
require_once '../includes/db.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$target_user_id = null;
$is_login_flow = false;

if (isset($_SESSION['temp_user_id'])) {
    $target_user_id = $_SESSION['temp_user_id'];
    $is_login_flow = true;
} elseif (isset($_SESSION['user_id'])) {
    $target_user_id = $_SESSION['user_id'];
} else {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized.']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$image = $input['image'] ?? '';

// Get user face data
$stmt = $pdo->prepare("SELECT embedding FROM face_data WHERE user_id = ?");
$stmt->execute([$target_user_id]);
$face = $stmt->fetch();

if (!$face) {
    echo json_encode(['status' => 'error', 'message' => 'Face data not found.']);
    exit();
}

// Check with AI API
$api_url = 'http://localhost:8000/verify';
$ch = curl_init($api_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'image' => $image,
    'reference_embedding' => $face['embedding']
]));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code === 200) {
    $result = json_decode($response, true);
    if ($result['status'] === 'approved') {
        if ($is_login_flow) {
            $_SESSION['user_id'] = $_SESSION['temp_user_id'];
            $_SESSION['face_verified'] = true;
            unset($_SESSION['temp_user_id']);
        }
        echo json_encode(['status' => 'success', 'message' => $result['message'] ?? 'تم التحقق بنجاح']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $result['message'] ?? 'فشل التحقق من الوجه']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'AI Verification service error.']);
}
?>
