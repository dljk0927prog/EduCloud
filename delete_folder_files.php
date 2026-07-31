<?php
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
    
    $folder_id = $input['folder_id'] ?? 0;
    $files = $input['files'] ?? [];
    
    if (empty($folder_id)) {
        throw new Exception('文件夹ID不能为空');
    }
    
    if (empty($files)) {
        throw new Exception('没有选择文件');
    }
    
    // 验证文件夹权限
    $folder_stmt = $conn->prepare("SELECT id FROM folders WHERE id = ? AND creator_id = ?");
    $folder_stmt->bind_param("ii", $folder_id, $user_id);
    $folder_stmt->execute();
    $folder_result = $folder_stmt->get_result();
    
    if ($folder_result->num_rows === 0) {
        throw new Exception('文件夹不存在或无权限访问');
    }
    $folder_stmt->close();
    
    // 开始事务
    $conn->begin_transaction();
    
    $deleted_count = 0;
    $errors = [];
    
    foreach ($files as $file_info) {
        $file_name = $file_info['fileId'];
        $source = $file_info['source'];
        
        if ($source === 'folder_files') {
            // 删除 folder_files 表中的文件
            $query = $conn->prepare("SELECT file_path FROM folder_files WHERE folder_id = ? AND file_name = ?");
            $query->bind_param("is", $folder_id, $file_name);
            $query->execute();
            $result = $query->get_result();
            
            if ($row = $result->fetch_assoc()) {
                // 删除物理文件
                if (file_exists($row['file_path'])) {
                    @unlink($row['file_path']);
                }
                
                // 删除数据库记录
                $del = $conn->prepare("DELETE FROM folder_files WHERE folder_id = ? AND file_name = ?");
                $del->bind_param("is", $folder_id, $file_name);
                if ($del->execute()) {
                    $deleted_count++;
                } else {
                    $errors[] = "删除文件 '{$file_name}' 失败";
                }
                $del->close();
            }
            $query->close();
            
        } elseif ($source === 'files') {
            // 从 files 表中移除文件夹关联，不删除文件本身
            // 当source为'files'时，fileId实际上是文件的id
            // 管理员可以移除所有文件的关联，普通用户只能移除自己的文件
            if ($_SESSION['user']['role'] === 'admin') {
                $update = $conn->prepare("UPDATE files SET folder_id = NULL WHERE id = ? AND folder_id = ?");
                $update->bind_param("ii", $file_name, $folder_id);
            } else {
                $update = $conn->prepare("UPDATE files SET folder_id = NULL WHERE id = ? AND folder_id = ? AND uploader = ?");
                $update->bind_param("iii", $file_name, $folder_id, $user_id);
            }
            
            if ($update->execute()) {
                $deleted_count++;
            } else {
                $errors[] = "移除文件 '{$file_name}' 关联失败";
            }
            $update->close();
        }
    }
    
    // 如果有错误，回滚事务
    if (!empty($errors)) {
        $conn->rollback();
        echo json_encode([
            'success' => false,
            'error' => '部分文件删除失败: ' . implode(', ', $errors)
        ]);
        exit();
    }
    
    // 提交事务
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'deleted_count' => $deleted_count,
        'message' => "成功删除 {$deleted_count} 个文件"
    ]);
    
} catch (Exception $e) {
    // 如果有事务在进行，回滚
    if ($conn->connect_errno === 0) {
        $conn->rollback();
    }
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

$conn->close();
?>
