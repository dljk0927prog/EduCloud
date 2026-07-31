<?php
session_start();
include "db.php";

// 设置JSON响应头
header('Content-Type: application/json');

// 检查用户是否已登录
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => '未登录']);
    exit();
}

// 检查请求方法
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => '方法不允许']);
    exit();
}

$user_id = $_SESSION['user']['id'];

try {
    // 获取POST数据
    $group_id = isset($_POST['group_id']) ? intval($_POST['group_id']) : 0;
    $new_group_name = isset($_POST['new_group_name']) ? trim($_POST['new_group_name']) : '';
    
    if ($group_id <= 0) {
        throw new Exception('无效的群组ID');
    }
    
    if (empty($new_group_name)) {
        throw new Exception('群组名称不能为空');
    }
    
    if (strlen($new_group_name) < 2) {
        throw new Exception('群组名称至少需要2个字符');
    }
    
    if (strlen($new_group_name) > 50) {
        throw new Exception('群组名称不能超过50个字符');
    }
    
    // 检查用户权限（群主或管理员）
    $checkAdmin = $conn->prepare("SELECT is_admin FROM group_members WHERE group_id = ? AND user_id = ?");
    $checkAdmin->bind_param("ii", $group_id, $user_id);
    $checkAdmin->execute();
    $adminResult = $checkAdmin->get_result();
    
    // 检查是否为群主
    $checkOwner = $conn->prepare("SELECT creator_id FROM `groups` WHERE id = ?");
    $checkOwner->bind_param("i", $group_id);
    $checkOwner->execute();
    $ownerResult = $checkOwner->get_result();
    $owner = $ownerResult->fetch_assoc();
    
    $isAdmin = ($adminResult->num_rows > 0 && intval($adminResult->fetch_assoc()['is_admin']) === 1);
    $isOwner = ($owner && $owner['creator_id'] == $user_id);
    
    if (!$isAdmin && !$isOwner) {
        throw new Exception('权限不足，只有群主或管理员可以修改群组设置');
    }
    
    // 检查群组名称是否已存在（排除当前群组）
    $checkName = $conn->prepare("SELECT id FROM `groups` WHERE group_name = ? AND id != ?");
    $checkName->bind_param("si", $new_group_name, $group_id);
    $checkName->execute();
    if ($checkName->get_result()->num_rows > 0) {
        throw new Exception('群组名称已存在，请使用其他名称');
    }
    
    // 开始事务
    $conn->begin_transaction();
    
    try {
        // 更新群组名称
        $updateName = $conn->prepare("UPDATE `groups` SET group_name = ? WHERE id = ?");
        $updateName->bind_param("si", $new_group_name, $group_id);
        
        if (!$updateName->execute()) {
            throw new Exception('更新群组名称失败: ' . $updateName->error);
        }
        
        // 处理群组头像上传
        if (isset($_FILES['group_photo']) && $_FILES['group_photo']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['group_photo'];
            
            // 验证文件类型
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            if (!in_array($file['type'], $allowed_types)) {
                throw new Exception('只支持 JPG, PNG, GIF 格式的图片');
            }
            
            // 验证文件大小（最大5MB）
            if ($file['size'] > 5 * 1024 * 1024) {
                throw new Exception('图片文件大小不能超过5MB');
            }
            
            // 生成唯一文件名
            $upload_dir = "uploads/group_photos/";
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $new_filename = 'group_' . $group_id . '_' . time() . '_' . uniqid() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            // 移动上传的文件
            if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
                throw new Exception('上传群组头像失败');
            }
            
            // 获取旧头像路径（如果存在）
            $oldPhoto = $conn->prepare("SELECT group_photo FROM `groups` WHERE id = ?");
            $oldPhoto->bind_param("i", $group_id);
            $oldPhoto->execute();
            $oldPhotoResult = $oldPhoto->get_result();
            $oldPhotoPath = $oldPhotoResult->fetch_assoc()['group_photo'];
            
            // 更新数据库中的头像路径
            $updatePhoto = $conn->prepare("UPDATE `groups` SET group_photo = ? WHERE id = ?");
            $updatePhoto->bind_param("si", $upload_path, $group_id);
            
            if (!$updatePhoto->execute()) {
                throw new Exception('更新群组头像失败: ' . $updatePhoto->error);
            }
            
            // 删除旧头像文件（如果存在且不是默认头像）
            if (!empty($oldPhotoPath) && file_exists($oldPhotoPath) && strpos($oldPhotoPath, 'uploads/group_photos/') === 0) {
                @unlink($oldPhotoPath);
            }
        }
        
        // 提交事务
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => '群组设置更新成功',
            'group_name' => $new_group_name
        ]);
        
    } catch (Exception $e) {
        // 回滚事务
        $conn->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

$conn->close();
?>

