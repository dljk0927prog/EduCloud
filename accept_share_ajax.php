<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user']['id'])) {
    echo json_encode(['success' => false, 'message' => '未登录']);
    exit();
}

$user_id = $_SESSION['user']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'])) {
    $request_id = intval($_POST['request_id']);

    $stmt = $conn->prepare("UPDATE share_requests SET status = 'accepted' WHERE id = ? AND receiver_id = ?");
    $stmt->bind_param("ii", $request_id, $user_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => '数据库错误']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => '参数错误']);
