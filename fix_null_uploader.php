<?php
/**
 * 修复 files 表中 uploader 为 NULL 的记录
 */

require_once 'db.php';

session_start();

if (!isset($_SESSION['user'])) {
    echo "请先登录";
    exit();
}

$user_id = $_SESSION['user']['id'];
$username = $_SESSION['user']['username'];

echo "<h2>🔧 修复 NULL uploader 值</h2>";
echo "<p>当前用户: {$username} (ID: {$user_id})</p>";

// 检查是否有 uploader 为 NULL 的文件
echo "<h3>📊 检查 NULL uploader 文件:</h3>";
$null_uploader = $conn->query("SELECT COUNT(*) as count FROM files WHERE uploader IS NULL");
$null_count = $null_uploader->fetch_assoc()['count'];
echo "<p>uploader 为 NULL 的文件数量: <strong>{$null_count}</strong></p>";

if ($null_count > 0) {
    echo "<p>这些文件的详细信息:</p>";
    $null_files = $conn->query("SELECT id, filename, group_id, folder_id, uploaded_at FROM files WHERE uploader IS NULL ORDER BY uploaded_at DESC");
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>文件名</th><th>group_id</th><th>folder_id</th><th>上传时间</th></tr>";
    while ($row = $null_files->fetch_assoc()) {
        $group_id = $row['group_id'] ? $row['group_id'] : 'NULL';
        $folder_id = $row['folder_id'] ? $row['folder_id'] : 'NULL';
        
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['filename']}</td>";
        echo "<td>{$group_id}</td>";
        echo "<td>{$folder_id}</td>";
        echo "<td>{$row['uploaded_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // 提供修复选项
    echo "<h3>🔧 修复选项:</h3>";
    echo "<form method='post'>";
    echo "<p>选择修复方式:</p>";
    echo "<input type='radio' name='fix_method' value='current_user' id='current_user' checked>";
    echo "<label for='current_user'>设置为当前用户 ({$username})</label><br>";
    echo "<input type='radio' name='fix_method' value='admin' id='admin'>";
    echo "<label for='admin'>设置为管理员用户</label><br>";
    echo "<input type='radio' name='fix_method' value='delete' id='delete'>";
    echo "<label for='delete'>删除这些文件记录</label><br>";
    echo "<br>";
    echo "<input type='submit' name='fix' value='执行修复' style='padding: 10px 20px; background: #4facfe; color: white; border: none; border-radius: 5px; cursor: pointer;'>";
    echo "</form>";
}

// 处理修复请求
if (isset($_POST['fix']) && isset($_POST['fix_method'])) {
    $fix_method = $_POST['fix_method'];
    
    echo "<h3>🚀 执行修复...</h3>";
    
    try {
        $conn->begin_transaction();
        
        if ($fix_method === 'current_user') {
            // 设置为当前用户
            $stmt = $conn->prepare("UPDATE files SET uploader = ? WHERE uploader IS NULL");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            echo "<p style='color: green;'>✅ 已将 {$affected} 个文件的 uploader 设置为当前用户 ({$username})</p>";
            
        } elseif ($fix_method === 'admin') {
            // 设置为管理员用户
            $admin_query = $conn->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
            if ($admin_query->num_rows > 0) {
                $admin = $admin_query->fetch_assoc();
                $admin_id = $admin['id'];
                
                $stmt = $conn->prepare("UPDATE files SET uploader = ? WHERE uploader IS NULL");
                $stmt->bind_param("i", $admin_id);
                $stmt->execute();
                $affected = $stmt->affected_rows;
                echo "<p style='color: green;'>✅ 已将 {$affected} 个文件的 uploader 设置为管理员用户 (ID: {$admin_id})</p>";
            } else {
                echo "<p style='color: red;'>❌ 没有找到管理员用户</p>";
            }
            
        } elseif ($fix_method === 'delete') {
            // 删除这些文件记录
            $stmt = $conn->prepare("DELETE FROM files WHERE uploader IS NULL");
            $stmt->execute();
            $affected = $stmt->affected_rows;
            echo "<p style='color: green;'>✅ 已删除 {$affected} 个 uploader 为 NULL 的文件记录</p>";
        }
        
        $conn->commit();
        
        // 刷新页面显示修复结果
        echo "<script>setTimeout(function(){ location.reload(); }, 2000);</script>";
        
    } catch (Exception $e) {
        $conn->rollback();
        echo "<p style='color: red;'>❌ 修复失败: " . $e->getMessage() . "</p>";
    }
}

// 显示修复后的状态
if ($null_count == 0 || isset($_POST['fix'])) {
    echo "<h3>✅ 当前状态:</h3>";
    $current_null = $conn->query("SELECT COUNT(*) as count FROM files WHERE uploader IS NULL");
    $current_count = $current_null->fetch_assoc()['count'];
    echo "<p>uploader 为 NULL 的文件数量: <strong>{$current_count}</strong></p>";
    
    if ($current_count == 0) {
        echo "<p style='color: green;'>🎉 所有文件的 uploader 字段都已修复！</p>";
    }
}

$conn->close();
?>
