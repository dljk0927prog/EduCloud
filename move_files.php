<?php
/**
 * 移动文件功能
 * 修复：确保文件在移动到文件夹后不会显示在 all_files.php
 */

// 确保没有输出缓冲问题
ob_clean();
error_reporting(E_ALL);
ini_set('display_errors', 0);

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
    
    $files = $input['files'] ?? [];
    $target_destination = $input['target_folder_id'] ?? '';
    
    if (empty($files)) {
        throw new Exception('没有选择文件');
    }
    
    if (empty($target_destination)) {
        throw new Exception('未指定目标位置');
    }
    
    // 解析目标位置（文件夹或群组）
    $target_type = '';
    $target_id = 0;
    
    if (strpos($target_destination, 'folder_') === 0) {
        $target_type = 'folder';
        $target_id = intval(substr($target_destination, 7));
    } elseif (strpos($target_destination, 'group_') === 0) {
        $target_type = 'group';
        $target_id = intval(substr($target_destination, 6));
    } else {
        throw new Exception('无效的目标位置格式');
    }
    
    // 验证目标位置是否存在且用户有权限
    $destination_info = null;
    
    if ($target_type === 'folder') {
        // 验证文件夹权限
        $folder_stmt = $conn->prepare("
            SELECT id, folder_name 
            FROM folders 
            WHERE id = ? AND creator_id = ?
        ");
        $folder_stmt->bind_param("ii", $target_id, $user_id);
        $folder_stmt->execute();
        $folder_result = $folder_stmt->get_result();
        
        if ($folder_result->num_rows === 0) {
            throw new Exception('目标文件夹不存在或无权限访问');
        }
        
        $destination_info = $folder_result->fetch_assoc();
        $folder_stmt->close();
        
    } elseif ($target_type === 'group') {
        // 验证群组权限
        $group_stmt = $conn->prepare("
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
        $group_stmt->bind_param("iii", $target_id, $user_id, $user_id);
        $group_stmt->execute();
        $group_result = $group_stmt->get_result();
        
        if ($group_result->num_rows === 0) {
            throw new Exception('目标群组不存在或无权限访问');
        }
        
        $destination_info = $group_result->fetch_assoc();
        $group_stmt->close();
    }
    
    // 开始事务
    $conn->begin_transaction();
    
    $moved_count = 0;
    $errors = [];
    
    foreach ($files as $file) {
        $file_id = $file['fileId'];
        $source = $file['source'];
        
        if ($source === 'files') {
            // 处理 files 表中的文件
            $file_id = intval($file_id);
            
            // 检查文件是否存在
            $file_stmt = $conn->prepare("
                SELECT id, filename, filepath, group_id, folder_id, uploader
                FROM files 
                WHERE id = ?
            ");
            $file_stmt->bind_param("i", $file_id);
            $file_stmt->execute();
            $file_result = $file_stmt->get_result();
            
            if ($file_row = $file_result->fetch_assoc()) {
                if ($target_type === 'folder') {
                    // 移动到文件夹：更新 folder_id
                    $update_stmt = $conn->prepare("
                        UPDATE files 
                        SET folder_id = ?, 
                            group_id = NULL,
                            uploaded_at = CURRENT_TIMESTAMP
                        WHERE id = ?
                    ");
                    $update_stmt->bind_param("ii", $target_id, $file_id);
                    
                    if ($update_stmt->execute()) {
                        $moved_count++;
                    } else {
                        $errors[] = "更新文件 '{$file_row['filename']}' 失败";
                    }
                    $update_stmt->close();
                    
                } elseif ($target_type === 'group') {
                    // 移动到群组：直接更新files表的group_id
                    $update_stmt = $conn->prepare("
                        UPDATE files 
                        SET group_id = ?,
                            folder_id = NULL,
                            uploaded_at = CURRENT_TIMESTAMP
                        WHERE id = ?
                    ");
                    $update_stmt->bind_param("ii", $target_id, $file_id);
                    
                    if ($update_stmt->execute()) {
                        $moved_count++;
                    } else {
                        $errors[] = "移动文件 '{$file_row['filename']}' 到群组失败";
                    }
                    $update_stmt->close();
                }
            } else {
                $errors[] = "文件不存在或无权限操作";
            }
            $file_stmt->close();
            
        } elseif ($source === 'folder_files') {
            // 处理 folder_files 表中的文件
            $filename = $file_id; // 在这种情况下，file_id 实际上是文件名
            $source_folder_id = $file['source_folder_id'] ?? null;
            
            if (!$source_folder_id) {
                $errors[] = "缺少源文件夹ID信息";
                continue;
            }
            
            $file_stmt = $conn->prepare("
                SELECT file_path, uploaded_by
                FROM folder_files 
                WHERE folder_id = ? AND file_name = ?
            ");
            $file_stmt->bind_param("is", $source_folder_id, $filename);
            $file_stmt->execute();
            $file_result = $file_stmt->get_result();
            
            if ($file_row = $file_result->fetch_assoc()) {
                if ($target_type === 'folder') {
                    // 移动到文件夹：插入到 files 表
                    $insert_stmt = $conn->prepare("
                        INSERT INTO files (filename, filepath, uploader, uploaded_at, folder_id, group_id)
                        VALUES (?, ?, ?, CURRENT_TIMESTAMP, ?, NULL)
                    ");
                    
                    $insert_stmt->bind_param("ssii", $filename, $file_row['file_path'], $file_row['uploaded_by'], $target_id);
                    
                } elseif ($target_type === 'group') {
                    // 移动到群组：插入到files表
                    $insert_stmt = $conn->prepare("
                        INSERT INTO files (filename, filepath, uploader, uploaded_at, group_id)
                        VALUES (?, ?, ?, CURRENT_TIMESTAMP, ?)
                    ");
                    
                    $insert_stmt->bind_param("ssii", $filename, $file_row['file_path'], $file_row['uploaded_by'], $target_id);
                }
                
                if ($insert_stmt->execute()) {
                    // 删除原记录
                    $delete_stmt = $conn->prepare("DELETE FROM folder_files WHERE folder_id = ? AND file_name = ?");
                    $delete_stmt->bind_param("is", $source_folder_id, $filename);
                    $delete_stmt->execute();
                    $delete_stmt->close();
                    
                    $moved_count++;
                } else {
                    $errors[] = "移动文件 '{$filename}' 失败";
                }
                
                $insert_stmt->close();
            } else {
                $errors[] = "文件 '{$filename}' 在源文件夹中不存在";
            }
            
            $file_stmt->close();
        } else {
            $errors[] = "未知的文件来源: {$source}";
        }
    }
    
    // 如果有错误，回滚事务
    if (!empty($errors)) {
        $conn->rollback();
        echo json_encode([
            'success' => false,
            'error' => '部分文件移动失败: ' . implode(', ', $errors)
        ]);
        exit();
    }
    
    // 提交事务
    $conn->commit();
    
    // 返回成功响应
    echo json_encode([
        'success' => true,
        'moved_count' => $moved_count,
        'target_type' => $target_type,
        'target_name' => $destination_info[$target_type === 'folder' ? 'folder_name' : 'group_name'],
        'message' => "成功将 {$moved_count} 个文件移动到" . ($target_type === 'folder' ? '文件夹' : '群组') . " '{$destination_info[$target_type === 'folder' ? 'folder_name' : 'group_name']}'"
    ]);
    
} catch (Exception $e) {
    // 回滚事务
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