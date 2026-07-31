<?php
session_start();
include 'db.php';

header("Content-Type: application/json");

if (!isset($_SESSION['user'])) {
    echo json_encode(["success" => false, "message" => "未登录"]);
    exit();
}

$user_id = $_SESSION['user']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $request_id = intval($_GET['id']);

    // 检查是否为自己发出或接收的请求
    $check = $conn->prepare("SELECT * FROM share_requests WHERE id = ? AND (sender_id = ? OR receiver_id = ?)");
    $check->bind_param("iii", $request_id, $user_id, $user_id);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows === 0) {
        echo json_encode(["success" => false, "message" => "无权限删除该请求"]);
        exit();
    }

    // 删除请求
    $delete = $conn->prepare("DELETE FROM share_requests WHERE id = ?");
    $delete->bind_param("i", $request_id);
    if ($delete->execute()) {
        // 可重定向或简单提示
        header("Location: share.php");
        exit();
    } else {
        echo json_encode(["success" => false, "message" => "删除失败"]);
        exit();
    }
} else {
    echo json_encode(["success" => false, "message" => "请求无效"]);
    exit();
}
?>
