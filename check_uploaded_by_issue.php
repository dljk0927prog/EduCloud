<?php
/**
 * 检查 uploaded_by 字段问题
 */

require_once 'db.php';

session_start();

if (!isset($_SESSION['user'])) {
    echo "请先登录";
    exit();
}

$user_id = $_SESSION['user']['id'];
$username = $_SESSION['user']['username'];

echo "<h2>🔍 检查 uploaded_by 字段问题</h2>";
echo "<p>当前用户: {$username} (ID: {$user_id})</p>";

// 1. 检查 files 表中的 uploader 字段
echo "<h3>1. 📄 检查 files 表中的 uploader 字段</h3>";
$files_stmt = $conn->prepare("
    SELECT id, filename, uploader, file_path, group_id
    FROM files 
    WHERE uploader = ? 
    ORDER BY uploaded_at DESC 
    LIMIT 10
");
$files_stmt->bind_param("i", $user_id);
$files_stmt->execute();
$files = $files_stmt->get_result();

echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>ID</th><th>文件名</th><th>uploader</th><th>file_path</th><th>群组ID</th></tr>";

while ($file = $files->fetch_assoc()) {
    $uploader = $file['uploader'] ? $file['uploader'] : 'NULL';
    $file_path = $file['file_path'] ? $file['file_path'] : 'NULL';
    $group_id = $file['group_id'] ? $file['group_id'] : 'NULL';
    
    echo "<tr>";
    echo "<td>{$file['id']}</td>";
    echo "<td>{$file['filename']}</td>";
    echo "<td>{$uploader}</td>";
    echo "<td>{$file_path}</td>";
    echo "<td>{$group_id}</td>";
    echo "</tr>";
}
echo "</table>";

// 2. 检查 group_files 表结构
echo "<h3>2. 📋 检查 group_files 表结构</h3>";
$table_info = $conn->query("DESCRIBE files");
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>字段名</th><th>类型</th><th>NULL</th><th>键</th><th>默认值</th><th>额外</th></tr>";

while ($field = $table_info->fetch_assoc()) {
    echo "<tr>";
    echo "<td>{$field['Field']}</td>";
    echo "<td>{$field['Type']}</td>";
    echo "<td>{$field['Null']}</td>";
    echo "<td>{$field['Key']}</td>";
    echo "<td>{$field['Default']}</td>";
    echo "<td>{$field['Extra']}</td>";
    echo "</tr>";
}
echo "</table>";

// 3. 测试插入语句
echo "<h3>3. 🧪 测试插入语句</h3>";
$test_file_id = 198; // 测试文件ID

$test_stmt = $conn->prepare("
    SELECT id, filename, uploader, file_path, group_id
    FROM files 
    WHERE id = ? AND uploader = ?
");
$test_stmt->bind_param("ii", $test_file_id, $user_id);
$test_stmt->execute();
$test_result = $test_stmt->get_result();

if ($test_file = $test_result->fetch_assoc()) {
    echo "<p>测试文件信息:</p>";
    echo "<ul>";
    echo "<li>文件名: {$test_file['filename']}</li>";
    echo "<li>uploader: " . ($test_file['uploader'] ? $test_file['uploader'] : 'NULL') . "</li>";
    echo "<li>file_path: " . ($test_file['file_path'] ? $test_file['file_path'] : 'NULL') . "</li>";
    echo "</ul>";
    
    // 模拟插入语句
    echo "<p>模拟插入语句:</p>";
    echo "<code>";
    echo "INSERT INTO files (file_name, file_path, uploaded_by, uploaded_at, group_id)<br>";
    echo "VALUES ('{$test_file['filename']}', '{$test_file['file_path']}', ";
    echo ($test_file['uploader'] ? $test_file['uploader'] : $user_id) . ", NOW(), 11)";
    echo "</code>";
    
    // 检查是否有问题
    if (empty($test_file['uploader'])) {
        echo "<p style='color: orange;'>⚠️ 注意: 此文件的 uploader 字段为空，将使用当前用户ID ({$user_id}) 作为 uploaded_by</p>";
    } else {
        echo "<p style='color: green;'>✅ uploader 字段有值: {$test_file['uploader']}</p>";
    }
    
} else {
    echo "<p style='color: red;'>❌ 测试文件不存在</p>";
}

$test_stmt->close();

// 4. 提供修复建议
echo "<h3>4. 💡 修复建议</h3>";
echo "<div style='background: #f0f8ff; padding: 15px; border-radius: 8px; border-left: 4px solid #4facfe;'>";
echo "<h4>问题分析:</h4>";
echo "<p>错误 'Column uploaded_by cannot be null' 表明在插入 group_files 表时，uploaded_by 字段收到了 NULL 值。</p>";

echo "<h4>可能的原因:</h4>";
echo "<ul>";
echo "<li>files 表中的 uploader 字段为 NULL</li>";
echo "<li>folder_files 表中的 uploaded_by 字段为 NULL</li>";
echo "<li>数据传递过程中丢失了值</li>";
echo "</ul>";

echo "<h4>已实施的修复:</h4>";
echo "<ul>";
echo "<li>✅ 在 move_files.php 中添加了 uploaded_by 字段的验证</li>";
echo "<li>✅ 如果 uploader/uploaded_by 为空，使用当前用户ID作为备用</li>";
echo "<li>✅ 修复了文件路径问题</li>";
echo "</ul>";
echo "</div>";

// 5. 测试移动功能
echo "<h3>5. 🧪 现在测试移动功能</h3>";
echo "<p>修复已完成，请尝试移动文件功能：</p>";
echo "<ol>";
echo "<li>进入 <a href='all_files.php' target='_blank'>all_files.php</a></li>";
echo "<li>选择要移动的文件</li>";
echo "<li>点击\"移动到\"，选择目标群组</li>";
echo "<li>确认移动操作</li>";
echo "</ol>";

echo "<h3>🔗 相关链接:</h3>";
echo "<ul>";
echo "<li><a href='all_files.php' target='_blank'>📄 all_files.php</a> - 测试移动文件功能</li>";
echo "<li><a href='test_move_direct.php' target='_blank'>🧪 test_move_direct.php</a> - 直接测试</li>";
echo "<li><a href='debug_move_files_detailed.php' target='_blank'>🔍 debug_move_files_detailed.php</a> - 详细调试</li>";
echo "</ul>";

$conn->close();
?>
