<?php
/**
 * 处理AJAX创建群组文件夹请求
 */

// 确保没有输出缓冲问题
ob_clean();
error_reporting(E_ALL);
ini_set('display_errors', 0);

session_start();
include "db.php";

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
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('JSON解析失败: ' . json_last_error_msg());
    }
    
    $group_id = intval($input['group_id'] ?? 0);
    $folder_name = trim($input['folder_name'] ?? '');
    
    if ($group_id <= 0) {
        throw new Exception('无效的群组ID');
    }
    
    if (empty($folder_name)) {
        throw new Exception('请输入文件夹名称');
    }
    
    if (strlen($folder_name) < 2) {
        throw new Exception('文件夹名称至少需要2个字符');
    }
    
    if (strlen($folder_name) > 50) {
        throw new Exception('文件夹名称不能超过50个字符');
    }
    
    // 检查是否包含非法字符
    $invalid_chars = ['<', '>', ':', '"', '/', '\\', '|', '?', '*'];
    foreach ($invalid_chars as $char) {
        if (strpos($folder_name, $char) !== false) {
            throw new Exception('文件夹名称不能包含以下字符: < > : " / \\ | ? *');
        }
    }
    
    // 检查群组是否存在
    $group_check = $conn->prepare("SELECT id, group_name FROM `groups` WHERE id = ?");
    $group_check->bind_param("i", $group_id);
    $group_check->execute();
    $group_result = $group_check->get_result();
    
    if ($group_result->num_rows === 0) {
        throw new Exception('指定的群组不存在');
    }
    
    $group_info = $group_result->fetch_assoc();
    $group_check->close();
    
    // 检查文件夹名称是否已存在
    $folder_check = $conn->prepare("SELECT id FROM group_folders WHERE group_id = ? AND name = ?");
    $folder_check->bind_param("is", $group_id, $folder_name);
    $folder_check->execute();
    $folder_result = $folder_check->get_result();
    
    if ($folder_result->num_rows > 0) {
        throw new Exception('文件夹名称已存在，请使用其他名称');
    }
    
    $folder_check->close();
    
    // 开始事务
    $conn->begin_transaction();
    
    try {
        // 创建新文件夹
        $create_stmt = $conn->prepare("INSERT INTO group_folders (group_id, name, created_by, created_at) VALUES (?, ?, ?, NOW())");
        $create_stmt->bind_param("isi", $group_id, $folder_name, $user_id);
        
        if (!$create_stmt->execute()) {
            throw new Exception('创建文件夹失败: ' . $conn->error);
        }
        
        $folder_id = $conn->insert_id;
        $create_stmt->close();
        
        // 提交事务
        $conn->commit();
        
        // 返回成功响应
        echo json_encode([
            'success' => true,
            'message' => "成功创建文件夹 '{$folder_name}'",
            'folder_id' => $folder_id,
            'group_name' => $group_info['group_name'],
            'created_at' => date('Y-m-d H:i:s')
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
