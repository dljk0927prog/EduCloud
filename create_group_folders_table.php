<?php
/**
 * 创建 group_folders 表的脚本
 */

require_once 'db.php';

echo "<h2>🔧 检查和创建 group_folders 表</h2>";

// 检查表是否存在
$check_table = $conn->query("SHOW TABLES LIKE 'group_folders'");

if ($check_table->num_rows === 0) {
    echo "<p>❌ group_folders 表不存在，正在创建...</p>";
    
    // 创建 group_folders 表
    $create_table_sql = "
    CREATE TABLE `group_folders` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `group_id` int(11) NOT NULL,
        `name` varchar(255) NOT NULL,
        `description` text,
        `created_by` int(11) NOT NULL,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `unique_group_folder` (`group_id`, `name`),
        KEY `group_id` (`group_id`),
        KEY `created_by` (`created_by`),
        CONSTRAINT `group_folders_ibfk_1` FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE CASCADE,
        CONSTRAINT `group_folders_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    if ($conn->query($create_table_sql)) {
        echo "<p style='color: green;'>✅ group_folders 表创建成功！</p>";
    } else {
        echo "<p style='color: red;'>❌ 创建表失败: " . $conn->error . "</p>";
    }
} else {
    echo "<p style='color: green;'>✅ group_folders 表已存在</p>";
    
    // 显示表结构
    $describe_table = $conn->query("DESCRIBE group_folders");
    echo "<h3>📋 表结构：</h3>";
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
}

// 检查是否有数据
$check_data = $conn->query("SELECT COUNT(*) as count FROM group_folders");
$data_count = $check_data->fetch_assoc()['count'];

echo "<h3>📊 数据统计：</h3>";
echo "<p>当前 group_folders 表中有 <strong>{$data_count}</strong> 条记录</p>";

if ($data_count > 0) {
    echo "<h4>📁 现有文件夹：</h4>";
    $folders = $conn->query("SELECT gf.*, g.group_name, u.username as creator_name FROM group_folders gf JOIN groups g ON gf.group_id = g.id JOIN users u ON gf.created_by = u.id ORDER BY gf.created_at DESC LIMIT 10");
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>群组名称</th><th>文件夹名称</th><th>创建者</th><th>创建时间</th></tr>";
    
    while ($folder = $folders->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$folder['id']}</td>";
        echo "<td>{$folder['group_name']}</td>";
        echo "<td>{$folder['name']}</td>";
        echo "<td>{$folder['creator_name']}</td>";
        echo "<td>{$folder['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

echo "<h3>🔗 相关链接：</h3>";
echo "<ul>";
echo "<li><a href='group_view.php?group_id=1' target='_blank'>📁 测试群组页面</a></li>";
echo "<li><a href='all_groups.php' target='_blank'>👥 所有群组</a></li>";
echo "</ul>";

$conn->close();
?>
