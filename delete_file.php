<?php
session_start();
include 'db.php';
include_once 'languages.php';

// 获取当前主题设置
$current_theme = "light"; // 默认主题
$res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'theme_mode'");
if ($res && $row = $res->fetch_assoc()) {
    $current_theme = $row['setting_value'];
}

function json_response($success, $message) {
    header('Content-Type: application/json');
    echo json_encode(['success' => $success, 'message' => $message]);
    exit;
}

if (!isset($_SESSION['user'])) {
    json_response(false, '❌ 未登录');
}

$current_user_id = intval($_SESSION['user']['id']);
$current_user_role = $_SESSION['user']['role'] ?? 'user';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, '❌ 请求方式错误');
}

$fileId = intval($_POST['file_id'] ?? 0);

if (!$fileId) {
    json_response(false, '❌ 文件ID缺失');
}

// 简化的权限检查：管理员可以删除任何文件，普通用户只能删除自己的文件
$can_delete = false;

if ($current_user_role === 'admin') {
    // 管理员可以删除任何文件
    $stmt = $conn->prepare("SELECT filepath, uploader, folder_id, group_id FROM files WHERE id = ?");
    $stmt->bind_param("i", $fileId);
    $can_delete = true;
} else {
    // 普通用户只能删除自己的文件
    $stmt = $conn->prepare("SELECT filepath, uploader, folder_id, group_id FROM files WHERE id = ? AND uploader = ?");
    $stmt->bind_param("ii", $fileId, $current_user_id);
}

$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    json_response(false, '❌ 文件不存在或权限不足');
}

$file_data = $result->fetch_assoc();
$filepath = $file_data['filepath'];
$folder_id = $file_data['folder_id'];
$group_id = $file_data['group_id'];

$stmt->close();

// 添加调试日志
error_log("delete_file.php - 删除文件 - ID: {$fileId}, 路径: {$filepath}, 文件夹ID: {$folder_id}, 群组ID: {$group_id}, 用户角色: {$current_user_role}");

// 路径验证 - 更加灵活的处理
$baseDir = realpath(__DIR__ . '/uploads');
$realPath = realpath($filepath);

// 如果文件路径是相对路径，尝试转换为绝对路径
if (!$realPath && strpos($filepath, 'uploads/') === 0) {
    $realPath = realpath(__DIR__ . '/' . $filepath);
}

// 如果仍然无法获取真实路径，但文件确实存在，则继续
if (!$realPath) {
    if (file_exists($filepath)) {
        $realPath = $filepath;
    } else {
        // 尝试其他可能的路径
        $possible_paths = [
            $filepath,
            __DIR__ . '/' . $filepath,
            __DIR__ . '/uploads/' . basename($filepath),
            'uploads/' . basename($filepath)
        ];
        
        foreach ($possible_paths as $path) {
            if (file_exists($path)) {
                $realPath = $path;
                break;
            }
        }
        
        if (!$realPath) {
            // 即使文件不存在，也允许删除数据库记录
            error_log("delete_file.php - 警告：文件不存在，但继续删除数据库记录 - 路径: {$filepath}");
        }
    }
}

// 安全检查：确保文件路径在允许的目录内（如果文件存在的话）
if ($realPath && $baseDir) {
    $realPath = realpath($realPath);
    if ($realPath && strpos($realPath, $baseDir) !== 0) {
        // 如果不在 uploads 目录内，检查是否为相对路径
        if (strpos($filepath, 'uploads/') === 0 || strpos($filepath, './uploads/') === 0) {
            // 允许相对路径
        } else {
            json_response(false, '❌ 非法文件路径: ' . $filepath);
        }
    }
}

// 开始事务
$conn->begin_transaction();

try {
    // 删除数据库记录
    $stmt = $conn->prepare("DELETE FROM files WHERE id = ?");
    $stmt->bind_param("i", $fileId);
    if (!$stmt->execute()) {
        throw new Exception('数据库删除失败');
    }
    $stmt->close();

    // 删除文件（如果存在的话）
    if ($realPath && file_exists($realPath)) {
        if (!unlink($realPath)) {
            error_log("delete_file.php - 警告：文件删除失败，但数据库记录已删除 - 路径: {$realPath}");
            // 不抛出异常，因为数据库记录已经删除
        }
    }

    // 提交事务
    $conn->commit();
    
    json_response(true, '✅ 文件已成功删除');
    
} catch (Exception $e) {
    // 回滚事务
    $conn->rollback();
    error_log("delete_file.php - 错误: " . $e->getMessage());
    json_response(false, '❌ ' . $e->getMessage());
}
?>
