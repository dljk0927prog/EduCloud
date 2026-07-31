<?php
session_start();
include "db.php";

if (!isset($_SESSION['user']['id'])) {
    echo "unauthorized";
    exit();
}

$user_id = $_SESSION['user']['id'];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['id'])) {
    $id = intval($_POST['id']);

    // 验证当前用户是否是该共享关系的参与者
    $stmt = $conn->prepare("SELECT * FROM share_requests WHERE id = ? AND (sender_id = ? OR receiver_id = ?)");
    $stmt->bind_param("iii", $id, $user_id, $user_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 0) {
        echo "not_found";  // 用户不是参与者
        exit();
    }

    // 删除该共享记录
    $del = $conn->prepare("DELETE FROM share_requests WHERE id = ?");
    $del->bind_param("i", $id);
    if ($del->execute()) {
        echo "success";
    } else {
        echo "fail";
    }

} else {
    echo "invalid";
}
