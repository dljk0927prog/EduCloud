<?php
/**
 * 修复未来日期
 * 将2025年的日期调整为当前日期
 */

session_start();
include "db.php";

// 检查用户是否已登录
if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'error' => '未登录']);
    exit();
}

try {
    $conn->begin_transaction();
    
    $current_time = date('Y-m-d H:i:s');
    $fixed_count = 0;
    
    // 1. 修复 folder_files 表中的未来日期
    $folder_files_fix = $conn->prepare("
        UPDATE folder_files 
        SET uploaded_at = ?
        WHERE uploaded_at LIKE '2025%'
    ");
    $folder_files_fix->bind_param("s", $current_time);
    $folder_files_fix->execute();
    $folder_files_affected = $folder_files_fix->affected_rows;
    $fixed_count += $folder_files_affected;
    error_log("folder_files 表修复了 {$folder_files_affected} 条记录");
    $folder_files_fix->close();
    
    // 2. 修复 files 表中的未来日期
    $files_fix = $conn->prepare("
        UPDATE files 
        SET uploaded_at = ?
        WHERE uploaded_at LIKE '2025%'
    ");
    $files_fix->bind_param("s", $current_time);
    $files_fix->execute();
    $files_affected = $files_fix->affected_rows;
    $fixed_count += $files_affected;
    error_log("files 表修复了 {$files_affected} 条记录");
    $files_fix->close();
    
    // 3. 修复 group_files 表中的未来日期
    $group_files_fix = $conn->prepare("
        UPDATE files 
        SET uploaded_at = ?
        WHERE uploaded_at LIKE '2025%'
    ");
    $group_files_fix->bind_param("s", $current_time);
    $group_files_fix->execute();
    $group_files_affected = $group_files_fix->affected_rows;
    $fixed_count += $group_files_affected;
    error_log("group_files 表修复了 {$group_files_affected} 条记录");
    $group_files_fix->close();
    
    // 提交事务
    $conn->commit();
    
    // 验证修复结果
    $verification = $conn->query("
        SELECT 
            (SELECT COUNT(*) FROM folder_files WHERE uploaded_at LIKE '2025%') as folder_files_future,
            (SELECT COUNT(*) FROM files WHERE uploaded_at LIKE '2025%') as files_future,
            (SELECT COUNT(*) FROM files WHERE group_id IS NOT NULL AND uploaded_at LIKE '2025%') as group_files_future
    ");
    
    $verify_result = $verification->fetch_assoc();
    error_log("验证结果: " . json_encode($verify_result));
    
    echo json_encode([
        'success' => true,
        'fixed_count' => $fixed_count,
        'details' => [
            'folder_files_fixed' => $folder_files_affected,
            'files_fixed' => $files_affected,
            'group_files_fixed' => $group_files_affected
        ],
        'verification' => $verify_result,
        'message' => "成功修复 {$fixed_count} 个未来日期记录"
    ]);
    
} catch (Exception $e) {
    // 回滚事务
    if ($conn->connect_errno === 0) {
        $conn->rollback();
    }
    
    error_log("修复日期时出错: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

$conn->close();
?>