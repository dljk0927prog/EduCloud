<?php
/**
 * 检查 group_files 表结构
 */

require_once 'db.php';

session_start();

if (!isset($_SESSION['user'])) {
    echo "请先登录";
    exit();
}

$user_id = $_SESSION['user']['id'];
$username = $_SESSION['user']['username'];

echo "<h2>🔍 检查 group_files 表结构</h2>";
echo "<p>当前用户: {$username} (ID: {$user_id})</p>";

// 1. 检查 group_files 表结构
echo "<h3>1. 📋 group_files 表结构</h3>";
$describe_table = $conn->query("DESCRIBE files");
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>字段名</th><th>类型</th><th>NULL</th><th>键</th><th>默认值</th><th>额外</th></tr>";

while ($row = $describe_table->fetch_assoc()) {
    echo "<tr>";
    echo "<td>{$row['Field']}</td>";
    echo "<td>{$row['Type']}</td>";
    echo "<td>{$row['Null']}</td>";
    echo "<td>{$row['Key']}</td>";
    echo "<td>{$row['Default']}</td>";
    echo "<td>{$row['Extra']}</td>";
    echo "</tr>";
}
echo "</table>";

// 2. 检查是否有 folder_id 字段
$has_folder_id = false;
$describe_table->data_seek(0);
while ($row = $describe_table->fetch_assoc()) {
    if ($row['Field'] === 'folder_id') {
        $has_folder_id = true;
        break;
    }
}

if (!$has_folder_id) {
    echo "<div style='background: #ff9800; color: white; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
    echo "⚠️ group_files 表缺少 folder_id 字段！";
    echo "<br>需要添加此字段来支持文件夹功能。";
    echo "</div>";
    
    echo "<h3>🔧 修复方案</h3>";
    echo "<p>需要执行以下SQL来添加 folder_id 字段：</p>";
    echo "<pre style='background: #f5f5f5; padding: 15px; border-radius: 8px; overflow-x: auto;'>";
    echo "ALTER TABLE group_files ADD COLUMN folder_id INT NULL AFTER group_id;\n";
    echo "ALTER TABLE group_files ADD INDEX idx_folder_id (folder_id);\n";
    echo "</pre>";
    
    echo "<p><strong>注意：</strong>添加字段后，现有的 group_files 记录将没有 folder_id，需要手动分配或保持为 NULL。</p>";
    
} else {
    echo "<div style='background: #4CAF50; color: white; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
    echo "✅ group_files 表已有 folder_id 字段";
    echo "</div>";
}

// 3. 检查 group_files 表中的数据
echo "<h3>2. 📁 group_files 表数据</h3>";
$group_files_data = $conn->query("SELECT * FROM files WHERE group_id IS NOT NULL ORDER BY created_at DESC LIMIT 10");
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>ID</th><th>文件名</th><th>文件路径</th><th>群组ID</th><th>文件夹ID</th><th>上传者</th><th>上传时间</th></tr>";

if ($group_files_data->num_rows === 0) {
    echo "<tr><td colspan='7'>没有找到任何文件</td></tr>";
} else {
    while ($file = $group_files_data->fetch_assoc()) {
        $folder_id_display = isset($file['folder_id']) ? ($file['folder_id'] ?? 'NULL') : '字段不存在';
        echo "<tr>";
        echo "<td>{$file['id']}</td>";
        echo "<td>{$file['file_name']}</td>";
        echo "<td>{$file['file_path']}</td>";
        echo "<td>{$file['group_id']}</td>";
        echo "<td>{$folder_id_display}</td>";
        echo "<td>{$file['uploaded_by']}</td>";
        echo "<td>{$file['uploaded_at']}</td>";
        echo "</tr>";
    }
}
echo "</table>";

// 4. 检查群组文件夹
echo "<h3>3. 📂 群组文件夹</h3>";
$folders = $conn->query("SELECT * FROM group_folders ORDER BY created_at DESC LIMIT 10");
echo "<table border='1' style='border-collapse: collapse; width: 100%;">";
echo "<tr><th>ID</th><th>群组ID</th><th>文件夹名称</th><th>创建者</th><th>创建时间</th></tr>";

if ($folders->num_rows === 0) {
    echo "<tr><td colspan='5'>没有找到任何文件夹</td></tr>";
} else {
    while ($folder = $folders->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$folder['id']}</td>";
        echo "<td>{$folder['group_id']}</td>";
        echo "<td>{$folder['name']}</td>";
        echo "<td>{$folder['created_by']}</td>";
        echo "<td>{$folder['created_at']}</td>";
        echo "</tr>";
    }
}
echo "</table>";

// 5. 修复建议
if (!$has_folder_id) {
    echo "<h3>🔧 自动修复</h3>";
    echo "<form method='post' style='margin: 20px 0; padding: 20px; border: 2px solid #ddd; border-radius: 10px;'>";
    echo "<p><strong>点击下面的按钮来自动添加 folder_id 字段：</strong></p>";
    echo "<button type='submit' name='fix_structure' style='padding: 10px 20px; background: #4CAF50; color: white; border: none; border-radius: 5px; cursor: pointer;'>🔧 自动修复表结构</button>";
    echo "</form>";
    
    // 处理修复请求
    if (isset($_POST['fix_structure'])) {
        try {
            // 添加 folder_id 字段
            $conn->query("ALTER TABLE group_files ADD COLUMN folder_id INT NULL AFTER group_id");
            $conn->query("ALTER TABLE group_files ADD INDEX idx_folder_id (folder_id)");
            
            echo "<div style='background: #4CAF50; color: white; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
            echo "✅ 表结构修复成功！";
            echo "<br>已添加 folder_id 字段和索引。";
            echo "</div>";
            
            // 刷新页面显示新结构
            echo "<script>setTimeout(() => location.reload(), 2000);</script>";
            
        } catch (Exception $e) {
            echo "<div style='background: #f44336; color: white; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
            echo "❌ 修复失败: " . $e->getMessage();
            echo "</div>";
        }
    }
}

echo "<h3>🔗 相关链接</h3>";
echo "<ul>";
echo "<li><a href='debug_group_folders.php' target='_blank'>🔍 调试群组文件夹</a></li>";
echo "<li><a href='test_folder_creation.php' target='_blank'>🧪 测试文件夹创建</a></li>";
echo "<li><a href='all_groups.php' target='_blank'>👥 所有群组</a></li>";
echo "</ul>";

$conn->close();
?>
