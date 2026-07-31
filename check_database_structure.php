<?php
session_start();
include "db.php";
include_once "languages.php";

echo "🔍 数据库结构检查\n";
echo "========================\n\n";

// 检查 files 表结构
echo "📋 检查 files 表结构:\n";
$files_structure = $conn->query("DESCRIBE files");
if ($files_structure) {
    echo "✅ files 表存在\n";
    echo "字段列表:\n";
    while ($row = $files_structure->fetch_assoc()) {
        echo "  - {$row['Field']} ({$row['Type']}) - {$row['Null']} - {$row['Key']} - {$row['Default']}\n";
    }
} else {
    echo "❌ files 表不存在或无法访问\n";
}

echo "\n";

// 检查 folder_files 表结构
echo "📋 检查 folder_files 表结构:\n";
$folder_files_structure = $conn->query("DESCRIBE folder_files");
if ($folder_files_structure) {
    echo "✅ folder_files 表存在\n";
    echo "字段列表:\n";
    while ($row = $folder_files_structure->fetch_assoc()) {
        echo "  - {$row['Field']} ({$row['Type']}) - {$row['Null']} - {$row['Key']} - {$row['Default']}\n";
    }
} else {
    echo "❌ folder_files 表不存在或无法访问\n";
}

echo "\n";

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

// 检查是否有数据
echo "📊 检查数据:\n";

// 检查 files 表数据
$files_count = $conn->query("SELECT COUNT(*) as count FROM files")->fetch_assoc()['count'];
echo "files 表记录数: $files_count\n";

// 检查 folder_files 表数据
$folder_files_count = $conn->query("SELECT COUNT(*) as count FROM folder_files")->fetch_assoc()['count'];
echo "folder_files 表记录数: $folder_files_count\n";

// 检查 folders 表数据
$folders_count = $conn->query("SELECT COUNT(*) as count FROM folders")->fetch_assoc()['count'];
echo "folders 表记录数: $folders_count\n";

echo "\n";

// 检查 files 表是否有 folder_id 字段
echo "🔍 检查 files 表是否有 folder_id 字段:\n";
$has_folder_id = $conn->query("SHOW COLUMNS FROM files LIKE 'folder_id'");
if ($has_folder_id && $has_folder_id->num_rows > 0) {
    echo "✅ files 表有 folder_id 字段\n";
} else {
    echo "❌ files 表没有 folder_id 字段\n";
    echo "💡 这可能是导致 folder_view.php 显示问题的原因\n";
}

echo "\n";

// 检查用户权限
if (isset($_SESSION['user'])) {
    echo "👤 当前用户信息:\n";
    echo "用户ID: {$_SESSION['user']['id']}\n";
    echo "用户名: {$_SESSION['user']['username']}\n";
    echo "角色: {$_SESSION['user']['role']}\n";
    
    if ($_SESSION['user']['role'] === 'teacher') {
        echo "老师编辑权限: ";
        $permission_stmt = $conn->prepare("SELECT teacher_edit_permission FROM users WHERE id = ?");
        $permission_stmt->bind_param("i", $_SESSION['user']['id']);
        $permission_stmt->execute();
        $permission_result = $permission_stmt->get_result();
        if ($permission_result->num_rows > 0) {
            $can_edit = $permission_result->fetch_assoc()['teacher_edit_permission'];
            echo $can_edit ? "✅ 已授权" : "❌ 未授权";
        } else {
            echo "❌ 无法获取权限信息";
        }
        echo "\n";
    }
}

echo "\n";

// 提供修复建议
echo "🔧 修复建议:\n";
echo "1. 如果 files 表没有 folder_id 字段，需要添加该字段\n";
echo "2. 或者修改 folder_view.php 的查询逻辑，不依赖 files 表的 folder_id 字段\n";
echo "3. 检查老师账户的 teacher_edit_permission 设置\n";
echo "4. 验证上传目录的权限设置\n";

echo "\n";

// 提供测试链接
echo "🔗 测试链接:\n";
echo "• <a href='test_teacher_dashboard_links.php'>测试老师仪表板链接</a>\n";
echo "• <a href='teacher_dashboard.php'>老师仪表板</a>\n";
echo "• <a href='view_files.php'>我的文件</a>\n";
echo "• <a href='upload.php'>上传文件</a>\n";

// 如果 files 表没有 folder_id 字段，提供修复脚本
$has_folder_id = $conn->query("SHOW COLUMNS FROM files LIKE 'folder_id'");
if (!$has_folder_id || $has_folder_id->num_rows === 0) {
    echo "\n";
    echo "⚠️ 检测到 files 表缺少 folder_id 字段\n";
    echo "建议运行以下 SQL 语句修复:\n";
    echo "<code>ALTER TABLE files ADD COLUMN folder_id INT NULL;</code>\n";
    echo "<code>ALTER TABLE files ADD INDEX idx_folder_id (folder_id);</code>\n";
}
?>
