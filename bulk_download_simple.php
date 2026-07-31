<?php
session_start();
include "db.php";

// 检查用户是否已登录
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => '未登录']);
    exit();
}

$user_id = $_SESSION['user']['id'];

// 处理POST请求
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('JSON解析失败: ' . json_last_error_msg());
        }
        
        $file_ids = $input['file_ids'] ?? [];
        
        if (empty($file_ids)) {
            throw new Exception('没有选择文件');
        }
        
        // 验证文件ID
        foreach ($file_ids as $file_id) {
            if (!is_numeric($file_id) || $file_id <= 0) {
                throw new Exception('无效的文件ID: ' . $file_id);
            }
        }
        
        // 检查文件是否存在且属于用户
        $placeholders = implode(',', array_fill(0, count($file_ids), '?'));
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
        $files = [];
        
        while ($file = $result->fetch_assoc()) {
            if (file_exists($file['filepath'])) {
                $files[] = $file;
            }
        }
        
        $stmt->close();
        
        if (empty($files)) {
            throw new Exception("没有找到可下载的文件");
        }
        
        // 返回文件列表供前端处理
        echo json_encode([
            'success' => true, 
            'files' => $files,
            'message' => '找到 ' . count($files) . ' 个文件'
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit();
}

// 处理GET请求（单个文件下载）
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['file_id'])) {
    $file_id = intval($_GET['file_id']);
    
    // 检查文件权限
    $stmt = $conn->prepare("SELECT filename, filepath FROM files WHERE id = ? AND uploader = ?");
    $stmt->bind_param("ii", $file_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $filepath = $row['filepath'];
        $filename = $row['filename'];
        
        if (file_exists($filepath)) {
            // 设置下载头
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . filesize($filepath));
            header('Cache-Control: no-cache, must-revalidate');
            header('Pragma: no-cache');
            
            // 输出文件内容
            readfile($filepath);
            exit();
        } else {
            http_response_code(404);
            echo "文件不存在";
        }
    } else {
        http_response_code(403);
        echo "无权访问该文件";
    }
    exit();
}

// 如果没有参数，显示帮助信息
echo json_encode([
    'success' => false, 
    'error' => '请使用POST方法发送文件ID列表，或使用GET方法下载单个文件'
]);
?>
