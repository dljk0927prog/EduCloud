<?php
session_start();
include "db.php";

// 检查用户是否已登录
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo "未登录";
    exit();
}

$user_id = $_SESSION['user']['id'];
$folder_id = intval($_GET['folder_id'] ?? 0);
$file_name = $_GET['file_name'] ?? '';

if (empty($folder_id) || empty($file_name)) {
    http_response_code(400);
    echo "参数错误";
    exit();
}

try {
    // 验证文件夹权限
    $folder_stmt = $conn->prepare("SELECT id FROM folders WHERE id = ? AND creator_id = ?");
    $folder_stmt->bind_param("ii", $folder_id, $user_id);
    $folder_stmt->execute();
    $folder_result = $folder_stmt->get_result();
    
    if ($folder_result->num_rows === 0) {
        throw new Exception('文件夹不存在或无权限访问');
    }
    $folder_stmt->close();
    
    // 查询文件信息
    $file_stmt = $conn->prepare("SELECT file_path FROM folder_files WHERE folder_id = ? AND file_name = ?");
    $file_stmt->bind_param("is", $folder_id, $file_name);
    $file_stmt->execute();
    $file_result = $file_stmt->get_result();
    
    if ($file_result->num_rows === 0) {
        throw new Exception('文件不存在');
    }
    
    $file = $file_result->fetch_assoc();
    $file_path = $file['file_path'];
    
    if (!file_exists($file_path)) {
        throw new Exception('文件不存在');
    }
    
    // 设置下载头
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $file_name . '"');
    header('Content-Length: ' . filesize($file_path));
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    
    // 输出文件内容
    readfile($file_path);
    exit();
    
} catch (Exception $e) {
    http_response_code(404);
    echo "下载失败: " . $e->getMessage();
}

$conn->close();
?>
