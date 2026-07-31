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
// 获取POST数据
$input = file_get_contents('php://input');
$post_data = json_decode($input, true);

$group_id = intval($post_data['group_id'] ?? 0);
$file_ids = $post_data['file_ids'] ?? [];

if (!$group_id || empty($file_ids)) {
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
    
    // 检查用户权限
    $isGroupOwner = false;
    $isGroupAdmin = false;
    
    // 检查是否为群主
    $owner_check = $conn->prepare("SELECT creator_id FROM `groups` WHERE id = ?");
    $owner_check->bind_param("i", $group_id);
    $owner_check->execute();
    $owner_result = $owner_check->get_result()->fetch_assoc();
    
    if ($owner_result && $owner_result['creator_id'] == $current_user_id) {
        $isGroupOwner = true;
    }
    
    // 检查是否为群组管理员
    if (!$isGroupOwner) {
        $admin_check = $conn->prepare("SELECT is_admin FROM group_members WHERE group_id = ? AND user_id = ?");
        $admin_check->bind_param("ii", $group_id, $current_user_id);
        $admin_check->execute();
        $admin_result = $admin_check->get_result()->fetch_assoc();
        
        if ($admin_result && $admin_result['is_admin'] == 1) {
            $isGroupAdmin = true;
        }
    }
    
    // 权限检查：只有群主、群组管理员或文件上传者可以删除文件
    $deleted_count = 0;
    $errors = [];
    
    foreach ($file_ids as $file_id) {
        $file_id = intval($file_id);
        
        // 获取文件信息
        $file_stmt = $conn->prepare("SELECT filepath, uploader FROM files WHERE id = ? AND group_id = ?");
        $file_stmt->bind_param("ii", $file_id, $group_id);
        $file_stmt->execute();
        $file_result = $file_stmt->get_result();
        
        if ($file_result->num_rows === 0) {
            $errors[] = "文件ID {$file_id} 不存在";
            continue;
        }
        
        $file_info = $file_result->fetch_assoc();
        $can_delete = false;
        
        // 1. 文件上传者可以删除自己的文件
        if ($file_info['uploader'] == $current_user_id) {
            $can_delete = true;
        }
        
        // 2. 群主可以删除任何文件
        if ($isGroupOwner) {
            $can_delete = true;
        }
        
        // 3. 群组管理员可以删除任何文件
        if ($isGroupAdmin) {
            $can_delete = true;
        }
        
        if (!$can_delete) {
            $errors[] = "文件ID {$file_id} 权限不足";
            continue;
        }
        
        // 删除文件
        $filepath = $file_info['filepath'];
        
        // 路径验证
        $baseDir = realpath(__DIR__ . '/uploads');
        $realPath = realpath($filepath);
        if (!$realPath || strpos($realPath, $baseDir) !== 0) {
            $errors[] = "文件ID {$file_id} 路径非法";
            continue;
        }
        
        // 删除数据库记录
        $delete_stmt = $conn->prepare("DELETE FROM files WHERE id = ? AND group_id = ?");
        $delete_stmt->bind_param("ii", $file_id, $group_id);
        
        if ($delete_stmt->execute()) {
            // 删除物理文件
            if (file_exists($realPath) && unlink($realPath)) {
                $deleted_count++;
            } else {
                $errors[] = "文件ID {$file_id} 记录已删除但文件删除失败";
            }
        } else {
            $errors[] = "文件ID {$file_id} 数据库删除失败";
        }
        
        $delete_stmt->close();
        $file_stmt->close();
    }
    
    if ($deleted_count > 0) {
        $message = "✅ 成功删除 {$deleted_count} 个文件";
        if (!empty($errors)) {
            $message .= "，但有 " . count($errors) . " 个错误：" . implode("; ", $errors);
        }
        json_response(true, $message);
    } else {
        json_response(false, "❌ 没有文件被删除：" . implode("; ", $errors));
    }
    
} catch (Exception $e) {
    json_response(false, '❌ 系统错误：' . $e->getMessage());
}

$conn->close();
?>
