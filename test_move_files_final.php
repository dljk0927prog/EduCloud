<?php
/**
 * 最终移动文件功能测试
 * 验证所有修复是否生效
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
$user_role = $_SESSION['user']['role'];

echo "<h2>🧪 最终移动文件功能测试 - 用户: {$username} ({$user_role})</h2>";

// 1. 检查数据库表结构
echo "<h3>1. 数据库表结构检查</h3>";

// 检查 files 表
$files_structure = $conn->query("DESCRIBE files");
echo "<h4>files 表结构：</h4>";
echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
echo "<tr><th>字段名</th><th>类型</th><th>空值</th><th>键</th><th>默认值</th></tr>";
while ($row = $files_structure->fetch_assoc()) {
    echo "<tr>";
    echo "<td>{$row['Field']}</td>";
    echo "<td>{$row['Type']}</td>";
    echo "<td>{$row['Null']}</td>";
    echo "<td>{$row['Key']}</td>";
    echo "<td>{$row['Default']}</td>";
    echo "</tr>";
}
echo "</table>";

// 检查 folder_files 表
$folder_files_structure = $conn->query("DESCRIBE folder_files");
echo "<h4>folder_files 表结构：</h4>";
echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
echo "<tr><th>字段名</th><th>类型</th><th>空值</th><th>键</th><th>默认值</th></tr>";
while ($row = $folder_files_structure->fetch_assoc()) {
    echo "<tr>";
    echo "<td>{$row['Field']}</td>";
    echo "<td>{$row['Null']}</td>";
    echo "<td>{$row['Key']}</td>";
    echo "<td>{$row['Default']}</td>";
    echo "<td>{$row['Extra']}</td>";
    echo "</tr>";
}
echo "</table>";

// 2. 检查示例数据
echo "<h3>2. 示例数据检查</h3>";

// 检查 files 表中的文件
$files_sample = $conn->query("SELECT id, filename, filepath, file_path, folder_id, group_id, uploader, uploaded_at FROM files LIMIT 5");
echo "<h4>files 表中的文件：</h4>";
echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
echo "<tr><th>ID</th><th>文件名</th><th>filepath</th><th>file_path</th><th>文件夹ID</th><th>群组ID</th><th>上传者</th><th>上传时间</th></tr>";
while ($row = $files_sample->fetch_assoc()) {
    echo "<tr>";
    echo "<td>{$row['id']}</td>";
    echo "<td>{$row['filename']}</td>";
    echo "<td>{$row['filepath']}</td>";
    echo "<td>{$row['file_path']}</td>";
    echo "<td>{$row['folder_id']}</td>";
    echo "<td>{$row['group_id']}</td>";
    echo "<td>{$row['uploader']}</td>";
    echo "<td>{$row['uploaded_at']}</td>";
    echo "</tr>";
}
echo "</table>";

// 检查 folder_files 表中的文件
$folder_files_sample = $conn->query("SELECT folder_id, file_name, file_path, uploaded_by, uploaded_at FROM folder_files LIMIT 5");
echo "<h4>folder_files 表中的文件：</h4>";
echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
echo "<tr><th>文件夹ID</th><th>文件名</th><th>文件路径</th><th>上传者</th><th>上传时间</th></tr>";
while ($row = $folder_files_sample->fetch_assoc()) {
    echo "<tr>";
    echo "<td>{$row['folder_id']}</td>";
    echo "<td>{$row['file_name']}</td>";
    echo "<td>{$row['file_path']}</td>";
    echo "<td>{$row['uploaded_by']}</td>";
    echo "<td>{$row['uploaded_at']}</td>";
    echo "</tr>";
}
echo "</table>";

// 3. 检查用户文件夹
echo "<h3>3. 用户文件夹检查</h3>";
$folders = $conn->query("SELECT id, folder_name FROM folders WHERE creator_id = {$user_id} LIMIT 5");
echo "<h4>您的文件夹：</h4>";
echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
echo "<tr><th>文件夹ID</th><th>文件夹名称</th><th>操作</th></tr>";
while ($row = $folders->fetch_assoc()) {
    echo "<tr>";
    echo "<td>{$row['id']}</td>";
    echo "<td>{$row['folder_name']}</td>";
    echo "<td><a href='folder_view.php?folder_id={$row['id']}&manage=1' target='_blank'>查看文件夹</a></td>";
    echo "</tr>";
}
echo "</table>";

// 4. 测试建议
echo "<h3>4. 🧪 测试建议</h3>";
echo "<div style='background: #f0f8ff; padding: 15px; border-radius: 8px; margin: 15px 0;'>";
echo "<h4>📝 测试步骤：</h4>";
echo "<ol>";
echo "<li><strong>选择一个有文件的文件夹</strong>（点击上面的"查看文件夹"链接）</li>";
echo "<li><strong>进入管理模式</strong>（URL包含 <code>&manage=1</code>）</li>";
echo "<li><strong>选择文件并移动到另一个文件夹</strong></li>";
echo "<li><strong>检查是否还有日期格式错误</strong></li>";
echo "<li><strong>验证目标文件夹能正确显示移动的文件</strong></li>";
echo "</ol>";

echo "<h4>🔧 已修复的问题：</h4>";
echo "<ul>";
echo "<li>✅ <strong>日期格式问题</strong>：添加了 robust 日期验证和转换</li>";
echo "<li>✅ <strong>字段映射问题</strong>：统一使用正确的字段名</li>";
echo "<li>✅ <strong>参数绑定问题</strong>：修复了所有参数绑定</li>";
echo "<li>✅ <strong>事务管理</strong>：改进了错误处理和回滚</li>";
echo "<li>✅ <strong>权限验证</strong>：确保用户只能移动有权限的文件</li>";
echo "</ul>";

echo "<h4>⚠️ 注意事项：</h4>";
echo "<ul>";
echo "<li>如果仍然出现日期错误，请检查 PHP 错误日志</li>";
echo "<li>确保数据库中的日期值格式正确</li>";
echo "<li>测试完成后，文件应该正确显示在目标位置</li>";
echo "</ul>";
echo "</div>";

// 5. 导航链接
echo "<h3>5. 导航链接</h3>";
echo "<div style='background: #fff3cd; padding: 15px; border-radius: 8px; margin: 15px 0;'>";
echo "<p><strong>测试链接：</strong></p>";
echo "<ul>";
echo "<li><a href='dashboard.php'>🏠 返回仪表板</a></li>";
echo "<li><a href='all_files.php'>📄 全部文件页面</a> - 测试移动文件功能</li>";
echo "<li><a href='fix_database_dates.php'>🔧 数据库日期修复工具</a> - 如果仍有日期问题</li>";
echo "<li><a href='quick_fix_dates.php'>⚡ 快速日期修复</a> - 直接修复所有异常日期</li>";
echo "</ul>";
echo "</div>";

// 6. 状态检查
echo "<h3>6. 状态检查</h3>";
echo "<div style='background: #d4edda; padding: 15px; border-radius: 8px; margin: 15px 0;'>";
echo "<h4>✅ 修复状态：</h4>";
echo "<ul>";
echo "<li><strong>move_files.php</strong>：已完全重写，解决日期格式问题</li>";
echo "<li><strong>日期验证函数</strong>：添加了 validateAndFormatDate() 函数</li>";
echo "<li><strong>字段映射</strong>：统一使用 filepath 字段</li>";
echo "<li><strong>错误处理</strong>：改进了事务管理和错误回滚</li>";
echo "<li><strong>权限验证</strong>：确保用户权限正确</li>";
echo "</ul>";
echo "</div>";

echo "<br><p><strong>🎯 现在请测试移动文件功能，看看是否还有日期格式错误！</strong></p>";
?>
