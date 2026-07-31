<?php
session_start();
include "db.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = intval($_POST['id']);

    // 第一步：删除 share_requests 中的相关记录
    $stmt1 = $conn->prepare("DELETE FROM share_requests WHERE sender_id = ? OR receiver_id = ?");
    $stmt1->bind_param("ii", $id, $id);
    $stmt1->execute();

    // 第二步：再删除用户
    $stmt2 = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt2->bind_param("i", $id);
    
    if ($stmt2->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => '删除用户失败']);
    }
} else {
    echo json_encode(['success' => false, 'message' => '请求无效']);
}
?>
