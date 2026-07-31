<?php
// 启用错误显示以便调试
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 清理输出缓冲（如果存在）
if (ob_get_level()) {
    ob_end_clean();
}

// 设置错误处理器
function errorHandler($errno, $errstr, $errfile, $errline) {
    error_log("PHP Error [$errno]: $errstr in $errfile on line $errline");
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => 'PHP Error: ' . $errstr,
        'file' => $errfile,
        'line' => $errline
    ]);
    exit();
}
set_error_handler('errorHandler');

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
    
    // 调试日志
    error_log('copy_files.php 接收到的数据: ' . json_encode($input));
    
    // 支持两种数据格式
    if (isset($input['file_ids'])) {
        // 旧格式：{file_ids: [...], target_folder_id: "..."}
        $file_ids = $input['file_ids'];
        $target_destination = $input['target_folder_id'] ?? '';
        $source_folder_id = $input['source_folder_id'] ?? 0;
    } else {
        // 新格式：[{fileId: "...", source: "...", source_folder_id: ...}]
        $file_ids = array_column($input, 'fileId');
        $source_folder_id = $input[0]['source_folder_id'] ?? 0;
        // 注意：新格式需要前端先选择目标位置，这里暂时设为空
        $target_destination = '';
    }
    
    if (empty($file_ids)) {
        throw new Exception('没有选择文件');
    }
    
    // 如果是新格式且没有目标位置，需要前端先选择
    if (empty($target_destination)) {
        throw new Exception('请先选择目标位置');
    }
    
    // 解析目标位置
    if (strpos($target_destination, 'folder_') === 0) {
        $target_type = 'folder';
        $target_id = intval(substr($target_destination, 7));
    } elseif (strpos($target_destination, 'group_') === 0) {
        $target_type = 'group';
        $target_id = intval(substr($target_destination, 6));
    } else {
        throw new Exception('无效的目标位置格式');
    }
    
    // 验证目标权限
    if ($target_type === 'folder') {
        if ($_SESSION['user']['role'] === 'admin') {
            // 管理员可以复制到任何文件夹
            $target_stmt = $conn->prepare("SELECT id, folder_name FROM folders WHERE id = ?");
            $target_stmt->bind_param("i", $target_id);
        } else {
            // 普通用户只能复制到自己的文件夹
            $target_stmt = $conn->prepare("SELECT id, folder_name FROM folders WHERE id = ? AND creator_id = ?");
            $target_stmt->bind_param("ii", $target_id, $user_id);
        }
        $target_stmt->execute();
        $target_result = $target_stmt->get_result();
        
        if ($target_result->num_rows === 0) {
            throw new Exception('目标文件夹不存在或无权限访问');
        }
        $target_info = $target_result->fetch_assoc();
        $target_stmt->close();
        
    } elseif ($target_type === 'group') {
        $target_stmt = $conn->prepare("
            SELECT DISTINCT g.id, g.group_name 
            FROM `groups` g 
            WHERE g.id = ? AND (
                g.creator_id = ? 
                OR EXISTS (
                    SELECT 1 FROM group_members gm 
                    WHERE gm.group_id = g.id AND gm.user_id = ?
                )
            )
        ");
        $target_stmt->bind_param("iii", $target_id, $user_id, $user_id);
        $target_stmt->execute();
        $target_result = $target_stmt->get_result();
        
        if ($target_result->num_rows === 0) {
            throw new Exception('目标群组不存在或无权限访问');
        }
        $target_info = $target_result->fetch_assoc();
        $target_stmt->close();
    }
    
    // 开始事务
    $conn->begin_transaction();
    
    $copied_count = 0;
    $errors = [];
    
    foreach ($file_ids as $file_id) {
        try {
            // 获取文件信息 - 支持两种来源
            $file = null;
            $file_stmt = null;
            
            // 首先尝试从 files 表查找（数字ID）
            if (is_numeric($file_id)) {
                if ($_SESSION['user']['role'] === 'admin') {
                    $file_stmt = $conn->prepare("SELECT filename, filepath, uploader FROM files WHERE id = ?");
                    $file_stmt->bind_param("i", $file_id);
                } else {
                    $file_stmt = $conn->prepare("SELECT filename, filepath, uploader FROM files WHERE id = ? AND uploader = ?");
                    $file_stmt->bind_param("ii", $file_id, $user_id);
                }
                $file_stmt->execute();
                $file_result = $file_stmt->get_result();
                
                if ($file_result->num_rows > 0) {
                    $file = $file_result->fetch_assoc();
                }
                $file_stmt->close();
            }
            
            // 如果 files 表没找到，尝试从 folder_files 表查找（文件名）
            if (!$file && $source_folder_id > 0) {
                if ($_SESSION['user']['role'] === 'admin') {
                    $file_stmt = $conn->prepare("SELECT file_name as filename, file_path as filepath, uploaded_by as uploader FROM folder_files WHERE file_name = ? AND folder_id = ?");
                    $file_stmt->bind_param("si", $file_id, $source_folder_id);
                } else {
                    $file_stmt = $conn->prepare("SELECT file_name as filename, file_path as filepath, uploaded_by as uploader FROM folder_files WHERE file_name = ? AND folder_id = ? AND uploaded_by = ?");
                    $file_stmt->bind_param("sii", $file_id, $source_folder_id, $user_id);
                }
                $file_stmt->execute();
                $file_result = $file_stmt->get_result();
                
                if ($file_result->num_rows > 0) {
                    $file = $file_result->fetch_assoc();
                }
                $file_stmt->close();
            }
            
            if (!$file) {
                $errors[] = "文件ID {$file_id} 不存在或无权限访问";
                continue;
            }
            
            // 复制物理文件
            $original_path = $file['filepath'];
            $file_extension = pathinfo($file['filename'], PATHINFO_EXTENSION);
            $new_filename = pathinfo($file['filename'], PATHINFO_FILENAME) . '_copy_' . time() . '.' . $file_extension;
            $new_path = "uploads/" . time() . "_" . uniqid() . "_" . $new_filename;
            
            if (!copy($original_path, $new_path)) {
                $errors[] = "复制文件 '{$file['filename']}' 失败";
                continue;
            }
            
            // 插入新的文件记录
            $insert_stmt = $conn->prepare("INSERT INTO files (filename, filepath, uploader, uploader_name, group_id, folder_id, uploaded_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
            
            if ($target_type === 'folder') {
                $insert_stmt->bind_param("sssii", $new_filename, $new_path, $user_id, $_SESSION['user']['username'], null, $target_id);
            } else {
                $insert_stmt->bind_param("sssii", $new_filename, $new_path, $user_id, $_SESSION['user']['username'], $target_id, null);
            }
            
            if ($insert_stmt->execute()) {
                $copied_count++;
            } else {
                $errors[] = "插入文件记录 '{$file['filename']}' 失败";
                // 删除已复制的物理文件
                @unlink($new_path);
            }
            
            $insert_stmt->close();
            
        } catch (Exception $e) {
            $errors[] = "处理文件ID {$file_id} 时出错: " . $e->getMessage();
        }
    }
    
    // 如果有错误，回滚事务
    if (!empty($errors)) {
        $conn->rollback();
        $response = [
            'success' => false,
            'error' => '部分文件复制失败: ' . implode(', ', $errors)
        ];
    } else {
        // 提交事务
        $conn->commit();
        
        $response = [
            'success' => true,
            'copied_count' => $copied_count,
            'target_type' => $target_type,
            'target_name' => $target_info[$target_type === 'folder' ? 'folder_name' : 'group_name'],
            'message' => "成功复制 {$copied_count} 个文件到" . 
                        ($target_type === 'folder' ? '文件夹' : '群组') . 
                        " '{$target_info[$target_type === 'folder' ? 'folder_name' : 'group_name']}'"
        ];
    }
    
    // 确保输出完整的JSON
    header('Content-Type: application/json');
    
    // 调试：记录响应内容
    error_log('copy_files.php response: ' . json_encode($response));
    
    echo json_encode($response);
    
} catch (Exception $e) {
    // 如果有事务在进行，回滚
    if ($conn->connect_errno === 0) {
        $conn->rollback();
    }
    
    http_response_code(500);
    header('Content-Type: application/json');
    
    $error_response = [
        'success' => false,
            'error' => $e->getMessage()
        ];
    
    // 调试：记录错误响应
    error_log('copy_files.php error response: ' . json_encode($error_response));
    
    echo json_encode($error_response);
}

$conn->close();

// 确保没有额外输出
exit();
?>
