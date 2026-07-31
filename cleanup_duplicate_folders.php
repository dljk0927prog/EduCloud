<?php
/**
 * 清理重复的文件夹数据
 */

session_start();
include "db.php";

echo "<h2>🧹 清理重复文件夹数据</h2>";

// 检查用户登录状态
if (!isset($_SESSION['user'])) {
    echo "<p>❌ 用户未登录</p>";
    exit();
}

$user_id = $_SESSION['user']['id'];
$username = $_SESSION['user']['username'];
echo "<p>✅ 当前用户: {$username} (ID: {$user_id})</p>";

// 检查重复的文件夹名称
echo "<h3>🔍 检查重复文件夹</h3>";
$duplicate_check = $conn->query("
    SELECT folder_name, COUNT(*) as count, GROUP_CONCAT(id) as ids
    FROM folders 
    GROUP BY folder_name 
    HAVING COUNT(*) > 1
");

if ($duplicate_check->num_rows > 0) {
    echo "<p>⚠️ 发现重复的文件夹名称：</p>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>文件夹名称</th><th>重复次数</th><th>记录ID</th><th>操作</th></tr>";
    
    while ($row = $duplicate_check->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['folder_name']}</td>";
        echo "<td>{$row['count']}</td>";
        echo "<td>{$row['ids']}</td>";
        echo "<td>";
        
        if (isset($_GET['cleanup']) && $_GET['cleanup'] === '1') {
            // 执行清理
            $ids = explode(',', $row['ids']);
            $keep_id = array_shift($ids); // 保留第一个
            
            foreach ($ids as $id) {
                $delete_stmt = $conn->prepare("DELETE FROM folders WHERE id = ?");
                $delete_stmt->bind_param("i", $id);
                if ($delete_stmt->execute()) {
                    echo "✅ 已删除ID: {$id}<br>";
                } else {
                    echo "❌ 删除失败ID: {$id}<br>";
                }
            }
        } else {
            echo "<a href='?cleanup=1' class='btn' style='background: #ff6b6b; color: white; padding: 5px 10px; text-decoration: none; border-radius: 5px;'>清理重复</a>";
        }
        
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    if (!isset($_GET['cleanup'])) {
        echo "<p>💡 点击'清理重复'按钮来自动清理重复数据</p>";
    }
} else {
    echo "<p>✅ 没有发现重复的文件夹名称</p>";
}

// 检查特定文件夹名称
echo "<h3>🔍 检查特定文件夹</h3>";
$specific_check = $conn->query("SELECT * FROM folders WHERE folder_name = 'test1'");
if ($specific_check->num_rows > 0) {
    echo "<p>📁 找到名为 'test1' 的文件夹：</p>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>文件夹名称</th><th>创建者</th><th>创建时间</th><th>操作</th></tr>";
    
    while ($row = $specific_check->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['folder_name']}</td>";
        echo "<td>{$row['creator_username']}</td>";
        echo "<td>{$row['created_at']}</td>";
        echo "<td>";
        
        if (isset($_GET['delete_test1']) && $_GET['delete_test1'] === '1') {
            $delete_stmt = $conn->prepare("DELETE FROM folders WHERE id = ?");
            $delete_stmt->bind_param("i", $row['id']);
            if ($delete_stmt->execute()) {
                echo "✅ 已删除";
            } else {
                echo "❌ 删除失败";
            }
        } else {
            echo "<a href='?delete_test1=1' class='btn' style='background: #ff6b6b; color: white; padding: 5px 10px; text-decoration: none; border-radius: 5px;'>删除</a>";
        }
        
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    if (!isset($_GET['delete_test1'])) {
        echo "<p>💡 点击'删除'按钮来删除 'test1' 文件夹</p>";
    }
} else {
    echo "<p>✅ 没有找到名为 'test1' 的文件夹</p>";
}

// 显示所有文件夹
echo "<h3>📋 所有文件夹列表</h3>";
$all_folders = $conn->query("SELECT * FROM folders ORDER BY created_at DESC");
if ($all_folders->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>文件夹名称</th><th>创建者</th><th>创建时间</th></tr>";
    
    while ($row = $all_folders->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['folder_name']}</td>";
        echo "<td>{$row['creator_username']}</td>";
        echo "<td>{$row['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>📁 没有找到任何文件夹</p>";
}

echo "<h3>🔗 相关链接</h3>";
echo "<ul>";
echo "<li><a href='principal_dashboard.php'>返回校长仪表板</a></li>";
echo "<li><a href='debug_folder_creation.php'>重新诊断问题</a></li>";
echo "<li><a href='cleanup_duplicate_folders.php'>刷新此页面</a></li>";
echo "</ul>";

$conn->close();
?>
