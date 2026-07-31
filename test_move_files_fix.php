<?php
/**
 * 测试移动文件功能修复
 * 验证文件移动后是否能正确显示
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

echo "<h2>🧪 测试移动文件功能修复 - 用户: {$username}</h2>";

// 1. 检查用户文件夹
echo "<h3>1. 检查用户文件夹</h3>";
$folder_stmt = $conn->prepare("SELECT id, folder_name FROM folders WHERE creator_id = ? ORDER BY folder_name LIMIT 5");
$folder_stmt->bind_param("i", $user_id);
$folder_stmt->execute();
$folder_result = $folder_stmt->get_result();

if ($folder_result->num_rows > 0) {
    echo "<p>找到 {$folder_result->num_rows} 个文件夹</p>";
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>文件夹ID</th><th>文件夹名称</th><th>操作</th></tr>";
    while ($folder = $folder_result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$folder['id']}</td>";
        echo "<td>{$folder['folder_name']}</td>";
        echo "<td><a href='folder_view.php?folder_id={$folder['id']}&manage=1' target='_blank'>查看文件夹</a></td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>没有找到文件夹，请先创建文件夹</p>";
}

// 2. 检查 files 表结构
echo "<h3>2. 检查 files 表结构</h3>";
$structure_stmt = $conn->prepare("DESCRIBE files");
$structure_stmt->execute();
$structure_result = $structure_stmt->get_result();

echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
echo "<tr><th>字段名</th><th>类型</th><th>空值</th><th>键</th><th>默认值</th><th>额外</th></tr>";
while ($field = $structure_result->fetch_assoc()) {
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

// 3. 检查 folder_files 表结构
echo "<h3>3. 检查 folder_files 表结构</h3>";
$folder_structure_stmt = $conn->prepare("DESCRIBE folder_files");
$folder_structure_stmt->execute();
$folder_structure_result = $folder_structure_stmt->get_result();

echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
echo "<tr><th>字段名</th><th>类型</th><th>空值</th><th>键</th><th>默认值</th><th>额外</th></tr>";
while ($field = $folder_structure_result->fetch_assoc()) {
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

// 4. 检查示例文件数据
echo "<h3>4. 检查示例文件数据</h3>";

// 检查 files 表中的文件
$files_stmt = $conn->prepare("
    SELECT id, filename, filepath, file_path, folder_id, group_id, uploader, uploaded_at 
    FROM files 
    WHERE uploader = ? 
    LIMIT 3
");
$files_stmt->bind_param("i", $user_id);
$files_stmt->execute();
$files_result = $files_stmt->get_result();

if ($files_result->num_rows > 0) {
    echo "<h4>files 表中的文件：</h4>";
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>文件名</th><th>filepath</th><th>file_path</th><th>文件夹ID</th><th>群组ID</th><th>上传者</th><th>上传时间</th></tr>";
    while ($file = $files_result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$file['id']}</td>";
        echo "<td>{$file['filename']}</td>";
        echo "<td>{$file['filepath']}</td>";
        echo "<td>{$file['file_path']}</td>";
        echo "<td>{$file['folder_id']}</td>";
        echo "<td>{$file['group_id']}</td>";
        echo "<td>{$file['uploader']}</td>";
        echo "<td>{$file['uploaded_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>files 表中没有找到文件</p>";
}

// 检查 folder_files 表中的文件
$folder_files_stmt = $conn->prepare("
    SELECT ff.folder_id, ff.file_name, ff.file_path, ff.uploaded_by, ff.uploaded_at, f.folder_name
    FROM folder_files ff 
    JOIN folders f ON ff.folder_id = f.id 
    WHERE f.creator_id = ? 
    LIMIT 3
");
$folder_files_stmt->bind_param("i", $user_id);
$folder_files_stmt->execute();
$folder_files_result = $folder_files_stmt->get_result();

if ($folder_files_result->num_rows > 0) {
    echo "<h4>folder_files 表中的文件：</h4>";
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>文件夹ID</th><th>文件夹名</th><th>文件名</th><th>文件路径</th><th>上传者</th><th>上传时间</th></tr>";
    while ($file = $folder_files_result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$file['folder_id']}</td>";
        echo "<td>{$file['folder_name']}</td>";
        echo "<td>{$file['file_name']}</td>";
        echo "<td>{$file['file_path']}</td>";
        echo "<td>{$file['uploaded_by']}</td>";
        echo "<td>{$file['uploaded_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>folder_files 表中没有找到文件</p>";
}

// 5. 测试移动文件功能
echo "<h3>5. 测试移动文件功能</h3>";
echo "<p>请按照以下步骤测试：</p>";
echo "<ol>";
echo "<li>选择一个有文件的文件夹</li>";
echo "<li>进入管理模式</li>";
echo "<li>选择文件并移动到另一个文件夹</li>";
echo "<li>检查目标文件夹是否能正确显示移动的文件</li>";
echo "</ol>";

echo "<br><a href='dashboard.php'>返回仪表板</a> | ";
echo "<a href='create_folder.php'>创建文件夹</a> | ";
echo "<a href='view_files.php'>文件管理</a>";
?>
