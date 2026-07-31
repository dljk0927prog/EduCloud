<?php
/**
 * 移动文件到群组文件夹
 */

session_start();
require_once 'db.php';

// 检查用户是否登录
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

// 获取POST数据
$raw_input = file_get_contents('php://input');
error_log("原始POST数据: " . $raw_input);

$input = json_decode($raw_input, true);
error_log("解析后的数据: " . json_encode($input));

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'JSON解析失败']);
    exit();
}

if (!isset($input['file_data'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'file_data参数缺失']);
    exit();
}

if (!isset($input['target_folder_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'target_folder_id参数缺失']);
    exit();
}

if (!isset($input['group_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'group_id参数缺失']);
    exit();
}

$file_data = $input['file_data'];
$target_folder_id = intval($input['target_folder_id']);
$group_id = intval($input['group_id']);
$current_user_id = $_SESSION['user']['id'];

// 添加调试信息
error_log("移动文件请求 - 文件数据: " . json_encode($file_data) . ", 目标文件夹: {$target_folder_id}, 群组: {$group_id}, 用户: {$current_user_id}");

// 验证参数
if (empty($file_data) || $target_folder_id <= 0 || $group_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => '参数无效']);
    exit();
}

try {
    $conn->begin_transaction();
    
    // 验证目标文件夹是否存在且属于该群组
    $folderStmt = $conn->prepare("SELECT id, name FROM group_folders WHERE id = ? AND group_id = ?");
    $folderStmt->bind_param("ii", $target_folder_id, $group_id);
    $folderStmt->execute();
    $folder = $folderStmt->get_result()->fetch_assoc();
    
    if (!$folder) {
        throw new Exception('目标文件夹不存在或无权限访问');
    }
    
    $moved_count = 0;
    $errors = [];
    
    foreach ($file_data as $file_info) {
        $file_id = intval($file_info['id']);
        $source = $file_info['source'];
        
        // 添加调试信息
        error_log("处理文件ID: {$file_id}, 来源: {$source}");
        
        // 根据来源直接查询对应的表
        $file = null;
        
        if ($source === 'files') {
            // 查询 files 表
            $filesStmt = $conn->prepare("SELECT id, filename, filepath, uploaded_at FROM files WHERE id = ? AND group_id = ?");
            $filesStmt->bind_param("ii", $file_id, $group_id);
            $filesStmt->execute();
            $filesResult = $filesStmt->get_result();
            
            if ($filesResult->num_rows > 0) {
                $file = $filesResult->fetch_assoc();
                error_log("在 files 表中找到文件: {$file['filename']}");
            } else {
                error_log("在 files 表中未找到文件ID: {$file_id}");
            }
        } elseif ($source === 'group_files') {
            // 查询 group_files 表
            $groupFilesStmt = $conn->prepare("SELECT id, file_name as filename, file_path as filepath, uploaded_at FROM files WHERE group_id IS NOT NULL AND id = ? AND group_id = ?");
            $groupFilesStmt->bind_param("ii", $file_id, $group_id);
            $groupFilesStmt->execute();
            $groupFilesResult = $groupFilesStmt->get_result();
            
            if ($groupFilesResult->num_rows > 0) {
                $file = $groupFilesResult->fetch_assoc();
                error_log("在 group_files 表中找到文件: {$file['filename']}");
            } else {
                error_log("在 group_files 表中未找到文件ID: {$file_id}");
            }
        }
        
        if (!$file) {
            $errors[] = "文件ID {$file_id} 不存在或无权限访问";
            error_log("文件ID {$file_id} 不存在或无权限访问");
            continue;
        }
        
        // 检查文件是否已经在目标文件夹中
        if ($source === 'files') {
            error_log("处理 files 表文件: {$file['filename']}");
            
            // 检查 files 表中的文件
            $existingStmt = $conn->prepare("SELECT id FROM files WHERE id = ? AND folder_id = ?");
            $existingStmt->bind_param("ii", $file_id, $target_folder_id);
            $existingStmt->execute();
            if ($existingStmt->get_result()->num_rows > 0) {
                $errors[] = "文件 '{$file['filename']}' 已经在目标文件夹中";
                error_log("文件 '{$file['filename']}' 已经在目标文件夹中");
                continue;
            }
            
            // 移动文件到目标文件夹
            $updateStmt = $conn->prepare("UPDATE files SET folder_id = ? WHERE id = ?");
            $updateStmt->bind_param("ii", $target_folder_id, $file_id);
            if ($updateStmt->execute()) {
                $moved_count++;
                error_log("成功移动 files 表文件: {$file['filename']}");
            } else {
                $errors[] = "移动文件 '{$file['filename']}' 失败";
                error_log("移动 files 表文件失败: " . $updateStmt->error);
            }
            
        } elseif ($source === 'group_files') {
            error_log("处理 group_files 表文件: {$file['filename']}");
            // group_files 表没有 folder_id 字段，需要特殊处理
            // 检查是否已经有同名文件在目标文件夹中
            $existingStmt = $conn->prepare("SELECT id FROM files WHERE filename = ? AND folder_id = ? AND group_id = ?");
            $existingStmt->bind_param("sii", $file['filename'], $target_folder_id, $group_id);
            $existingStmt->execute();
            if ($existingStmt->get_result()->num_rows > 0) {
                $errors[] = "文件 '{$file['filename']}' 已经在目标文件夹中";
                continue;
            }
            
            // 将文件从 group_files 移动到 files 表，并设置 folder_id
            $insertStmt = $conn->prepare("INSERT INTO files (filename, filepath, uploader, group_id, folder_id, uploaded_at) VALUES (?, ?, ?, ?, ?, ?)");
            $insertStmt->bind_param("ssiiis", $file['filename'], $file['filepath'], $current_user_id, $group_id, $target_folder_id, $file['uploaded_at']);
            
            if ($insertStmt->execute()) {
                error_log("成功插入文件到 files 表: {$file['filename']}");
                // 删除原记录
                $deleteStmt = $conn->prepare("DELETE FROM files WHERE group_id IS NOT NULL AND id = ?");
                $deleteStmt->bind_param("i", $file_id);
                if ($deleteStmt->execute()) {
                    error_log("成功删除 group_files 表原记录: {$file['filename']}");
                    $moved_count++;
                } else {
                    error_log("删除 group_files 表原记录失败: " . $deleteStmt->error);
                    $errors[] = "删除原文件记录失败: {$file['filename']}";
                }
            } else {
                $errors[] = "移动文件 '{$file['filename']}' 失败";
                error_log("插入文件到 files 表失败: " . $insertStmt->error);
            }
        }
    }
    
    if ($moved_count > 0) {
        $conn->commit();
        
        $message = "成功移动 {$moved_count} 个文件到文件夹 '{$folder['name']}'";
        if (!empty($errors)) {
            $message .= "，但有 " . count($errors) . " 个文件移动失败";
        }
        
        echo json_encode([
            'success' => true,
            'moved_count' => $moved_count,
            'message' => $message,
            'errors' => $errors
        ]);
        
    } else {
        $conn->rollback();
        echo json_encode([
            'success' => false,
            'error' => '没有文件被移动',
            'details' => $errors
        ]);
    }
    
} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => '移动文件时发生错误: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
