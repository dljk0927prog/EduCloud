<?php
/**
 * 添加 folder_id 字段到 group_files 表
 */

require_once 'db.php';

session_start();

if (!isset($_SESSION['user'])) {
    echo "请先登录";
    exit();
}

$user_id = $_SESSION['user']['id'];
$username = $_SESSION['user']['username'];

echo "<h2>🔧 添加 folder_id 字段到 group_files 表</h2>";
echo "<p>当前用户: {$username} (ID: {$user_id})</p>";

// 1. 检查当前表结构
echo "<h3>1. 📋 当前 group_files 表结构</h3>";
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
$check_folder_id = $conn->query("SHOW COLUMNS FROM files WHERE group_id IS NOT NULL LIKE 'folder_id'");
$has_folder_id = $check_folder_id->num_rows > 0;

if ($has_folder_id) {
    echo "<div style='background: #4CAF50; color: white; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
    echo "✅ group_files 表已有 folder_id 字段";
    echo "</div>";
} else {
    echo "<div style='background: #ff9800; color: white; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
    echo "⚠️ group_files 表缺少 folder_id 字段";
    echo "</div>";
    
    echo "<h3>🔧 添加 folder_id 字段</h3>";
    echo "<form method='post' style='margin: 20px 0; padding: 20px; border: 2px solid #ddd; border-radius: 10px;'>";
    echo "<p><strong>点击下面的按钮来添加 folder_id 字段：</strong></p>";
    echo "<p>这将：</p>";
    echo "<ul>";
    echo "<li>在 group_id 字段后添加 folder_id 字段</li>";
    echo "<li>设置 folder_id 为可空（NULL）</li>";
    echo "<li>添加索引以提高查询性能</li>";
    echo "</ul>";
    echo "<button type='submit' name='add_folder_id' style='padding: 10px 20px; background: #4CAF50; color: white; border: none; border-radius: 5px; cursor: pointer;'>🔧 添加 folder_id 字段</button>";
    echo "</form>";
    
    // 处理添加字段请求
    if (isset($_POST['add_folder_id'])) {
        try {
            echo "<h3>🔄 正在添加字段...</h3>";
            
            // 添加 folder_id 字段
            $conn->query("ALTER TABLE group_files ADD COLUMN folder_id INT NULL AFTER group_id");
            echo "<p>✅ 成功添加 folder_id 字段</p>";
            
            // 添加索引
            $conn->query("ALTER TABLE group_files ADD INDEX idx_folder_id (folder_id)");
            echo "<p>✅ 成功添加 folder_id 索引</p>";
            
            echo "<div style='background: #4CAF50; color: white; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
            echo "🎉 字段添加成功！";
            echo "<br>现在 group_files 表支持文件夹功能了。";
            echo "</div>";
            
            // 刷新页面显示新结构
            echo "<script>setTimeout(() => location.reload(), 3000);</script>";
            
        } catch (Exception $e) {
            echo "<div style='background: #f44336; color: white; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
            echo "❌ 添加字段失败: " . $e->getMessage();
            echo "</div>";
        }
    }
}

// 3. 如果已有 folder_id 字段，显示当前数据
if ($has_folder_id) {
    echo "<h3>2. 📁 当前 group_files 数据</h3>";
    $group_files = $conn->query("SELECT * FROM files WHERE group_id IS NOT NULL ORDER BY group_id, folder_id LIMIT 20");
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>文件名</th><th>群组ID</th><th>文件夹ID</th><th>状态</th></tr>";
    
    if ($group_files->num_rows === 0) {
        echo "<tr><td colspan='5'>没有找到任何文件</td></tr>";
    } else {
        while ($file = $group_files->fetch_assoc()) {
            $folder_status = '';
            if ($file['folder_id'] === null || $file['folder_id'] == 0) {
                $folder_status = '<span style="color: orange;">⚠️ 未分配文件夹</span>';
            } else {
                $folder_status = '<span style="color: green;">✅ 已分配</span>';
            }
            
            echo "<tr>";
            echo "<td>{$file['id']}</td>";
            echo "<td>{$file['file_name']}</td>";
            echo "<td>{$file['group_id']}</td>";
            echo "<td>" . ($file['folder_id'] ?? 'NULL') . "</td>";
            echo "<td>{$folder_status}</td>";
            echo "</tr>";
        }
    }
    echo "</table>";
    
    // 4. 显示群组文件夹
    echo "<h3>3. 📂 群组文件夹</h3>";
    $folders = $conn->query("SELECT * FROM group_folders ORDER BY group_id, name LIMIT 20");
    echo "<table border='1' style='border-collapse: collapse; width: 100%;">";
    echo "<tr><th>ID</th><th>群组ID</th><th>文件夹名称</th><th>创建者</th></tr>";
    
    if ($folders->num_rows === 0) {
        echo "<tr><td colspan='4'>没有找到任何文件夹</td></tr>";
    } else {
        while ($folder = $folders->fetch_assoc()) {
            echo "<tr>";
            echo "<td>{$folder['id']}</td>";
            echo "<td>{$folder['group_id']}</td>";
            echo "<td>{$folder['name']}</td>";
            echo "<td>{$folder['created_by']}</td>";
            echo "</tr>";
        }
    }
    echo "</table>";
    
    // 5. 下一步操作
    echo "<h3>4. 🎯 下一步操作</h3>";
    echo "<p>现在您需要：</p>";
    echo "<ol>";
    echo "<li>访问 <a href='fix_group_files_folders.php' target='_blank'>fix_group_files_folders.php</a> 来管理文件的文件夹分配</li>";
    echo "<li>或者直接测试文件夹功能，新创建的文件夹现在应该能正常显示</li>";
    echo "</ol>";
}

echo "<h3>🔗 相关链接</h3>";
echo "<ul>";
echo "<li><a href='check_group_files_structure.php' target='_blank'>🔍 检查表结构</a></li>";
echo "<li><a href='fix_group_files_folders.php' target='_blank'>🔧 修复文件分配</a></li>";
echo "<li><a href='debug_group_folders.php' target='_blank'>🔍 调试群组文件夹</a></li>";
echo "<li><a href='test_folder_creation.php' target='_blank'>🧪 测试文件夹创建</a></li>";
echo "</ul>";

$conn->close();
?>
