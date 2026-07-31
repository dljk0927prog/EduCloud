<?php
session_start();
include "db.php";
include_once "languages.php";

echo "🔧 修复 folders 表结构\n";
echo "========================\n\n";

// 检查并修复 group_id 字段
echo "📋 检查 group_id 字段...\n";
$has_group_id = $conn->query("SHOW COLUMNS FROM folders LIKE 'group_id'");
if (!$has_group_id || $has_group_id->num_rows === 0) {
    echo "❌ folders 表缺少 group_id 字段，正在添加...\n";
    
    $add_group_id = "ALTER TABLE folders ADD COLUMN group_id INT NULL";
    if ($conn->query($add_group_id)) {
        echo "✅ 成功添加 group_id 字段\n";
        
        // 添加索引
        $add_index = "ALTER TABLE folders ADD INDEX idx_group_id (group_id)";
        if ($conn->query($add_index)) {
            echo "✅ 成功添加 group_id 索引\n";
        } else {
            echo "⚠️ 添加索引失败: " . $conn->error . "\n";
        }
    } else {
        echo "❌ 添加 group_id 字段失败: " . $conn->error . "\n";
    }
} else {
    echo "✅ folders 表已包含 group_id 字段\n";
}

echo "\n";

// 检查并修复 creator_id 字段
echo "📋 检查 creator_id 字段...\n";
$has_creator_id = $conn->query("SHOW COLUMNS FROM folders LIKE 'creator_id'");
if (!$has_creator_id || $has_creator_id->num_rows === 0) {
    echo "❌ folders 表缺少 creator_id 字段，正在添加...\n";
    
    $add_creator_id = "ALTER TABLE folders ADD COLUMN creator_id INT NOT NULL DEFAULT 1";
    if ($conn->query($add_creator_id)) {
        echo "✅ 成功添加 creator_id 字段\n";
        
        // 添加索引
        $add_index = "ALTER TABLE folders ADD INDEX idx_creator_id (creator_id)";
        if ($conn->query($add_index)) {
            echo "✅ 成功添加 creator_id 索引\n";
        } else {
            echo "⚠️ 添加索引失败: " . $conn->error . "\n";
        }
        
        // 尝试添加外键约束（如果可能的话）
        try {
            $add_foreign_key = "ALTER TABLE folders ADD CONSTRAINT fk_folders_creator FOREIGN KEY (creator_id) REFERENCES users(id)";
            if ($conn->query($add_foreign_key)) {
                echo "✅ 成功添加外键约束\n";
            } else {
                echo "⚠️ 添加外键约束失败: " . $conn->error . "\n";
            }
        } catch (Exception $e) {
            echo "⚠️ 添加外键约束失败（可能是数据不兼容）: " . $e->getMessage() . "\n";
        }
    } else {
        echo "❌ 添加 creator_id 字段失败: " . $conn->error . "\n";
    }
} else {
    echo "✅ folders 表已包含 creator_id 字段\n";
}

echo "\n";

// 检查并修复 folder_name 字段
echo "📋 检查 folder_name 字段...\n";
$has_folder_name = $conn->query("SHOW COLUMNS FROM folders LIKE 'folder_name'");
if (!$has_folder_name || $has_folder_name->num_rows === 0) {
    echo "❌ folders 表缺少 folder_name 字段，正在添加...\n";
    
    $add_folder_name = "ALTER TABLE folders ADD COLUMN folder_name VARCHAR(255) NOT NULL DEFAULT '未命名文件夹'";
    if ($conn->query($add_folder_name)) {
        echo "✅ 成功添加 folder_name 字段\n";
    } else {
        echo "❌ 添加 folder_name 字段失败: " . $conn->error . "\n";
    }
} else {
    echo "✅ folders 表已包含 folder_name 字段\n";
}

echo "\n";

// 检查并修复 created_at 字段
echo "📋 检查 created_at 字段...\n";
$has_created_at = $conn->query("SHOW COLUMNS FROM folders LIKE 'created_at'");
if (!$has_created_at || $has_created_at->num_rows === 0) {
    echo "❌ folders 表缺少 created_at 字段，正在添加...\n";
    
    $add_created_at = "ALTER TABLE folders ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP";
    if ($conn->query($add_created_at)) {
        echo "✅ 成功添加 created_at 字段\n";
    } else {
        echo "❌ 添加 created_at 字段失败: " . $conn->error . "\n";
    }
} else {
    echo "✅ folders 表已包含 created_at 字段\n";
}

echo "\n";

// 检查并修复 updated_at 字段
echo "📋 检查 updated_at 字段...\n";
$has_updated_at = $conn->query("SHOW COLUMNS FROM folders LIKE 'updated_at'");
if (!$has_updated_at || $has_updated_at->num_rows === 0) {
    echo "❌ folders 表缺少 updated_at 字段，正在添加...\n";
    
    $add_updated_at = "ALTER TABLE folders ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP";
    if ($conn->query($add_updated_at)) {
        echo "✅ 成功添加 updated_at 字段\n";
    } else {
        echo "❌ 添加 updated_at 字段失败: " . $conn->error . "\n";
    }
} else {
    echo "✅ folders 表已包含 updated_at 字段\n";
}

echo "\n";

// 检查并修复 folder_files 表
echo "📋 检查 folder_files 表...\n";
$folder_files_exists = $conn->query("SHOW TABLES LIKE 'folder_files'");
if (!$folder_files_exists || $folder_files_exists->num_rows === 0) {
    echo "❌ folder_files 表不存在，正在创建...\n";
    
    $create_folder_files = "CREATE TABLE folder_files (
        id INT AUTO_INCREMENT PRIMARY KEY,
        folder_id INT NOT NULL,
        file_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_folder_id (folder_id),
        INDEX idx_file_id (file_id)
    )";
    
    if ($conn->query($create_folder_files)) {
        echo "✅ 成功创建 folder_files 表\n";
    } else {
        echo "❌ 创建 folder_files 表失败: " . $conn->error . "\n";
    }
} else {
    echo "✅ folder_files 表已存在\n";
}

echo "\n";

// 显示修复后的表结构
echo "📋 修复后的 folders 表结构:\n";
$folders_structure = $conn->query("DESCRIBE folders");
if ($folders_structure) {
    while ($row = $folders_structure->fetch_assoc()) {
        echo "  - {$row['Field']} ({$row['Type']}) - {$row['Null']} - {$row['Key']} - {$row['Default']}\n";
    }
} else {
    echo "❌ 无法获取表结构\n";
}

echo "\n";

// 检查是否有数据需要迁移
echo "📊 检查现有数据...\n";
$folders_count = $conn->query("SELECT COUNT(*) as count FROM folders")->fetch_assoc()['count'];
echo "folders 表中有 $folders_count 条记录\n";

if ($folders_count > 0) {
    echo "💡 如果有现有数据，可能需要更新 creator_id 字段的值\n";
    echo "建议执行: UPDATE folders SET creator_id = 1 WHERE creator_id = 0 OR creator_id IS NULL;\n";
}

echo "\n";
echo "✅ 修复完成！现在可以正常使用 teacher_folders.php 了\n";
echo "\n";
echo "🔗 测试链接:\n";
echo "• <a href='teacher_folders.php'>📁 老师文件夹页面</a>\n";
echo "• <a href='check_folders_table_structure.php'>🔍 再次检查表结构</a>\n";
?>
