<?php
// 开启错误显示用于调试
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 检查用户是否已登录
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => '未登录']);
    exit();
}

include "db.php";

$user_id = $_SESSION['user']['id'];

// 处理POST请求
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('JSON解析失败: ' . json_last_error_msg());
        }
        
        $file_ids = $input['file_ids'] ?? [];
        $download_type = $input['type'] ?? 'files';
        
        if (empty($file_ids)) {
            throw new Exception('没有选择文件');
        }
        
        // 验证文件ID
        foreach ($file_ids as $file_id) {
            if (!is_numeric($file_id) || $file_id <= 0) {
                throw new Exception('无效的文件ID: ' . $file_id);
            }
        }
        
        $zip_filename = createZipFile($conn, $file_ids, $user_id, $download_type);
        echo json_encode(['success' => true, 'download_url' => $zip_filename]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit();
}

// 处理GET请求（下载文件）
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['file'])) {
    $zip_file = $_GET['file'];
    $zip_path = "temp/" . basename($zip_file);
    
    // 安全检查
    if (!file_exists($zip_path) || !preg_match('/^download_\d+_[a-f0-9]+\.zip$/', basename($zip_file))) {
        http_response_code(404);
        echo "文件不存在";
        exit();
    }
    
    // 输出文件
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . basename($zip_file) . '"');
    header('Content-Length: ' . filesize($zip_path));
    readfile($zip_path);
    
    // 下载后删除临时文件
    unlink($zip_path);
    exit();
}

/**
 * 创建ZIP文件
 */
function createZipFile($conn, $file_ids, $user_id, $download_type) {
    // 创建临时目录
    $temp_dir = "temp";
    if (!is_dir($temp_dir)) {
        if (!mkdir($temp_dir, 0755, true)) {
            throw new Exception("无法创建临时目录");
        }
    }
    
    // 检查目录是否可写
    if (!is_writable($temp_dir)) {
        throw new Exception("临时目录不可写");
    }
    
    // 生成唯一文件名
    $zip_filename = "download_" . time() . "_" . md5(uniqid()) . ".zip";
    $zip_path = $temp_dir . "/" . $zip_filename;
    
    // 检查ZipArchive扩展
    if (!class_exists('ZipArchive')) {
        throw new Exception("ZipArchive扩展不可用");
    }
    
    $zip = new ZipArchive();
    if ($zip->open($zip_path, ZipArchive::CREATE) !== TRUE) {
        throw new Exception("无法创建ZIP文件");
    }
    
    $file_count = 0;
    $placeholders = implode(',', array_fill(0, count($file_ids), '?'));
    
    // 构建查询条件 - 只检查uploader字段
    $sql = "SELECT id, filename, filepath FROM files WHERE id IN ($placeholders) AND uploader = ?";
    $params = array_merge($file_ids, [$user_id]);
    $types = str_repeat('i', count($file_ids)) . 'i';
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("SQL准备失败: " . $conn->error);
    }
    
    $stmt->bind_param($types, ...$params);
    if (!$stmt->execute()) {
        throw new Exception("SQL执行失败: " . $stmt->error);
    }
    
    $result = $stmt->get_result();
    
    while ($file = $result->fetch_assoc()) {
        $file_path = $file['filepath'];
        $file_name = $file['filename'];
        
        if (file_exists($file_path)) {
            // 处理重名文件
            $counter = 1;
            $original_name = $file_name;
            $name_without_ext = pathinfo($original_name, PATHINFO_FILENAME);
            $extension = pathinfo($original_name, PATHINFO_EXTENSION);
            
            while ($zip->locateName($file_name) !== false) {
                if ($extension) {
                    $file_name = $name_without_ext . "_{$counter}." . $extension;
                } else {
                    $file_name = $original_name . "_{$counter}";
                }
                $counter++;
            }
            
            if ($zip->addFile($file_path, $file_name)) {
                $file_count++;
            }
        }
    }
    
    $stmt->close();
    
    if ($file_count === 0) {
        $zip->close();
        if (file_exists($zip_path)) {
            unlink($zip_path);
        }
        throw new Exception("没有找到可下载的文件");
    }
    
    // 添加说明文件
    $readme_content = "文件下载说明\n";
    $readme_content .= "==================\n\n";
    $readme_content .= "下载时间: " . date('Y-m-d H:i:s') . "\n";
    $readme_content .= "文件数量: {$file_count} 个\n";
    $readme_content .= "下载类型: " . getDownloadTypeName($download_type) . "\n\n";
    $readme_content .= "感谢使用我们的文件管理系统！\n";
    
    $zip->addFromString("README.txt", $readme_content);
    
    if (!$zip->close()) {
        throw new Exception("ZIP文件关闭失败");
    }
    
    return $zip_filename;
}

/**
 * 获取下载类型名称
 */
function getDownloadTypeName($type) {
    $types = [
        'files' => '多文件下载',
        'folder' => '文件夹下载',
        'group' => '群组文件下载'
    ];
    return $types[$type] ?? '批量下载';
}

/**
 * 清理过期的临时文件
 */
function cleanupTempFiles() {
    $temp_dir = "temp";
    if (!is_dir($temp_dir)) return;
    
    $files = glob($temp_dir . "/download_*.zip");
    $expire_time = time() - 3600; // 1小时过期
    
    foreach ($files as $file) {
        if (filemtime($file) < $expire_time) {
            unlink($file);
        }
    }
}

// 定期清理临时文件
if (rand(1, 100) === 1) {
    cleanupTempFiles();
}
?>
