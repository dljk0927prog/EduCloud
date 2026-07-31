<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    die("请先以管理员身份登录");
}

echo "<h2>🔄 恢复测试页面</h2>";

// 检查当前文件数量
$sql = "SELECT COUNT(*) as total FROM files WHERE folder_id IS NULL AND group_id IS NULL";
$result = $conn->query($sql);
$current_count = $result->fetch_assoc()['total'];

echo "<h3>📊 当前状态</h3>";
echo "<p>当前文件总数: <strong>{$current_count}</strong></p>";

// 提供恢复选项
echo "<h3>🛠️ 恢复选项</h3>";
echo "<form method='post' style='margin: 20px 0;'>";
echo "<button type='submit' name='create_test_files' style='background: #28a745; color: white; padding: 15px 30px; border: none; border-radius: 8px; font-size: 16px; margin: 10px;'>📁 创建测试文件</button>";
echo "<button type='submit' name='check_system' style='background: #17a2b8; color: white; padding: 15px 30px; border: none; border-radius: 8px; font-size: 16px; margin: 10px;'>🔍 检查系统状态</button>";
echo "<button type='submit' name='go_to_all_files' style='background: #6f42c1; color: white; padding: 15px 30px; border: none; border-radius: 8px; font-size: 16px; margin: 10px;'>📋 前往文件列表</button>";
echo "</form>";

// 处理创建测试文件的请求
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_test_files'])) {
    echo "<h4>🔄 正在创建测试文件...</h4>";
    
    // 创建一些测试文件
    $test_files = [
        'test_document.txt' => '这是一个测试文档文件，用于验证系统功能。',
        'test_image.jpg' => '这是一个测试图片文件。',
        'test_pdf.pdf' => '这是一个测试PDF文件。',
        'sample_data.csv' => '姓名,年龄,职业\n张三,25,工程师\n李四,30,设计师',
        'readme.md' => '# 测试文件说明\n\n这些文件用于验证系统的各项功能。'
    ];
    
    $created_count = 0;
    $uploads_dir = __DIR__ . '/uploads';
    
    // 确保 uploads 目录存在
    if (!is_dir($uploads_dir)) {
        mkdir($uploads_dir, 0777, true);
    }
    
    foreach ($test_files as $filename => $content) {
        $filepath = $uploads_dir . '/' . $filename;
        
        // 创建文件内容
        if (file_put_contents($filepath, $content)) {
            // 插入数据库记录
            $stmt = $conn->prepare("INSERT INTO files (filename, filepath, uploader, uploaded_at) VALUES (?, ?, ?, NOW())");
            $relative_path = 'uploads/' . $filename;
            $stmt->bind_param("ssi", $filename, $relative_path, $_SESSION['user']['id']);
            
            if ($stmt->execute()) {
                $created_count++;
                echo "<p>✅ 创建文件: {$filename}</p>";
            } else {
                echo "<p>❌ 数据库插入失败: {$filename}</p>";
            }
            $stmt->close();
        } else {
            echo "<p>❌ 文件创建失败: {$filename}</p>";
        }
    }
    
    echo "<h4>🎉 测试文件创建完成！</h4>";
    echo "<p>成功创建了 <strong>{$created_count}</strong> 个测试文件</p>";
    echo "<p><a href='all_files.php'>查看文件列表</a></p>";
    
    // 3秒后自动跳转
    echo "<script>setTimeout(() => location.href='all_files.php', 3000);</script>";
}

// 处理检查系统状态的请求
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_system'])) {
    echo "<h4>🔍 系统状态检查</h4>";
    
    // 检查数据库连接
    echo "<p>✅ 数据库连接: 正常</p>";
    
    // 检查 uploads 目录
    $uploads_dir = __DIR__ . '/uploads';
    if (is_dir($uploads_dir)) {
        echo "<p>✅ uploads 目录: 存在</p>";
        echo "<p>📁 目录路径: {$uploads_dir}</p>";
        
        // 检查目录权限
        if (is_writable($uploads_dir)) {
            echo "<p>✅ 目录权限: 可写</p>";
        } else {
            echo "<p>❌ 目录权限: 不可写</p>";
        }
        
        // 统计文件数量
        $files = scandir($uploads_dir);
        $file_count = count($files) - 2; // 减去 . 和 ..
        echo "<p>📊 物理文件数量: {$file_count}</p>";
    } else {
        echo "<p>❌ uploads 目录: 不存在</p>";
    }
    
    // 检查数据库表
    $tables = ['files', 'users', 'groups', 'folders'];
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '{$table}'");
        if ($result && $result->num_rows > 0) {
            echo "<p>✅ 数据表 {$table}: 存在</p>";
        } else {
            echo "<p>❌ 数据表 {$table}: 不存在</p>";
        }
    }
    
    // 检查用户权限
    echo "<p>👤 当前用户: {$_SESSION['user']['username']}</p>";
    echo "<p>🔑 用户角色: {$_SESSION['user']['role']}</p>";
    echo "<p>🆔 用户ID: {$_SESSION['user']['id']}</p>";
}

// 处理前往文件列表的请求
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['go_to_all_files'])) {
    header("Location: all_files.php");
    exit;
}

// 显示当前文件列表
echo "<h3>📋 当前文件列表</h3>";
$sql = "
    SELECT f.id, f.filename, f.filepath, f.uploaded_at, f.uploader,
           u.username AS uploader_name
    FROM files AS f 
    LEFT JOIN users AS u ON f.uploader = u.id 
    WHERE f.folder_id IS NULL AND f.group_id IS NULL
    ORDER BY f.uploaded_at DESC
    LIMIT 10
";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>文件名</th><th>文件路径</th><th>上传者</th><th>上传时间</th><th>文件存在</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        $file_exists = file_exists($row['filepath']) ? '✅' : '❌';
        
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['filename']}</td>";
        echo "<td>{$row['filepath']}</td>";
        echo "<td>{$row['uploader_name']}</td>";
        echo "<td>{$row['uploaded_at']}</td>";
        echo "<td>{$file_exists}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    if ($current_count > 10) {
        echo "<p>... 还有 " . ($current_count - 10) . " 个文件</p>";
    }
} else {
    echo "<p>📭 当前没有文件</p>";
}

// 显示快速操作
echo "<h3>⚡ 快速操作</h3>";
echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0;'>";

echo "<div style='background: #e8f5e8; padding: 20px; border-radius: 10px; text-align: center;'>";
echo "<h4>🔧 修复工具</h4>";
echo "<p>诊断和修复文件问题</p>";
echo "<a href='fix_file_delete_issues.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>前往修复</a>";
echo "</div>";

echo "<div style='background: #fff3cd; padding: 20px; border-radius: 10px; text-align: center;'>";
echo "<h4>🧪 测试工具</h4>";
echo "<p>测试删除功能</p>";
echo "<a href='test_delete_function.php' style='background: #ffc107; color: #212529; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>前往测试</a>";
echo "</div>";

echo "<div style='background: #d1ecf1; padding: 20px; border-radius: 10px; text-align: center;'>";
echo "<h4>📋 文件管理</h4>";
echo "<p>管理所有文件</p>";
echo "<a href='all_files.php' style='background: #17a2b8; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>前往管理</a>";
echo "</div>";

echo "</div>";

// 显示系统信息
echo "<h3>💻 系统信息</h3>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
echo "<ul>";
echo "<li><strong>PHP 版本:</strong> " . phpversion() . "</li>";
echo "<li><strong>服务器时间:</strong> " . date('Y-m-d H:i:s') . "</li>";
echo "<li><strong>当前目录:</strong> " . __DIR__ . "</li>";
echo "<li><strong>脚本路径:</strong> " . $_SERVER['SCRIPT_NAME'] . "</li>";
echo "</ul>";
echo "</div>";

echo "<h3>📚 使用说明</h3>";
echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
echo "<ol>";
echo "<li><strong>创建测试文件:</strong>点击按钮创建一些测试文件，用于验证系统功能</li>";
echo "<li><strong>检查系统状态:</strong>验证数据库连接、目录权限等系统配置</li>";
echo "<li><strong>前往文件列表:</strong>直接跳转到文件管理页面</li>";
echo "<li><strong>使用修复工具:</strong>如果发现问题，使用修复工具来解决</li>";
echo "</ol>";
echo "</div>";

$conn->close();
?>
