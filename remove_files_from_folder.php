<?php
/**
 * 移出文件夹 - 不删除文件，仅移出当前文件夹
 */

session_start();
require_once 'db.php';

// 检查用户是否登录
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => '请先登录']);
    exit();
}

// 检查请求方法
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => '方法不允许']);
    exit();
}

// 获取POST数据
$raw_input = file_get_contents('php://input');
$input = json_decode($raw_input, true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'JSON解析失败']);
    exit();
}

// 验证必需参数
if (!isset($input['file_ids']) || !isset($input['group_id']) || !isset($input['current_folder_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => '参数缺失']);
    exit();
}

$file_ids = $input['file_ids'];
$group_id = intval($input['group_id']);
$current_folder_id = intval($input['current_folder_id']);
$user_id = $_SESSION['user']['id'];

// 验证群组权限
$check = $conn->prepare("SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?");
$check->bind_param("ii", $group_id, $user_id);
$check->execute();
if (!$check->get_result()->fetch_assoc()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => '您不属于此群组']);
    exit();
}

// 验证文件夹权限
$folderCheck = $conn->prepare("SELECT 1 FROM group_folders WHERE id = ? AND group_id = ?");
$folderCheck->bind_param("ii", $current_folder_id, $group_id);
$folderCheck->execute();
if (!$folderCheck->get_result()->fetch_assoc()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => '文件夹不存在或无权限访问']);
    exit();
}

try {
    $conn->begin_transaction();
    
    $removed_count = 0;
    
    foreach ($file_ids as $file_id) {
        $file_id = intval($file_id);
        
        // 检查文件是否存在且属于当前文件夹
        $fileCheck = $conn->prepare("SELECT id, filename FROM files WHERE id = ? AND group_id = ? AND folder_id = ?");
        $fileCheck->bind_param("iii", $file_id, $group_id, $current_folder_id);
        $fileCheck->execute();
        $file = $fileCheck->get_result()->fetch_assoc();
        
        if ($file) {
            // 将文件的 folder_id 设置为 NULL（移出文件夹）
            $updateStmt = $conn->prepare("UPDATE files SET folder_id = NULL WHERE id = ?");
            $updateStmt->bind_param("i", $file_id);
            
            if ($updateStmt->execute()) {
                $removed_count++;
            }
        }
    }
    
    if ($removed_count > 0) {
        $conn->commit();
        echo json_encode([
            'success' => true,
            'removed_count' => $removed_count,
            'message' => "成功移出 {$removed_count} 个文件"
        ]);
    } else {
        $conn->rollback();
        echo json_encode([
            'success' => false,
            'error' => '没有文件被移出'
        ]);
    }
    
} catch (Exception $e) {
    $conn->rollback();
    error_log("移出文件夹错误: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => '移出文件时发生错误'
    ]);
}
?>
