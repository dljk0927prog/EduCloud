<?php
session_start();
include "db.php";
include_once "languages.php";

echo "🔍 检查 folders 表结构\n";
echo "========================\n\n";

// 检查 folders 表结构
echo "📋 检查 folders 表结构:\n";
$folders_structure = $conn->query("DESCRIBE folders");
if ($folders_structure) {
    echo "✅ folders 表存在\n";
    echo "字段列表:\n";
    while ($row = $folders_structure->fetch_assoc()) {
        echo "  - {$row['Field']} ({$row['Type']}) - {$row['Null']} - {$row['Key']} - {$row['Default']}\n";
    }
} else {
    echo "❌ folders 表不存在或无法访问\n";
}

echo "\n";

// 检查是否有 group_id 字段
$has_group_id = $conn->query("SHOW COLUMNS FROM folders LIKE 'group_id'");
if ($has_group_id && $has_group_id->num_rows > 0) {
    echo "✅ folders 表包含 group_id 字段\n";
} else {
    echo "❌ folders 表缺少 group_id 字段\n";
}

// 检查是否有 creator_id 字段
$has_creator_id = $conn->query("SHOW COLUMNS FROM folders LIKE 'creator_id'");
if ($has_creator_id && $has_creator_id->num_rows > 0) {
    echo "✅ folders 表包含 creator_id 字段\n";
} else {
    echo "❌ folders 表缺少 creator_id 字段\n";
}

echo "\n";

// 检查 folders 表中的数据
echo "📊 检查 folders 表中的数据:\n";
$folders_data = $conn->query("SELECT * FROM folders LIMIT 5");
if ($folders_data && $folders_data->num_rows > 0) {
    echo "✅ folders 表有数据\n";
    echo "前5条记录:\n";
    while ($row = $folders_data->fetch_assoc()) {
        echo "  - ID: {$row['id']}, 名称: " . (isset($row['folder_name']) ? $row['folder_name'] : 'N/A') . "\n";
    }
} else {
    echo "❌ folders 表没有数据或查询失败\n";
}

echo "\n";

// 检查 groups 表结构
echo "📋 检查 groups 表结构:\n";
$groups_structure = $conn->query("DESCRIBE `groups`");
if ($groups_structure) {
    echo "✅ groups 表存在\n";
    echo "字段列表:\n";
    while ($row = $groups_structure->fetch_assoc()) {
        echo "  - {$row['Field']} ({$row['Type']}) - {$row['Null']} - {$row['Key']} - {$row['Default']}\n";
    }
} else {
    echo "❌ groups 表不存在或无法访问\n";
}

echo "\n";

// 检查 group_members 表结构
echo "📋 检查 group_members 表结构:\n";
$group_members_structure = $conn->query("DESCRIBE group_members");
if ($group_members_structure) {
    echo "✅ group_members 表存在\n";
    echo "字段列表:\n";
    while ($row = $group_members_structure->fetch_assoc()) {
        echo "  - {$row['Field']} ({$row['Type']}) - {$row['Null']} - {$row['Key']} - {$row['Default']}\n";
    }
} else {
    echo "❌ group_members 表不存在或无法访问\n";
}

echo "\n";

// 提供修复建议
echo "💡 修复建议:\n";
echo "如果 folders 表缺少 group_id 字段，需要执行以下 SQL:\n";
echo "ALTER TABLE folders ADD COLUMN group_id INT NULL;\n";
echo "ALTER TABLE folders ADD INDEX idx_group_id (group_id);\n\n";

echo "如果 folders 表缺少 creator_id 字段，需要执行以下 SQL:\n";
echo "ALTER TABLE folders ADD COLUMN creator_id INT NOT NULL;\n";
echo "ALTER TABLE folders ADD INDEX idx_creator_id (creator_id);\n";
echo "ALTER TABLE folders ADD FOREIGN KEY (creator_id) REFERENCES users(id);\n";
?>
