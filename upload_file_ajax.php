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

// 检查是否有文件上传
if (!isset($_FILES['files']) || empty($_FILES['files']['name'][0])) {
    echo json_encode(['success' => false, 'message' => '请选择要上传的文件']);
    exit();
}

$target_folder = trim($_POST['target_folder'] ?? '');
$upload_success_count = 0;
$upload_failed_count = 0;
$errors = [];

// 处理每个上传的文件
foreach ($_FILES['files']['tmp_name'] as $index => $tmp_name) {
    if ($_FILES['files']['error'][$index] === UPLOAD_ERR_OK) {
        $filename = $_FILES['files']['name'][$index];
        $file_size = $_FILES['files']['size'][$index];
        
        // 验证文件名
        if (empty($filename)) {
            $errors[] = "文件 {$index + 1}: 文件名为空";
            $upload_failed_count++;
            continue;
        }
        
        // 验证文件大小（限制为100MB）
        if ($file_size > 100 * 1024 * 1024) {
            $errors[] = "文件 {$filename}: 文件大小超过100MB限制";
            $upload_failed_count++;
            continue;
        }
        
        // 生成安全的文件名
        $file_extension = pathinfo($filename, PATHINFO_EXTENSION);
        $safe_filename = uniqid('file_') . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
        
        // 确定上传路径
        if (!empty($target_folder)) {
            $upload_dir = "uploads/" . $target_folder . "/";
        } else {
            $upload_dir = "uploads/";
        }
        
        // 创建目录（如果不存在）
        if (!is_dir($upload_dir)) {
            if (!mkdir($upload_dir, 0755, true)) {
                $errors[] = "文件 {$filename}: 无法创建目标目录";
                $upload_failed_count++;
                continue;
            }
        }
        
        $filepath = $upload_dir . $safe_filename;
        
        // 移动上传的文件
        if (move_uploaded_file($tmp_name, $filepath)) {
            try {
                // 插入数据库
                $stmt = $conn->prepare("INSERT INTO files (filename, filepath, uploader, uploaded_at) VALUES (?, ?, ?, NOW())");
                $stmt->bind_param("ssi", $filename, $filepath, $user_id);
                
                if ($stmt->execute()) {
                    $upload_success_count++;
                } else {
                    // 如果数据库插入失败，删除已上传的文件
                    unlink($filepath);
                    $errors[] = "文件 {$filename}: 数据库操作失败";
                    $upload_failed_count++;
                }
            } catch (Exception $e) {
                // 如果出现异常，删除已上传的文件
                unlink($filepath);
                $errors[] = "文件 {$filename}: " . $e->getMessage();
                $upload_failed_count++;
            }
        } else {
            $errors[] = "文件 {$filename}: 文件上传失败";
            $upload_failed_count++;
        }
    } else {
        $upload_failed_count++;
        switch ($_FILES['files']['error'][$index]) {
            case UPLOAD_ERR_INI_SIZE:
                $errors[] = "文件 {$index + 1}: 文件大小超过PHP配置限制";
                break;
            case UPLOAD_ERR_FORM_SIZE:
                $errors[] = "文件 {$index + 1}: 文件大小超过表单限制";
                break;
            case UPLOAD_ERR_PARTIAL:
                $errors[] = "文件 {$index + 1}: 文件上传不完整";
                break;
            case UPLOAD_ERR_NO_FILE:
                $errors[] = "文件 {$index + 1}: 没有文件被上传";
                break;
            default:
                $errors[] = "文件 {$index + 1}: 上传错误代码 " . $_FILES['files']['error'][$index];
        }
    }
}

// 返回结果
if ($upload_success_count > 0) {
    $message = "成功上传 {$upload_success_count} 个文件";
    if ($upload_failed_count > 0) {
        $message .= "，{$upload_failed_count} 个文件上传失败";
    }
    if (!empty($errors)) {
        $message .= "。错误详情：" . implode('; ', array_slice($errors, 0, 3));
        if (count($errors) > 3) {
            $message .= " 等";
        }
    }
    
    echo json_encode([
        'success' => true, 
        'message' => $message,
        'uploaded_count' => $upload_success_count,
        'failed_count' => $upload_failed_count
    ]);
} else {
    echo json_encode([
        'success' => false, 
        'message' => '所有文件上传失败。错误详情：' . implode('; ', $errors)
    ]);
}
?>
