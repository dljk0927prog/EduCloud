<?php
session_start();
include "db.php";
include_once "languages.php";

// 设置响应头为JSON
header('Content-Type: application/json');

// 检查用户是否登录
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => '用户未登录']);
    exit();
}

// 检查是否为POST请求
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => '无效的请求方法']);
    exit();
}

$user_id = $_SESSION['user']['id'];
$username = $_SESSION['user']['username'];
$folder_name = trim($_POST['folder_name'] ?? '');

// 验证文件夹名称
if (empty($folder_name)) {
    echo json_encode(['success' => false, 'message' => '文件夹名称不能为空']);
    exit();
}

// 基础校验：允许的文件夹名，避免特殊字符
// 使用兼容性更好的正则表达式
if (preg_match('/^[a-zA-Z0-9_\-\x{4e00}-\x{9fa5}]{1,50}$/u', $folder_name) !== 1) {
    echo json_encode(['success' => false, 'message' => '文件夹名称只能包含字母、数字、下划线、短横线和中文，且长度不超过50个字符']);
    exit();
}

$folder_path = "uploads/" . $folder_name;

// 检查文件夹是否已存在（文件系统层面）
if (is_dir($folder_path)) {
    echo json_encode(['success' => false, 'message' => '文件夹已存在，请换一个名字']);
    exit();
}

// 检查数据库中是否已存在同名文件夹（全局检查）
$check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM folders WHERE folder_name = ?");
$check_stmt->bind_param("s", $folder_name);
$check_stmt->execute();
$result = $check_stmt->get_result()->fetch_assoc();

if ($result['count'] > 0) {
    echo json_encode(['success' => false, 'message' => '文件夹名称已被使用，请换一个名字']);
    exit();
}

try {
    // 创建文件夹
    if (mkdir($folder_path, 0755, true)) {
        $created_at = date('Y-m-d H:i:s');

        // 插入数据库
        $stmt = $conn->prepare("INSERT INTO folders (folder_name, creator_id, creator_username, created_at) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("siss", $folder_name, $user_id, $username, $created_at);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => '文件夹创建成功']);
        } else {
            // 如果数据库插入失败，删除已创建的文件夹
            rmdir($folder_path);
            echo json_encode(['success' => false, 'message' => '数据库操作失败：' . $stmt->error]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => '创建文件夹失败，请检查权限']);
    }
} catch (Exception $e) {
    // 如果出现异常，尝试删除已创建的文件夹
    if (is_dir($folder_path)) {
        rmdir($folder_path);
    }
    echo json_encode(['success' => false, 'message' => '创建文件夹时出现错误：' . $e->getMessage()]);
}
?>
