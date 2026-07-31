<?php
session_start();
include 'db.php';

echo "<h2>🧪 测试管理员访问权限</h2>";

if (!isset($_SESSION['user'])) {
    echo "<p>❌ 未登录</p>";
    exit;
}

$user_id = $_SESSION['user']['id'];
$user_role = $_SESSION['user']['role'] ?? '';

echo "<h3>👤 用户信息</h3>";
echo "<p>用户ID: {$user_id}</p>";
echo "<p>用户名: {$_SESSION['user']['username']}</p>";
echo "<p>会话中的角色: {$user_role}</p>";

// 检查数据库中的用户角色
$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    $db_role = $result->fetch_assoc()['role'];
    echo "<p>数据库中的角色: {$db_role}</p>";
    
    if ($db_role !== $user_role) {
        echo "<p style='color: red;'>⚠️ 角色不匹配！</p>";
    } else {
        echo "<p style='color: green;'>✅ 角色匹配</p>";
    }
} else {
    echo "<p>❌ 无法获取数据库中的用户信息</p>";
}

// 测试角色判断
echo "<h3>🔍 角色判断测试</h3>";
echo "<p>user_role === 'admin': " . ($user_role === 'admin' ? 'true' : 'false') . "</p>";
echo "<p>user_role == 'admin': " . ($user_role == 'admin' ? 'true' : 'false') . "</p>";
echo "<p>strtolower(user_role) === 'admin': " . (strtolower($user_role) === 'admin' ? 'true' : 'false') . "</p>";

// 测试文件夹查询
echo "<h3>📁 文件夹查询测试</h3>";

if ($user_role === 'admin') {
    echo "<p>✅ 当前用户是管理员</p>";
    
    // 查询所有文件夹
    $sql = "SELECT COUNT(*) as total FROM folders";
    $result = $conn->query($sql);
    
    if ($result) {
        $total = $result->fetch_assoc()['total'];
        echo "<p>📊 数据库中总文件夹数: {$total}</p>";
        
        // 显示所有文件夹
        $sql = "
            SELECT 
                f.id,
                f.folder_name,
                f.creator_id,
                u.username,
                u.role as creator_role
            FROM folders f
            JOIN users u ON f.creator_id = u.id
            ORDER BY f.created_at DESC
            LIMIT 10
        ";
        
        $result = $conn->query($sql);
        if ($result && $result->num_rows > 0) {
            echo "<h4>前10个文件夹:</h4>";
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>ID</th><th>文件夹名</th><th>创建者ID</th><th>创建者</th><th>创建者角色</th></tr>";
            
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>{$row['id']}</td>";
                echo "<td>{$row['folder_name']}</td>";
                echo "<td>{$row['creator_id']}</td>";
                echo "<td>{$row['username']}</td>";
                echo "<td>{$row['creator_role']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p>❌ 没有找到文件夹</p>";
        }
    } else {
        echo "<p>❌ 查询失败: " . $conn->error . "</p>";
    }
    
} else {
    echo "<p>❌ 当前用户不是管理员</p>";
    echo "<p>当前角色: {$user_role}</p>";
}

// 提供修复建议
echo "<h3>🔧 修复建议</h3>";
echo "<ol>";
echo "<li><strong>检查登录脚本：</strong>确保登录时正确设置了用户角色</li>";
echo "<li><strong>检查数据库：</strong>确保用户表中的角色字段正确</li>";
echo "<li><strong>检查会话：</strong>确保会话变量正确保存</li>";
echo "<li><strong>检查角色字段：</strong>确保角色字段的值是 'admin' 而不是其他值</li>";
echo "</ol>";

echo "<p><a href='all_folders.php'>返回文件夹列表</a> | <a href='debug_folders_query.php'>详细调试</a></p>";

$conn->close();
?>
