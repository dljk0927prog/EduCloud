<?php
session_start();
include 'db.php';
include_once 'languages.php';

// 设置响应头为JSON
header('Content-Type: application/json');

function json_response($success, $message) {
    echo json_encode(['success' => $success, 'message' => $message]);
    exit;
}

// 检查用户是否登录
if (!isset($_SESSION['user'])) {
    json_response(false, '❌ 用户未登录');
}

$current_user_id = intval($_SESSION['user']['id']);
$group_id = intval($_GET['group_id'] ?? 0);
$folder_id = intval($_GET['folder_id'] ?? 0);

if (!$group_id || !$folder_id) {
    json_response(false, '❌ 参数缺失');
}

try {
    // 检查用户是否为群组成员
    $member_check = $conn->prepare("SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?");
    $member_check->bind_param("ii", $group_id, $current_user_id);
    $member_check->execute();
    
    if ($member_check->get_result()->num_rows === 0) {
        // 检查是否为群主
        $owner_check = $conn->prepare("SELECT 1 FROM `groups` WHERE id = ? AND creator_id = ?");
        $owner_check->bind_param("ii", $group_id, $current_user_id);
        $owner_check->execute();
        
        if ($owner_check->get_result()->num_rows === 0) {
            json_response(false, '❌ 您不是此群组的成员');
        }
    }
    
    // 获取文件夹信息
    $folder_stmt = $conn->prepare("
        SELECT gf.*, u.username as creator_name 
        FROM group_folders gf 
        LEFT JOIN users u ON gf.created_by = u.id 
        WHERE gf.id = ? AND gf.group_id = ?
    ");
    $folder_stmt->bind_param("ii", $folder_id, $group_id);
    $folder_stmt->execute();
    $folder_result = $folder_stmt->get_result();
    
    if ($folder_result->num_rows === 0) {
        json_response(false, '❌ 文件夹不存在');
    }
    
    $folder = $folder_result->fetch_assoc();
    
    // 权限检查：只有文件夹创建者、群主或管理员可以删除
    $can_delete = false;
    
    // 1. 文件夹创建者可以删除自己的文件夹
    if ($folder['created_by'] == $current_user_id) {
        $can_delete = true;
    }
    
    // 2. 群主可以删除任何文件夹
    $owner_check = $conn->prepare("SELECT creator_id FROM `groups` WHERE id = ?");
    $owner_check->bind_param("i", $group_id);
    $owner_check->execute();
    $owner_result = $owner_check->get_result()->fetch_assoc();
    
    if ($owner_result && $owner_result['creator_id'] == $current_user_id) {
        $can_delete = true;
    }
    
    // 3. 群组管理员可以删除任何文件夹
    if (!$can_delete) {
        $admin_check = $conn->prepare("SELECT is_admin FROM group_members WHERE group_id = ? AND user_id = ?");
        $admin_check->bind_param("ii", $group_id, $current_user_id);
        $admin_check->execute();
        $admin_result = $admin_check->get_result()->fetch_assoc();
        
        if ($admin_result && $admin_result['is_admin'] == 1) {
            $can_delete = true;
        }
    }
    
    if (!$can_delete) {
        json_response(false, '❌ 权限不足：只有文件夹创建者、群主或管理员可以删除文件夹');
    }
    
    // 检查文件夹是否为空（没有文件）
    $files_check = $conn->prepare("SELECT COUNT(*) as file_count FROM files WHERE group_id = ? AND folder_id = ?");
    $files_check->bind_param("ii", $group_id, $folder_id);
    $files_check->execute();
    $files_result = $files_check->get_result()->fetch_assoc();
    
    if ($files_result['file_count'] > 0) {
        json_response(false, '❌ 无法删除非空文件夹，请先删除或移动其中的文件');
    }
    
    // 删除文件夹
    $delete_stmt = $conn->prepare("DELETE FROM group_folders WHERE id = ? AND group_id = ?");
    $delete_stmt->bind_param("ii", $folder_id, $group_id);
    
    if ($delete_stmt->execute()) {
        json_response(true, "✅ 文件夹 '{$folder['name']}' 已成功删除");
    } else {
        json_response(false, '❌ 删除文件夹失败：' . $conn->error);
    }
    
} catch (Exception $e) {
    json_response(false, '❌ 系统错误：' . $e->getMessage());
}

$conn->close();
?>
