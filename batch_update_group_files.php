<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

echo "<h1>🔄 批量更新group_files表引用</h1>";
echo "<hr>";

// 需要修改的文件列表
$files_to_update = [
    'add_folder_id_to_group_files.php',
    'check_database_tables.php',
    'check_group_files_structure.php',
    'check_uploaded_by_issue.php',
    'database_links_check.php',
    'fix_all_dates.php',
    'fix_future_dates.php',
    'fix_group_files_folders.php',
    'group_files_dependency_analysis.php',
    'group_folder_view.php',
    'group_view.php',
    'move_files_fixed.php',
    'move_files_to_group_folder.php',
    'quick_fix_dates.php',
    'search_api.php'
];

// 替换规则
$replacements = [
    // 查询语句替换
    'SELECT COUNT(*) AS c FROM group_files' => 'SELECT COUNT(*) AS c FROM files WHERE group_id IS NOT NULL',
    'SELECT COUNT(*) as count FROM group_files' => 'SELECT COUNT(*) as count FROM files WHERE group_id IS NOT NULL',
    'SELECT * FROM group_files' => 'SELECT * FROM files WHERE group_id IS NOT NULL',
    'FROM group_files' => 'FROM files WHERE group_id IS NOT NULL',
    'JOIN group_files' => 'JOIN files',
    'LEFT JOIN group_files' => 'LEFT JOIN files',
    'RIGHT JOIN group_files' => 'RIGHT JOIN files',
    
    // 字段引用替换
    'gf.file_name' => 'f.filename',
    'gf.file_path' => 'f.filepath',
    'gf.uploaded_by' => 'f.uploader',
    'gf.uploaded_at' => 'f.uploaded_at',
    'gf.group_id' => 'f.group_id',
    'gf.id' => 'f.id',
    
    // 表别名替换
    'group_files gf' => 'files f',
    'group_files AS gf' => 'files AS f',
    
    // 插入语句替换
    'INSERT INTO group_files' => 'INSERT INTO files',
    'INSERT INTO `group_files`' => 'INSERT INTO `files`',
    
    // 更新语句替换
    'UPDATE group_files' => 'UPDATE files',
    'UPDATE `group_files`' => 'UPDATE `files`',
    
    // 删除语句替换
    'DELETE FROM group_files' => 'DELETE FROM files',
    'DELETE FROM `group_files`' => 'DELETE FROM `files`',
    
    // 表结构查询替换
    'DESCRIBE group_files' => 'DESCRIBE files',
    'SHOW COLUMNS FROM group_files' => 'SHOW COLUMNS FROM files',
    
    // 其他引用替换
    'group_files.' => 'files.',
    '`group_files`.' => '`files`.',
];

$updated_files = [];
$errors = [];

foreach ($files_to_update as $filename) {
    if (!file_exists($filename)) {
        $errors[] = "文件不存在: $filename";
        continue;
    }
    
    $content = file_get_contents($filename);
    $original_content = $content;
    $updated = false;
    
    foreach ($replacements as $search => $replace) {
        if (strpos($content, $search) !== false) {
            $content = str_replace($search, $replace, $content);
            $updated = true;
        }
    }
    
    // 特殊处理：添加WHERE条件
    $content = preg_replace(
        '/FROM files WHERE group_id IS NOT NULL\s+WHERE/i',
        'FROM files WHERE group_id IS NOT NULL AND',
        $content
    );
    
    // 特殊处理：修复字段映射
    $content = str_replace(
        'f.filename, f.filepath, f.uploader, f.uploaded_at, f.group_id',
        'f.filename, f.filepath, f.uploader, f.uploaded_at, f.group_id',
        $content
    );
    
    if ($updated) {
        // 备份原文件
        $backup_name = $filename . '.backup';
        if (file_put_contents($backup_name, $original_content)) {
            // 写入新内容
            if (file_put_contents($filename, $content)) {
                $updated_files[] = $filename;
                echo "✅ 成功更新: $filename<br>";
            } else {
                $errors[] = "写入失败: $filename";
            }
        } else {
            $errors[] = "备份失败: $filename";
        }
    } else {
        echo "ℹ️ 无需更新: $filename<br>";
    }
}

echo "<hr>";
echo "<h2>📊 更新结果</h2>";

if (!empty($updated_files)) {
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 10px; border-left: 4px solid #28a745;'>";
    echo "<h4 style='margin: 0 0 10px 0; color: #155724;'>✅ 成功更新的文件（" . count($updated_files) . "个）：</h4>";
    echo "<ul style='margin: 0; padding-left: 20px; color: #155724;'>";
    foreach ($updated_files as $file) {
        echo "<li>$file</li>";
    }
    echo "</ul>";
    echo "</div>";
}

if (!empty($errors)) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 10px; border-left: 4px solid #dc3545; margin-top: 15px;'>";
    echo "<h4 style='margin: 0 0 10px 0; color: #721c24;'>❌ 更新失败的文件：</h4>";
    echo "<ul style='margin: 0; padding-left: 20px; color: #721c24;'>";
    foreach ($errors as $error) {
        echo "<li>$error</li>";
    }
    echo "</ul>";
    echo "</div>";
}

echo "<hr>";
echo "<h2>🎯 下一步操作</h2>";
echo "<p><a href='admin_dashboard.php'>返回管理员仪表板</a></p>";
echo "<p><a href='database_links_check.php'>返回数据库链接检查</a></p>";
echo "<p><a href='index.php'>返回首页</a></p>";

echo "<div style='background: #fff3cd; padding: 15px; border-radius: 10px; border-left: 4px solid #ffc107; margin-top: 15px;'>";
echo "<h4 style='margin: 0 0 10px 0; color: #856404;'>⚠️ 重要提醒：</h4>";
echo "<ul style='margin: 0; padding-left: 20px; color: #856404;'>";
echo "<li>所有原文件都已备份为 .backup 文件</li>";
echo "<li>请测试更新后的功能是否正常</li>";
echo "<li>如果发现问题，可以恢复备份文件</li>";
echo "<li>建议在测试环境先验证修改效果</li>";
echo "</ul>";
echo "</div>";
?>
