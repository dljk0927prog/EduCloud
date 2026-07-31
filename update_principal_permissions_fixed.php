<?php
session_start();
include "db.php";
include_once "languages.php";

echo "🔧 更新校长权限设置（修复版）\n";
echo "================================\n\n";

// 检查并添加 group_members 表的权限字段
echo "📋 检查 group_members 表结构...\n";

// 检查 can_invite 字段
$has_can_invite = $conn->query("SHOW COLUMNS FROM group_members LIKE 'can_invite'");
if (!$has_can_invite || $has_can_invite->num_rows === 0) {
    echo "❌ group_members 表缺少 can_invite 字段，正在添加...\n";
    
    try {
        $add_can_invite = "ALTER TABLE group_members ADD COLUMN can_invite BOOLEAN DEFAULT FALSE";
        if ($conn->query($add_can_invite)) {
            echo "✅ 成功添加 can_invite 字段\n";
        } else {
            echo "❌ 添加 can_invite 字段失败: " . $conn->error . "\n";
        }
    } catch (Exception $e) {
        echo "⚠️ 添加 can_invite 字段时出现异常: " . $e->getMessage() . "\n";
    }
} else {
    echo "✅ group_members 表已包含 can_invite 字段\n";
}

echo "\n";

// 检查 can_edit_files 字段
$has_can_edit_files = $conn->query("SHOW COLUMNS FROM group_members LIKE 'can_edit_files'");
if (!$has_can_edit_files || $has_can_edit_files->num_rows === 0) {
    echo "❌ group_members 表缺少 can_edit_files 字段，正在添加...\n";
    
    try {
        $add_can_edit_files = "ALTER TABLE group_members ADD COLUMN can_edit_files BOOLEAN DEFAULT FALSE";
        if ($conn->query($add_can_edit_files)) {
            echo "✅ 成功添加 can_edit_files 字段\n";
        } else {
            echo "❌ 添加 can_edit_files 字段失败: " . $conn->error . "\n";
        }
    } catch (Exception $e) {
        echo "⚠️ 添加 can_edit_files 字段时出现异常: " . $e->getMessage() . "\n";
    }
} else {
    echo "✅ group_members 表已包含 can_edit_files 字段\n";
}

echo "\n";

// 检查并添加 folders 表的 group_id 字段（如果不存在）
$has_group_id = $conn->query("SHOW COLUMNS FROM folders LIKE 'group_id'");
if (!$has_group_id || $has_group_id->num_rows === 0) {
    echo "❌ folders 表缺少 group_id 字段，正在添加...\n";
    
    try {
        $add_group_id = "ALTER TABLE folders ADD COLUMN group_id INT NULL";
        if ($conn->query($add_group_id)) {
            echo "✅ 成功添加 group_id 字段\n";
        } else {
            echo "❌ 添加 group_id 字段失败: " . $conn->error . "\n";
        }
    } catch (Exception $e) {
        echo "⚠️ 添加 group_id 字段时出现异常: " . $e->getMessage() . "\n";
    }
} else {
    echo "✅ folders 表已包含 group_id 字段\n";
}

echo "\n";

// 显示更新后的表结构
echo "📋 更新后的 group_members 表结构:\n";
$group_members_structure = $conn->query("DESCRIBE group_members");
if ($group_members_structure) {
    while ($row = $group_members_structure->fetch_assoc()) {
        echo "  - {$row['Field']} ({$row['Type']}) - {$row['Null']} - {$row['Key']} - {$row['Default']}\n";
    }
} else {
    echo "❌ 无法获取表结构\n";
}

echo "\n";

// 显示更新后的 folders 表结构
echo "📋 更新后的 folders 表结构:\n";
$folders_structure = $conn->query("DESCRIBE folders");
if ($folders_structure) {
    while ($row = $folders_structure->fetch_assoc()) {
        echo "  - {$row['Field']} ({$row['Type']}) - {$row['Null']} - {$row['Key']} - {$row['Default']}\n";
    }
} else {
    echo "❌ 无法获取表结构\n";
}

echo "\n";

// 检查是否所有必需字段都存在
$all_fields_exist = true;
$required_fields = ['can_invite', 'can_edit_files'];

foreach ($required_fields as $field) {
    $check = $conn->query("SHOW COLUMNS FROM group_members LIKE '$field'");
    if (!$check || $check->num_rows === 0) {
        $all_fields_exist = false;
        break;
    }
}

if ($all_fields_exist) {
    echo "✅ 校长权限更新完成！\n";
    echo "\n";
    echo "🎯 新的权限设置:\n";
    echo "• 校长可以正常上传文件和创建文件夹\n";
    echo "• 校长不能查看所有用户发布的内容（文件、文件夹、群组）\n";
    echo "• 管理员可以在群组中授予校长以下权限：\n";
    echo "  - can_invite: 邀请用户加入群组\n";
    echo "  - can_edit_files: 修改群组文件\n";
    echo "\n";
    echo "🔗 测试链接:\n";
    echo "• <a href='principal_dashboard.php'>🏫 校长仪表板</a>\n";
    echo "• <a href='upload.php'>📤 上传文件</a>\n";
    echo "• <a href='create_folder.php'>📁 创建文件夹</a>\n";
    echo "\n";
    echo "💡 注意：校长现在只能看到自己创建的内容，不能浏览所有用户的内容\n";
    
    // 现在可以恢复 group_view.php 的完整功能
    echo "\n🔄 现在可以恢复 group_view.php 的完整权限功能了！\n";
} else {
    echo "⚠️ 部分字段添加失败，请检查错误信息\n";
    echo "💡 建议：手动执行SQL语句或联系管理员\n";
}
?>
