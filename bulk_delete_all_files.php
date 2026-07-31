<?php
session_start();
include 'db.php';
include_once 'languages.php';

// 设置响应头为JSON
header('Content-Type: application/json');

function json_response($success, $message, $deleted_count = 0) {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'deleted_count' => $deleted_count
    ]);
    exit;
}

// 检查用户是否登录且是管理员
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    json_response(false, '❌ 权限不足');
}

// 获取POST数据
$data = json_decode(file_get_contents('php://input'), true);
$file_ids = $data['file_ids'] ?? [];

if (empty($file_ids)) {
    json_response(false, '❌ 未选择任何文件');
}

try {
    $conn->begin_transaction();
    
    $deleted_count = 0;
    $errors = [];
    
    foreach ($file_ids as $file_id) {
        $file_id = intval($file_id);
        
        // 获取文件信息
        $stmt = $conn->prepare("SELECT filepath FROM files WHERE id = ?");
        $stmt->bind_param("i", $file_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $errors[] = "文件ID {$file_id} 不存在";
            continue;
        }
        
        $file_info = $result->fetch_assoc();
        $filepath = $file_info['filepath'];
        
        // 路径验证
        $baseDir = realpath(__DIR__ . '/uploads');
        $realPath = realpath($filepath);
        if (!$realPath || strpos($realPath, $baseDir) !== 0) {
            $errors[] = "文件ID {$file_id} 路径非法";
            continue;
        }
        
        try {
            // 删除数据库记录
            $delete_stmt = $conn->prepare("DELETE FROM files WHERE id = ?");
            $delete_stmt->bind_param("i", $file_id);
            
            if (!$delete_stmt->execute()) {
                throw new Exception("数据库删除失败");
            }
            
            // 删除物理文件
            if (file_exists($realPath)) {
                if (!unlink($realPath)) {
                    throw new Exception("文件删除失败");
                }
            }
            
            $deleted_count++;
            $delete_stmt->close();
            
        } catch (Exception $e) {
            $errors[] = "文件ID {$file_id}: " . $e->getMessage();
            if ($delete_stmt) {
                $delete_stmt->close();
            }
            continue;
        }
        $stmt->close();
    }
    
    if ($deleted_count > 0) {
        $conn->commit();
        $message = "✅ 成功删除 {$deleted_count} 个文件";
        if (!empty($errors)) {
            $message .= "，但有 " . count($errors) . " 个错误：" . implode("; ", $errors);
        }
        json_response(true, $message, $deleted_count);
    } else {
        $conn->rollback();
        json_response(false, "❌ 没有文件被删除：" . implode("; ", $errors));
    }
    
} catch (Exception $e) {
    $conn->rollback();
    json_response(false, '❌ 系统错误：' . $e->getMessage());
}

$conn->close();
?>
