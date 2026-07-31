<?php
/**
 * 快速修复数据库日期问题
 */

session_start();
include "db.php";

// 检查用户是否已登录
if (!isset($_SESSION['user'])) {
    echo "请先登录";
    exit();
}

$user_id = $_SESSION['user']['id'];
$username = $_SESSION['user']['username'];

echo "<h2>🔧 快速日期修复 - 用户: {$username}</h2>";

try {
    $current_time = date('Y-m-d H:i:s');
    $fixed_count = 0;
    
    echo "<h3>开始修复异常日期...</h3>";
    
    // 开始事务
    $conn->begin_transaction();
    
    // 1. 修复 folder_files 表中的异常日期
    echo "<p>正在修复 folder_files 表...</p>";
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
    echo "<p>✅ folder_files 表修复完成，修复了 {$folder_files_affected} 个记录</p>";
    
    // 2. 修复 files 表中的异常日期
    echo "<p>正在修复 files 表...</p>";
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
    echo "<p>✅ files 表修复完成，修复了 {$files_affected} 个记录</p>";
    
    // 3. 修复 group_files 表中的异常日期
    echo "<p>正在修复 group_files 表...</p>";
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
    echo "<p>✅ group_files 表修复完成，修复了 {$group_files_affected} 个记录</p>";
    
    // 提交事务
    $conn->commit();
    
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 8px; border-left: 4px solid #28a745; margin: 15px 0;'>";
    echo "<h3>🎉 修复完成！</h3>";
    echo "<p><strong>总共修复了 {$fixed_count} 个异常日期记录</strong></p>";
    echo "<ul>";
    echo "<li>folder_files 表：{$folder_files_affected} 个</li>";
    echo "<li>files 表：{$files_affected} 个</li>";
    echo "<li>group_files 表：{$group_files_affected} 个</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<h3>🧪 现在可以测试移动文件功能了！</h3>";
    echo "<p>请尝试移动文件，看看是否还有日期错误。</p>";
    
} catch (Exception $e) {
    // 回滚事务
    if ($conn->connect_errno === 0) {
        $conn->rollback();
    }
    
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 8px; border-left: 4px solid #dc3545; margin: 15px 0;'>";
    echo "<h3>❌ 修复失败</h3>";
    echo "<p>错误信息：{$e->getMessage()}</p>";
    echo "</div>";
}

$conn->close();

// 导航链接
echo "<br><a href='dashboard.php'>返回仪表板</a> | ";
echo "<a href='folder_view.php?folder_id=40&manage=1'>返回文件夹管理</a> | ";
echo "<a href='test_move_fix_verification.php'>修复验证</a>";
?>
