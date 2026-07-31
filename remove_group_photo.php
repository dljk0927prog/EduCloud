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
    $input = json_decode(file_get_contents('php://input'), true);
    $group_id = isset($input['group_id']) ? intval($input['group_id']) : 0;
    
    if ($group_id <= 0) {
        throw new Exception('无效的群组ID');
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
        throw new Exception('权限不足，只有群主或管理员可以删除群组头像');
    }
    
    // 获取当前群组头像路径
    $getPhoto = $conn->prepare("SELECT group_photo FROM `groups` WHERE id = ?");
    $getPhoto->bind_param("i", $group_id);
    $getPhoto->execute();
    $photoResult = $getPhoto->get_result();
    $currentPhoto = $photoResult->fetch_assoc();
    
    if (!$currentPhoto || empty($currentPhoto['group_photo'])) {
        throw new Exception('群组当前没有头像');
    }
    
    $photoPath = $currentPhoto['group_photo'];
    
    // 开始事务
    $conn->begin_transaction();
    
    try {
        // 从数据库中移除头像路径
        $removePhoto = $conn->prepare("UPDATE `groups` SET group_photo = NULL WHERE id = ?");
        $removePhoto->bind_param("i", $group_id);
        
        if (!$removePhoto->execute()) {
            throw new Exception('移除群组头像失败: ' . $removePhoto->error);
        }
        
        // 删除物理文件（如果存在且是群组头像目录下的文件）
        if (!empty($photoPath) && file_exists($photoPath) && strpos($photoPath, 'uploads/group_photos/') === 0) {
            if (!@unlink($photoPath)) {
                // 文件删除失败，记录日志但不影响数据库操作
                error_log("Failed to delete group photo file: " . $photoPath);
            }
        }
        
        // 提交事务
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => '群组头像已删除'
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

