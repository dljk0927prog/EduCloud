<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    die("请先以管理员身份登录");
}

echo "<h2>🔧 修复文件删除问题</h2>";

// 处理修复请求
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['fix_all'])) {
        echo "<h3>🔄 开始全面修复...</h3>";
        
        // 1. 清理无效记录
        echo "<h4>步骤 1: 清理无效记录</h4>";
        $stmt = $conn->prepare("SELECT id, filepath FROM files WHERE folder_id IS NULL AND group_id IS NULL");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $cleaned = 0;
        while ($row = $result->fetch_assoc()) {
            if (!file_exists($row['filepath'])) {
                $delete_stmt = $conn->prepare("DELETE FROM files WHERE id = ?");
                $delete_stmt->bind_param("i", $row['id']);
                if ($delete_stmt->execute()) {
                    $cleaned++;
                }
                $delete_stmt->close();
            }
        }
        $stmt->close();
        echo "<p>✅ 已清理 {$cleaned} 个无效记录</p>";
        
        // 2. 修复路径格式
        echo "<h4>步骤 2: 修复路径格式</h4>";
        $stmt = $conn->prepare("SELECT id, filepath FROM files WHERE folder_id IS NULL AND group_id IS NULL");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $fixed = 0;
        while ($row = $result->fetch_assoc()) {
            $filepath = $row['filepath'];
            
            // 检查路径格式
            if (strpos($filepath, 'uploads/') !== 0 && strpos($filepath, '/uploads/') === false) {
                // 尝试修复路径
                $basename = basename($filepath);
                $new_path = 'uploads/' . $basename;
                
                // 检查新路径是否存在
                if (file_exists($new_path)) {
                    $update_stmt = $conn->prepare("UPDATE files SET filepath = ? WHERE id = ?");
                    $update_stmt->bind_param("si", $new_path, $row['id']);
                    if ($update_stmt->execute()) {
                        $fixed++;
                    }
                    $update_stmt->close();
                }
            }
        }
        $stmt->close();
        echo "<p>✅ 已修复 {$fixed} 个路径格式</p>";
        
        // 3. 检查 v2- 开头的文件
        echo "<h4>步骤 3: 检查 v2- 文件</h4>";
        $stmt = $conn->prepare("SELECT id, filename, filepath FROM files WHERE filename LIKE 'v2-%' AND folder_id IS NULL AND group_id IS NULL");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $v2_count = $result->num_rows;
        echo "<p>📊 发现 {$v2_count} 个 v2- 开头的文件</p>";
        
        if ($v2_count > 0) {
            echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
            echo "<tr><th>ID</th><th>文件名</th><th>文件路径</th><th>文件存在</th><th>状态</th></tr>";
            
            while ($row = $result->fetch_assoc()) {
                $file_exists = file_exists($row['filepath']) ? '✅' : '❌';
                $status = $file_exists === '✅' ? '正常' : '需要修复';
                
                echo "<tr>";
                echo "<td>{$row['id']}</td>";
                echo "<td>{$row['filename']}</td>";
                echo "<td>{$row['filepath']}</td>";
                echo "<td>{$file_exists}</td>";
                echo "<td>{$status}</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        
        $stmt->close();
        
        echo "<h4>✅ 修复完成！</h4>";
        echo "<p><a href='all_files.php'>返回文件列表</a></p>";
        echo "<script>setTimeout(() => location.reload(), 3000);</script>";
        exit;
    }
}

// 显示当前状态
echo "<h3>📊 当前状态</h3>";

// 统计各种问题
$sql = "SELECT COUNT(*) as total FROM files WHERE folder_id IS NULL AND group_id IS NULL";
$result = $conn->query($sql);
$total_files = $result->fetch_assoc()['total'];

$sql = "SELECT COUNT(*) as v2_count FROM files WHERE filename LIKE 'v2-%' AND folder_id IS NULL AND group_id IS NULL";
$result = $conn->query($sql);
$v2_count = $result->fetch_assoc()['v2_count'];

$sql = "SELECT COUNT(*) as missing_count FROM files f WHERE f.folder_id IS NULL AND f.group_id IS NULL AND NOT EXISTS (SELECT 1 FROM files WHERE filepath = f.filepath AND file_exists(f.filepath))";
$result = $conn->query($sql);
$missing_count = $result->fetch_assoc()['missing_count'];

echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 20px 0;'>";
echo "<div style='background: #e3f2fd; padding: 20px; border-radius: 10px; text-align: center;'>";
echo "<h4>📁 总文件数</h4>";
echo "<p style='font-size: 24px; font-weight: bold; color: #1976d2;'>{$total_files}</p>";
echo "</div>";

echo "<div style='background: #fff3e0; padding: 20px; border-radius: 10px; text-align: center;'>";
echo "<h4>⚠️ v2- 文件</h4>";
echo "<p style='font-size: 24px; font-weight: bold; color: #f57c00;'>{$v2_count}</p>";
echo "</div>";

echo "<div style='background: #ffebee; padding: 20px; border-radius: 10px; text-align: center;'>";
echo "<h4>❌ 缺失文件</h4>";
echo "<p style='font-size: 24px; font-weight: bold; color: #d32f2f;'>{$missing_count}</p>";
echo "</div>";
echo "</div>";

// 显示修复选项
echo "<h3>🛠️ 修复选项</h3>";
echo "<form method='post' style='margin: 20px 0;'>";
echo "<button type='submit' name='fix_all' style='background: #4caf50; color: white; padding: 15px 30px; border: none; border-radius: 8px; font-size: 16px; cursor: pointer;'>🔧 一键修复所有问题</button>";
echo "</form>";

echo "<div style='background: #f5f5f5; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
echo "<h4>📋 修复说明</h4>";
echo "<ul>";
echo "<li><strong>清理无效记录：</strong>删除数据库中指向不存在文件的记录</li>";
echo "<li><strong>修复路径格式：</strong>确保所有文件路径格式正确</li>";
echo "<li><strong>检查 v2- 文件：</strong>分析以 'v2-' 开头的文件名</li>";
echo "<li><strong>验证文件完整性：</strong>确保数据库记录与实际文件一致</li>";
echo "</ul>";
echo "</div>";

// 显示一些示例问题文件
echo "<h3>🔍 问题文件示例</h3>";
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
    echo "<tr><th>ID</th><th>文件名</th><th>文件路径</th><th>上传者</th><th>上传时间</th><th>文件存在</th><th>路径格式</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        $file_exists = file_exists($row['filepath']) ? '✅' : '❌';
        $path_format = (strpos($row['filepath'], 'uploads/') === 0) ? '✅' : '❌';
        $is_v2 = (strpos($row['filename'], 'v2-') === 0) ? '🔍' : '';
        
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$is_v2} {$row['filename']}</td>";
        echo "<td>{$row['filepath']}</td>";
        echo "<td>{$row['uploader_name']}</td>";
        echo "<td>{$row['uploaded_at']}</td>";
        echo "<td>{$file_exists}</td>";
        echo "<td>{$path_format}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

echo "<h3>📚 问题分析</h3>";
echo "<div style='background: #fff8e1; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
echo "<h4>🔍 为什么会出现这些问题？</h4>";
echo "<ol>";
echo "<li><strong>文件路径不一致：</strong>不同上传方式可能使用不同的路径格式</li>";
echo "<li><strong>文件被手动删除：</strong>文件系统中的文件被删除但数据库记录未更新</li>";
echo "<li><strong>v2- 文件命名：</strong>可能是某种系统生成的临时文件或版本控制文件</li>";
echo "<li><strong>路径格式错误：</strong>相对路径和绝对路径混用导致的问题</li>";
echo "</ol>";
echo "</div>";

echo "<h3>💡 预防措施</h3>";
echo "<div style='background: #e8f5e8; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
echo "<ul>";
echo "<li><strong>统一路径格式：</strong>所有文件路径都使用相对路径，以 'uploads/' 开头</li>";
echo "<li><strong>定期清理：</strong>定期运行此脚本检查和清理无效记录</li>";
echo "<li><strong>文件验证：</strong>上传文件后验证文件是否成功保存</li>";
echo "<li><strong>备份策略：</strong>重要文件定期备份，避免意外丢失</li>";
echo "</ul>";
echo "</div>";

$conn->close();
?>
