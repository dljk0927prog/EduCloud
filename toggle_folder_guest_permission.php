<?php
session_start();
include 'db.php';
include_once 'languages.php';

header('Content-Type: application/json');

// 检查用户是否登录
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'error' => '❌ 用户未登录']);
    exit();
}

$user = $_SESSION['user'];
$user_id = $user['id'];

// 获取POST数据
$input = file_get_contents('php://input');
$post_data = json_decode($input, true);

$group_id = intval($post_data['group_id'] ?? 0);
$folder_name = trim($post_data['folder_name'] ?? '');
$guest_visible = intval($post_data['guest_visible'] ?? 0);

if ($group_id <= 0 || empty($folder_name)) {
    echo json_encode(['success' => false, 'error' => '❌ 参数错误']);
    exit();
}

// 检查用户权限：只有群主或群组管理员可以设置权限
$isGroupOwner = false;
$isGroupAdmin = false;

// 检查是否为群主
$ownerCheck = $conn->prepare("SELECT creator_id FROM `groups` WHERE id = ?");
$ownerCheck->bind_param("i", $group_id);
$ownerCheck->execute();
$ownerResult = $ownerCheck->get_result()->fetch_assoc();

if ($ownerResult && $ownerResult['creator_id'] == $user_id) {
    $isGroupOwner = true;
}

// 检查是否为群组管理员
if (!$isGroupOwner) {
    $adminCheck = $conn->prepare("SELECT is_admin FROM group_members WHERE group_id = ? AND user_id = ?");
    $adminCheck->bind_param("ii", $group_id, $user_id);
    $adminCheck->execute();
    $adminResult = $adminCheck->get_result()->fetch_assoc();
    
    if ($adminResult && $adminResult['is_admin'] == 1) {
        $isGroupAdmin = true;
    }
}

// 权限检查
if (!$isGroupOwner && !$isGroupAdmin) {
    echo json_encode(['success' => false, 'error' => '❌ 权限不足，只有群主或管理员可以设置访客权限']);
    exit();
}

try {
    // 更新文件夹的访客权限
    $updateStmt = $conn->prepare("UPDATE group_folders SET guest_visible = ? WHERE group_id = ? AND name = ?");
    $updateStmt->bind_param("iis", $guest_visible, $group_id, $folder_name);
    
    if ($updateStmt->execute()) {
        if ($updateStmt->affected_rows > 0) {
            $status = $guest_visible == 1 ? '启用' : '禁用';
            echo json_encode([
                'success' => true, 
                'message' => "✅ 成功${status}文件夹 '{$folder_name}' 的访客浏览权限",
                'guest_visible' => $guest_visible
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => '❌ 文件夹不存在或权限值未变化']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => '❌ 数据库更新失败：' . $conn->error]);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => '❌ 系统错误：' . $e->getMessage()]);
}

$conn->close();
?>
