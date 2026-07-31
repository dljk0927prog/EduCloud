<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db.php';
include_once 'languages.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$conn->query("CREATE TABLE IF NOT EXISTS settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE,
    setting_value TEXT
)");

$imagePath = '';

if (isset($_FILES['bg_image']) && $_FILES['bg_image']['error'] === UPLOAD_ERR_OK) {
    $targetDir = 'uploads/';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }
    $filename = basename($_FILES['bg_image']['name']);
    $targetFile = $targetDir . time() . '_' . $filename;

    if (!move_uploaded_file($_FILES['bg_image']['tmp_name'], $targetFile)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => Language::get('upload_failed')]);
        exit();
    }
    $imagePath = $targetFile;
} elseif (!empty($_POST['image_url'])) {
    $imagePath = trim($_POST['image_url']);
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => Language::get('upload_failed')]);
    exit();
}

$stmt = $conn->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES ('background_image', ?)");
$stmt->bind_param('s', $imagePath);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'message' => Language::get('background_saved'),
        'image_url' => $imagePath
    ]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => Language::get('upload_failed')]);
}

$conn->close();
