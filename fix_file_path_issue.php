<?php
/**
 * 检查和修复文件路径问题
 */

require_once 'db.php';

session_start();

if (!isset($_SESSION['user'])) {
    echo "请先登录";
    exit();
}

$user_id = $_SESSION['user']['id'];
$username = $_SESSION['user']['username'];

echo "<h2>🔧 检查和修复文件路径问题</h2>";
echo "<p>当前用户: {$username} (ID: {$user_id})</p>";

// 1. 检查 files 表中的文件路径
echo "<h3>1. 📄 检查 files 表中的文件路径</h3>";
$files_stmt = $conn->prepare("
    SELECT id, filename, file_path, filepath, uploader, group_id, folder_id
    FROM files 
    WHERE uploader = ? 
    ORDER BY uploaded_at DESC 
    LIMIT 10
");
$files_stmt->bind_param("i", $user_id);
$files_stmt->execute();
$files = $files_stmt->get_result();

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>ID</th><th>文件名</th><th>file_path</th><th>filepath</th><th>群组ID</th><th>状态</th></tr>";

while ($file = $files->fetch_assoc()) {
    $file_path = $file['file_path'] ? $file['file_path'] : 'NULL';
    $filepath = $file['filepath'] ? $file['filepath'] : 'NULL';
    $group_id = $file['group_id'] ? $file['group_id'] : 'NULL';
    
    // 判断哪个字段有值
    $status = '';
    if ($file['file_path'] && $file['filepath']) {
        $status = '✅ 两个字段都有值';
    } elseif ($file['file_path']) {
        $status = '✅ 只有 file_path 有值';
    } elseif ($file['filepath']) {
        $status = '⚠️ 只有 filepath 有值';
    } else {
        $status = '❌ 两个字段都为空';
    }
    
    echo "<tr>";
    echo "<td>{$file['id']}</td>";
    echo "<td>{$file['filename']}</td>";
    echo "<td>{$file_path}</td>";
    echo "<td>{$filepath}</td>";
    echo "<td>{$group_id}</td>";
    echo "<td>{$status}</td>";
    echo "</tr>";
}
echo "</table>";

// 2. 检查是否有文件路径为空的问题
echo "<h3>2. 🔍 检查文件路径为空的问题</h3>";
$null_paths = $conn->query("
    SELECT COUNT(*) as count 
    FROM files 
    WHERE uploader = {$user_id} AND (file_path IS NULL OR file_path = '')
");
$null_count = $null_paths->fetch_assoc()['count'];

if ($null_count > 0) {
    echo "<p style='color: red;'>❌ 发现 {$null_count} 个文件的 file_path 字段为空</p>";
    
    // 尝试从 filepath 字段复制数据到 file_path 字段
    echo "<h4>🔄 尝试修复文件路径问题</h4>";
    
    $update_stmt = $conn->prepare("
        UPDATE files 
        SET file_path = filepath 
        WHERE uploader = ? AND (file_path IS NULL OR file_path = '') AND filepath IS NOT NULL
    ");
    $update_stmt->bind_param("i", $user_id);
    
    if ($update_stmt->execute()) {
        $affected_rows = $update_stmt->affected_rows;
        echo "<p style='color: green;'>✅ 成功修复 {$affected_rows} 个文件的路径</p>";
    } else {
        echo "<p style='color: red;'>❌ 修复失败: " . $conn->error . "</p>";
    }
    
    $update_stmt->close();
} else {
    echo "<p style='color: green;'>✅ 所有文件的 file_path 字段都有值</p>";
}

// 3. 再次检查修复后的状态
echo "<h3>3. 🔍 修复后的状态检查</h3>";
$files_after = $conn->query("
    SELECT id, filename, file_path, group_id 
    FROM files 
    WHERE uploader = {$user_id} 
    ORDER BY uploaded_at DESC 
    LIMIT 5
");

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>ID</th><th>文件名</th><th>file_path</th><th>群组ID</th></tr>";

while ($file = $files_after->fetch_assoc()) {
    $file_path = $file['file_path'] ? $file['file_path'] : 'NULL';
    $group_id = $file['group_id'] ? $file['group_id'] : 'NULL';
    
    echo "<tr>";
    echo "<td>{$file['id']}</td>";
    echo "<td>{$file['filename']}</td>";
    echo "<td>{$file_path}</td>";
    echo "<td>{$group_id}</td>";
    echo "</tr>";
}
echo "</table>";

// 4. 测试移动文件功能
echo "<h3>4. 🧪 测试移动文件功能</h3>";
echo "<p>现在请尝试使用移动文件功能：</p>";
echo "<ol>";
echo "<li>进入 <a href='all_files.php' target='_blank'>all_files.php</a></li>";
echo "<li>选择要移动的文件</li>";
echo "<li>点击\"移动到\"，选择目标群组</li>";
echo "<li>确认移动操作</li>";
echo "</ol>";

// 5. 如果仍有问题，提供手动修复选项
echo "<h3>5. 🛠️ 手动修复选项</h3>";
echo "<p>如果自动修复失败，可以手动执行以下SQL：</p>";
echo "<code>";
echo "UPDATE files SET file_path = filepath WHERE uploader = {$user_id} AND (file_path IS NULL OR file_path = '') AND filepath IS NOT NULL;";
echo "</code>";

echo "<h3>🔗 相关链接:</h3>";
echo "<ul>";
echo "<li><a href='all_files.php' target='_blank'>📄 all_files.php</a> - 测试移动文件功能</li>";
echo "<li><a href='test_move_direct.php' target='_blank'>🧪 test_move_direct.php</a> - 直接测试</li>";
echo "<li><a href='debug_move_files_detailed.php' target='_blank'>🔍 debug_move_files_detailed.php</a> - 详细调试</li>";
echo "</ul>";

$conn->close();
?>
