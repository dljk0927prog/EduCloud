<?php
/**
 * 下载文件夹脚本 - 将选中的文件夹打包成ZIP文件
 */

require_once 'db.php';
require_once 'language.php';

session_start();

// 检查用户是否登录
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error' => '请先登录']);
    exit();
}

// 检查请求方法
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => '不支持的请求方法']);
    exit();
}

// 检查是否有选中的文件夹
if (!isset($_POST['folder_ids']) || empty($_POST['folder_ids'])) {
    http_response_code(400);
    echo json_encode(['error' => '请选择要下载的文件夹']);
    exit();
}

$user_id = $_SESSION['user']['id'];
$folder_ids = $_POST['folder_ids'];

// 验证文件夹ID数组
if (!is_array($folder_ids)) {
    http_response_code(400);
    echo json_encode(['error' => '无效的文件夹ID格式']);
    exit();
}

// 过滤和验证文件夹ID
$valid_folder_ids = [];
foreach ($folder_ids as $folder_id) {
    $folder_id = intval($folder_id);
    if ($folder_id > 0) {
        $valid_folder_ids[] = $folder_id;
    }
}

if (empty($valid_folder_ids)) {
    http_response_code(400);
    echo json_encode(['error' => '没有有效的文件夹ID']);
    exit();
}

// 检查用户是否有权限访问这些文件夹
$placeholders = str_repeat('?,', count($valid_folder_ids) - 1) . '?';
$stmt = $conn->prepare("SELECT id, folder_name FROM folders WHERE id IN ($placeholders) AND user_id = ?");
$stmt->bind_param(str_repeat('i', count($valid_folder_ids) + 1), ...array_merge($valid_folder_ids, [$user_id]));
$stmt->execute();
$result = $stmt->get_result();

$folders_to_download = [];
while ($row = $result->fetch_assoc()) {
    $folders_to_download[] = $row;
}

if (empty($folders_to_download)) {
    http_response_code(403);
    echo json_encode(['error' => '没有找到可下载的文件夹或权限不足']);
    exit();
}

// 创建临时目录
$temp_dir = sys_get_temp_dir() . '/drive_download_' . uniqid();
if (!mkdir($temp_dir, 0755, true)) {
    http_response_code(500);
    echo json_encode(['error' => '无法创建临时目录']);
    exit();
}

try {
    // 为每个文件夹创建目录并复制文件
    foreach ($folders_to_download as $folder) {
        $folder_path = $temp_dir . '/' . $folder['folder_name'];
        if (!mkdir($folder_path, 0755, true)) {
            throw new Exception("无法创建文件夹: " . $folder['folder_name']);
        }
        
        // 获取文件夹内的所有文件
        $stmt = $conn->prepare("SELECT file_name, file_path FROM files WHERE folder_id = ?");
        $stmt->bind_param('i', $folder['id']);
        $stmt->execute();
        $files_result = $stmt->get_result();
        
        while ($file = $files_result->fetch_assoc()) {
            $source_file = $file['file_path'];
            $dest_file = $folder_path . '/' . $file['file_name'];
            
            // 检查源文件是否存在
            if (file_exists($source_file)) {
                if (!copy($source_file, $dest_file)) {
                    throw new Exception("无法复制文件: " . $file['file_name']);
                }
            } else {
                // 如果文件不存在，创建一个占位符文件
                file_put_contents($dest_file, "文件不存在或已被移动: " . $file['file_name']);
            }
        }
    }
    
    // 创建ZIP文件
    $zip_filename = 'folders_' . date('Y-m-d_H-i-s') . '.zip';
    $zip_path = $temp_dir . '/' . $zip_filename;
    
    $zip = new ZipArchive();
    if ($zip->open($zip_path, ZipArchive::CREATE) !== TRUE) {
        throw new Exception("无法创建ZIP文件");
    }
    
    // 添加所有文件和文件夹到ZIP
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($temp_dir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    
    foreach ($iterator as $file) {
        $filePath = $file->getRealPath();
        $relativePath = substr($filePath, strlen($temp_dir) + 1);
        
        if ($file->isDir()) {
            $zip->addEmptyDir($relativePath);
        } else {
            $zip->addFile($filePath, $relativePath);
        }
    }
    
    $zip->close();
    
    // 检查ZIP文件是否创建成功
    if (!file_exists($zip_path)) {
        throw new Exception("ZIP文件创建失败");
    }
    
    // 设置响应头
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $zip_filename . '"');
    header('Content-Length: ' . filesize($zip_path));
    header('Cache-Control: no-cache, must-revalidate');
    header('Expires: 0');
    
    // 输出ZIP文件内容
    readfile($zip_path);
    
    // 清理临时文件
    unlink($zip_path);
    
} catch (Exception $e) {
    // 清理临时目录
    removeDirectory($temp_dir);
    
    http_response_code(500);
    echo json_encode(['error' => '下载失败: ' . $e->getMessage()]);
    exit();
    
} finally {
    // 确保清理临时目录
    removeDirectory($temp_dir);
}

// 清理临时目录的函数
function removeDirectory($dir) {
    if (!is_dir($dir)) {
        return;
    }
    
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    
    foreach ($iterator as $file) {
        if ($file->isDir()) {
            rmdir($file->getRealPath());
        } else {
            unlink($file->getRealPath());
        }
    }
    
    rmdir($dir);
}

$conn->close();
?>
