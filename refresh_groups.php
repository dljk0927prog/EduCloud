<?php
session_start();
include 'db.php';
include_once 'languages.php';

// 检查用户是否已登录
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => '用户未登录']);
    exit();
}

// 检查是否为POST请求
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => '无效的请求方法']);
    exit();
}

try {
    // 查询群组列表（包括用户创建的群组和用户加入的群组）
    $groups = [];
    $gstmt = $conn->prepare("
        SELECT DISTINCT g.id, g.group_name
        FROM `groups` g
        WHERE g.creator_id = ? 
           OR EXISTS (
               SELECT 1 FROM group_members gm 
               WHERE gm.group_id = g.id AND gm.user_id = ?
           )
        ORDER BY g.group_name ASC
    ");
    $gstmt->bind_param("ii", $_SESSION['user']['id'], $_SESSION['user']['id']);
    $gstmt->execute();
    $gres = $gstmt->get_result();
    
    while ($g = $gres->fetch_assoc()) {
        $groups[] = $g;
    }
    
    // 返回成功响应
    echo json_encode([
        'success' => true,
        'groups' => $groups,
        'message' => '群组列表刷新成功'
    ]);
    
} catch (Exception $e) {
    // 返回错误响应
    echo json_encode([
        'success' => false,
        'message' => '刷新失败：' . $e->getMessage()
    ]);
}
?>
