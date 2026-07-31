<?php
// delete_group.php
session_start();
header('Content-Type: application/json');
include "db.php";

// 检查登录与管理员权限
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => '权限不足']);
    exit;
}

// 获取并验证 group_id
if (empty($_POST['group_id']) || !is_numeric($_POST['group_id'])) {
    echo json_encode(['success' => false, 'message' => '无效的群组 ID']);
    exit;
}
$group_id = intval($_POST['group_id']);

// 开启事务
$conn->begin_transaction();
try {
    // 1. 删除 group_members 中相关记录
    $stmt = $conn->prepare("DELETE FROM group_members WHERE group_id = ?");
    $stmt->bind_param("i", $group_id);
    $stmt->execute();
    $stmt->close();

    // 2. 删除 groups 表中该群组
    $stmt = $conn->prepare("DELETE FROM `groups` WHERE id = ?");
    $stmt->bind_param("i", $group_id);
    $stmt->execute();
    if ($stmt->affected_rows === 0) {
        throw new Exception('找不到对应的群组');
    }
    $stmt->close();

    // 提交事务
    $conn->commit();
    echo json_encode(['success' => true, 'message' => '群组已成功删除']);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => '删除失败：' . $e->getMessage()]);
}
