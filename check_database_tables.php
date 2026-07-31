<?php
/**
 * 检查数据库表结构并创建缺失的表
 */

require_once 'db.php';

echo "<h2>🔍 数据库表结构检查</h2>";

// 检查现有表
$tables_query = "SHOW TABLES";
$tables_result = $conn->query($tables_query);

echo "<h3>📋 现有表:</h3>";
echo "<ul>";
while ($row = $tables_result->fetch_array()) {
    echo "<li>{$row[0]}</li>";
}
echo "</ul>";

// 检查 group_files 表是否存在
$check_table = "SHOW TABLES LIKE 'group_files'";
$table_exists = $conn->query($check_table);

if ($table_exists->num_rows === 0) {
    echo "<h3>❌ group_files 表不存在，正在创建...</h3>";
    
    // 创建 group_files 表
    $create_table = "
    CREATE TABLE `group_files` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `file_name` varchar(255) NOT NULL,
        `file_path` varchar(500) NOT NULL,
        `uploaded_by` int(11) NOT NULL,
        `uploaded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `group_id` int(11) NOT NULL,
        PRIMARY KEY (`id`),
        KEY `group_id` (`group_id`),
        KEY `uploaded_by` (`uploaded_by`),
        CONSTRAINT `group_files_ibfk_1` FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE CASCADE,
        CONSTRAINT `group_files_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    if ($conn->query($create_table)) {
        echo "<p style='color: green;'>✅ group_files 表创建成功！</p>";
    } else {
        echo "<p style='color: red;'>❌ group_files 表创建失败: " . $conn->error . "</p>";
    }
} else {
    echo "<p style='color: green;'>✅ group_files 表已存在</p>";
}

// 检查 folder_files 表是否存在
$check_folder_table = "SHOW TABLES LIKE 'folder_files'";
$folder_table_exists = $conn->query($check_folder_table);

if ($folder_table_exists->num_rows === 0) {
    echo "<h3>❌ folder_files 表不存在，正在创建...</h3>";
    
    // 创建 folder_files 表
    $create_folder_table = "
    CREATE TABLE `folder_files` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `file_name` varchar(255) NOT NULL,
        `file_path` varchar(500) NOT NULL,
        `uploaded_by` int(11) NOT NULL,
        `uploaded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `folder_id` int(11) NOT NULL,
        PRIMARY KEY (`id`),
        KEY `folder_id` (`folder_id`),
        KEY `uploaded_by` (`uploaded_by`),
        CONSTRAINT `folder_files_ibfk_1` FOREIGN KEY (`folder_id`) REFERENCES `folders` (`id`) ON DELETE CASCADE,
        CONSTRAINT `folder_files_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    if ($conn->query($create_folder_table)) {
        echo "<p style='color: green;'>✅ folder_files 表创建成功！</p>";
    } else {
        echo "<p style='color: red;'>❌ folder_files 表创建失败: " . $conn->error . "</p>";
    }
} else {
    echo "<p style='color: green;'>✅ folder_files 表已存在</p>";
}

// 显示表结构
echo "<h3>📊 表结构详情:</h3>";

if ($conn->query("SHOW TABLES LIKE 'group_files'")->num_rows > 0) {
    echo "<h4>group_files 表结构:</h4>";
    $structure = $conn->query("DESCRIBE files");
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>字段</th><th>类型</th><th>NULL</th><th>KEY</th><th>DEFAULT</th><th>EXTRA</th></tr>";
    while ($row = $structure->fetch_assoc()) {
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

if ($conn->query("SHOW TABLES LIKE 'folder_files'")->num_rows > 0) {
    echo "<h4>folder_files 表结构:</h4>";
    $structure = $conn->query("DESCRIBE folder_files");
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>字段</th><th>类型</th><th>NULL</th><th>KEY</th><th>DEFAULT</th><th>EXTRA</th></tr>";
    while ($row = $structure->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['Field']}</td>";
        echo "<td>{$row['Type']}</td>";
        echo "<td>{$row['Null']}</td>";
        echo "<td>{$row['Default']}</td>";
        echo "<td>{$row['Extra']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

echo "<h3>🚀 下一步:</h3>";
echo "<p>现在您可以：</p>";
echo "<ol>";
echo "<li>重新测试移动文件到群组的功能</li>";
echo "<li>文件应该能成功移动到群组，不会再出现在 view_files.php 中</li>";
echo "<li>移动的文件会正确存储在 group_files 表中</li>";
echo "</ol>";

echo "<p><a href='test_move_to_group_fix.php' style='background: #4facfe; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px;'>🧪 测试移动功能</a></p>";

$conn->close();
?>
