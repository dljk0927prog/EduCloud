<?php
/**
 * 批量修复所有异常日期
 */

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

try {
    $current_time = date('Y-m-d H:i:s');
    $fixed_count = 0;
    
    // 开始事务
    $conn->begin_transaction();
    
    // 1. 修复 folder_files 表中的异常日期
    $folder_files_fix = $conn->prepare("
        UPDATE folder_files 
        SET uploaded_at = ? 
        WHERE uploaded_at IS NULL 
           OR uploaded_at = '' 
           OR LENGTH(uploaded_at) < 10
           OR uploaded_at NOT REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}'
    ");
    $folder_files_fix->bind_param("s", $current_time);
    $folder_files_fix->execute();
    $folder_files_affected = $folder_files_fix->affected_rows;
    $fixed_count += $folder_files_affected;
    $folder_files_fix->close();
    
    // 2. 修复 files 表中的异常日期
    $files_fix = $conn->prepare("
        UPDATE files 
        SET uploaded_at = ? 
        WHERE uploaded_at IS NULL 
           OR uploaded_at = '' 
           OR LENGTH(uploaded_at) < 10
           OR uploaded_at NOT REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}'
    ");
    $files_fix->bind_param("s", $current_time);
    $files_fix->execute();
    $files_affected = $files_fix->affected_rows;
    $fixed_count += $files_affected;
    $files_fix->close();
    
    // 3. 修复 group_files 表中的异常日期
    $group_files_fix = $conn->prepare("
        UPDATE files 
        SET uploaded_at = ? 
        WHERE uploaded_at IS NULL 
           OR uploaded_at = '' 
           OR LENGTH(uploaded_at) < 10
           OR uploaded_at NOT REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}'
    ");
    $group_files_fix->bind_param("s", $current_time);
    $group_files_fix->execute();
    $group_files_affected = $group_files_fix->affected_rows;
    $fixed_count += $group_files_affected;
    $group_files_fix->close();
    
    // 提交事务
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'fixed_count' => $fixed_count,
        'folder_files_fixed' => $folder_files_affected,
        'files_fixed' => $files_affected,
        'group_files_fixed' => $group_files_affected,
        'message' => "成功修复 {$fixed_count} 个异常日期记录"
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
