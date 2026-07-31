<?php
/**
 * 自动修复文件夹创建问题
 */

session_start();
include "db.php";

echo "<h2>🔧 自动修复文件夹创建问题</h2>";

// 检查用户登录状态
if (!isset($_SESSION['user'])) {
    echo "<p>❌ 用户未登录</p>";
    exit();
}

$user_id = $_SESSION['user']['id'];
$username = $_SESSION['user']['username'];
echo "<p>✅ 当前用户: {$username} (ID: {$user_id})</p>";

$fixes_applied = [];

// 修复1: 创建uploads目录
echo "<h3>📁 修复uploads目录</h3>";
$uploads_dir = "uploads/";
if (!is_dir($uploads_dir)) {
    if (mkdir($uploads_dir, 0755, true)) {
        echo "<p>✅ 成功创建uploads目录</p>";
        $fixes_applied[] = "创建uploads目录";
    } else {
        echo "<p>❌ 无法创建uploads目录</p>";
        echo "<p>错误: " . error_get_last()['message'] ?? '未知错误' . "</p>";
    }
} else {
    echo "<p>✅ uploads目录已存在</p>";
    
    // 检查权限
    if (!is_writable($uploads_dir)) {
        if (chmod($uploads_dir, 0755)) {
            echo "<p>✅ 已修复uploads目录权限</p>";
            $fixes_applied[] = "修复uploads目录权限";
        } else {
            echo "<p>❌ 无法修复uploads目录权限</p>";
        }
    } else {
        echo "<p>✅ uploads目录权限正常</p>";
    }
}

// 修复2: 创建folders表
echo "<h3>🗄️ 修复数据库表</h3>";
$table_check = $conn->query("SHOW TABLES LIKE 'folders'");
if ($table_check->num_rows === 0) {
    $create_table = "CREATE TABLE folders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        folder_name VARCHAR(255) NOT NULL,
        creator_id INT NOT NULL,
        creator_username VARCHAR(255) NOT NULL,
        created_at DATETIME NOT NULL,
        UNIQUE KEY unique_folder (folder_name, creator_id)
    )";
    
    if ($conn->query($create_table)) {
        echo "<p>✅ 成功创建folders表</p>";
        $fixes_applied[] = "创建folders表";
    } else {
        echo "<p>❌ 无法创建folders表: " . $conn->error . "</p>";
    }
} else {
    echo "<p>✅ folders表已存在</p>";
    
    // 检查表结构
    $structure = $conn->query("DESCRIBE folders");
    $columns = [];
    while ($row = $structure->fetch_assoc()) {
        $columns[] = $row['Field'];
    }
    
    // 检查必需字段
    $required_columns = ['id', 'folder_name', 'creator_id', 'creator_username', 'created_at'];
    $missing_columns = array_diff($required_columns, $columns);
    
    if (!empty($missing_columns)) {
        echo "<p>⚠️ 缺少字段: " . implode(', ', $missing_columns) . "</p>";
        
        // 尝试添加缺失字段
        foreach ($missing_columns as $column) {
            $alter_sql = "";
            switch ($column) {
                case 'id':
                    $alter_sql = "ALTER TABLE folders ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST";
                    break;
                case 'folder_name':
                    $alter_sql = "ALTER TABLE folders ADD COLUMN folder_name VARCHAR(255) NOT NULL AFTER id";
                    break;
                case 'creator_id':
                    $alter_sql = "ALTER TABLE folders ADD COLUMN creator_id INT NOT NULL AFTER folder_name";
                    break;
                case 'creator_username':
                    $alter_sql = "ALTER TABLE folders ADD COLUMN creator_username VARCHAR(255) NOT NULL AFTER creator_id";
                    break;
                case 'created_at':
                    $alter_sql = "ALTER TABLE folders ADD COLUMN created_at DATETIME NOT NULL AFTER creator_username";
                    break;
            }
            
            if ($alter_sql && $conn->query($alter_sql)) {
                echo "<p>✅ 已添加字段: {$column}</p>";
                $fixes_applied[] = "添加字段: {$column}";
            } else {
                echo "<p>❌ 无法添加字段 {$column}: " . $conn->error . "</p>";
            }
        }
    } else {
        echo "<p>✅ folders表结构完整</p>";
    }
}

// 修复3: 测试文件夹创建
echo "<h3>🧪 测试修复结果</h3>";
$test_folder_name = "test_" . time();
$test_folder_path = $uploads_dir . $test_folder_name;

echo "<p>测试文件夹名称: {$test_folder_name}</p>";

if (mkdir($test_folder_path, 0755, true)) {
    echo "<p>✅ 成功创建测试文件夹</p>";
    
    // 测试数据库插入
    $stmt = $conn->prepare("INSERT INTO folders (folder_name, creator_id, creator_username, created_at) VALUES (?, ?, ?, ?)");
    $created_at = date('Y-m-d H:i:s');
    $stmt->bind_param("siss", $test_folder_name, $user_id, $username, $created_at);
    
    if ($stmt->execute()) {
        echo "<p>✅ 成功插入数据库记录</p>";
        
        // 清理测试数据
        $conn->query("DELETE FROM folders WHERE folder_name = '{$test_folder_name}'");
        rmdir($test_folder_path);
        echo "<p>🧹 已清理测试数据</p>";
        
        echo "<p>🎉 <strong>所有问题已修复！</strong></p>";
        $fixes_applied[] = "测试文件夹创建成功";
    } else {
        echo "<p>❌ 数据库插入仍然失败: " . $stmt->error . "</p>";
        rmdir($test_folder_path);
    }
} else {
    echo "<p>❌ 文件夹创建仍然失败</p>";
    echo "<p>错误: " . error_get_last()['message'] ?? '未知错误' . "</p>";
}

// 显示修复总结
if (!empty($fixes_applied)) {
    echo "<h3>📋 修复总结</h3>";
    echo "<ul>";
    foreach ($fixes_applied as $fix) {
        echo "<li>✅ {$fix}</li>";
    }
    echo "</ul>";
} else {
    echo "<p>ℹ️ 没有应用任何修复</p>";
}

echo "<h3>🔗 下一步</h3>";
echo "<ul>";
echo "<li><a href='principal_dashboard.php'>返回校长仪表板</a></li>";
echo "<li><a href='debug_folder_creation.php'>重新诊断问题</a></li>";
echo "<li><a href='create_folder.php'>测试创建文件夹</a></li>";
echo "</ul>";

$conn->close();
?>
