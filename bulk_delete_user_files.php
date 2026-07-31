<?php
session_start();
include 'db.php';
include_once 'languages.php';

// 设置响应头为JSON
header('Content-Type: application/json');

function json_response($success, $message, $data = []) {
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}

// 检查用户是否登录
if (!isset($_SESSION['user'])) {
    json_response(false, '❌ 用户未登录');
}

$current_user_id = intval($_SESSION['user']['id']);
$current_user_role = $_SESSION['user']['role'] ?? 'user';

// 获取POST数据
$input = json_decode(file_get_contents('php://input'), true);
$file_ids = $input['file_ids'] ?? [];

if (empty($file_ids)) {
    json_response(false, '❌ 文件ID列表为空');
}

try {
    $conn->begin_transaction();
    
    $deleted_count = 0;
    $errors = [];
    $deleted_files = [];
    
    foreach ($file_ids as $file_id) {
        $file_id = intval($file_id);
        
        // 获取文件信息
        $file_stmt = $conn->prepare("SELECT filepath, uploader, folder_id, group_id FROM files WHERE id = ?");
        $file_stmt->bind_param("i", $file_id);
        $file_stmt->execute();
        $file_result = $file_stmt->get_result();
        
        if ($file_result->num_rows === 0) {
            $errors[] = "文件ID {$file_id} 不存在";
            continue;
        }
        
        $file_info = $file_result->fetch_assoc();
        $can_delete = false;
        
        // 权限检查：管理员可以删除任何文件，普通用户只能删除自己的文件
        if ($current_user_role === 'admin') {
            $can_delete = true;
        } elseif ($file_info['uploader'] == $current_user_id) {
            $can_delete = true;
        }
        
        if (!$can_delete) {
            $errors[] = "文件ID {$file_id} 权限不足";
            continue;
        }
        
        // 删除数据库记录
        $delete_stmt = $conn->prepare("DELETE FROM files WHERE id = ?");
        $delete_stmt->bind_param("i", $file_id);
        
        if ($delete_stmt->execute() && $delete_stmt->affected_rows > 0) {
            // 尝试删除物理文件
            $filepath = $file_info['filepath'];
            if (file_exists($filepath)) {
                if (unlink($filepath)) {
                    $deleted_files[] = [
                        'id' => $file_id,
                        'filename' => basename($filepath),
                        'physical_deleted' => true
                    ];
                } else {
                    $deleted_files[] = [
                        'id' => $file_id,
                        'filename' => basename($filepath),
                        'physical_deleted' => false,
                        'note' => '物理文件删除失败，但数据库记录已删除'
                    ];
                }
            } else {
                $deleted_files[] = [
                    'id' => $file_id,
                    'filename' => basename($filepath),
                    'physical_deleted' => false,
                    'note' => '物理文件不存在，但数据库记录已删除'
                ];
            }
            
            $deleted_count++;
        } else {
            $errors[] = "文件ID {$file_id} 数据库删除失败";
        }
    }
    
    if ($deleted_count > 0) {
        $conn->commit();
        
        $message = "成功删除 {$deleted_count} 个文件";
        if (!empty($errors)) {
            $message .= "，但有 " . count($errors) . " 个文件删除失败";
        }
        
        json_response(true, $message, [
            'deleted_count' => $deleted_count,
            'deleted_files' => $deleted_files,
            'errors' => $errors
        ]);
    } else {
        $conn->rollback();
        json_response(false, '没有文件被删除', ['errors' => $errors]);
    }
    
} catch (Exception $e) {
    $conn->rollback();
    json_response(false, '删除过程中发生错误: ' . $e->getMessage());
}
?>
