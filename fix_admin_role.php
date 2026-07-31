<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user'])) {
    die("请先登录");
}

$user_id = $_SESSION['user']['id'];
$user_role = $_SESSION['user']['role'] ?? '';

echo "<h2>🔧 修复管理员角色问题</h2>";
echo "<p>当前用户: {$_SESSION['user']['username']} (ID: {$user_id})</p>";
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
        
        // 提供修复选项
        if (isset($_POST['fix_session'])) {
            // 修复会话中的角色
            $_SESSION['user']['role'] = $db_role;
            echo "<p style='color: green;'>✅ 已修复会话中的角色为: {$db_role}</p>";
            echo "<script>setTimeout(() => location.reload(), 2000);</script>";
        } elseif (isset($_POST['fix_database'])) {
            // 修复数据库中的角色
            $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->bind_param("si", $user_role, $user_id);
            if ($stmt->execute()) {
                echo "<p style='color: green;'>✅ 已修复数据库中的角色为: {$user_role}</p>";
                echo "<script>setTimeout(() => location.reload(), 2000);</script>";
            } else {
                echo "<p style='color: red;'>❌ 修复数据库失败: " . $stmt->error . "</p>";
            }
        } else {
            echo "<form method='post' style='margin: 20px 0;'>";
            echo "<button type='submit' name='fix_session' style='background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px; margin-right: 10px;'>修复会话角色</button>";
            echo "<button type='submit' name='fix_database' style='background: #dc3545; color: white; padding: 10px 20px; border: none; border-radius: 5px;'>修复数据库角色</button>";
            echo "</form>";
        }
    } else {
        echo "<p style='color: green;'>✅ 角色匹配</p>";
    }
} else {
    echo "<p>❌ 无法获取数据库中的用户信息</p>";
}

// 检查所有用户角色
echo "<h3>👥 所有用户角色检查</h3>";
$sql = "SELECT id, username, role FROM users ORDER BY role, username";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>用户名</th><th>角色</th><th>状态</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        $status = '';
        if ($row['id'] == $user_id) {
            $status = '👤 当前用户';
        } elseif ($row['role'] === 'admin') {
            $status = '🔑 管理员';
        } elseif ($row['role'] === 'teacher') {
            $status = '👨‍🏫 教师';
        } elseif ($row['role'] === 'principal') {
            $status = '🎓 校长';
        } else {
            $status = '👤 普通用户';
        }
        
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['username']}</td>";
        echo "<td>{$row['role']}</td>";
        echo "<td>{$status}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>❌ 没有找到用户</p>";
}

// 检查文件夹数据
echo "<h3>📁 文件夹数据检查</h3>";
$sql = "SELECT COUNT(*) as total FROM folders";
$result = $conn->query($sql);

if ($result) {
    $total = $result->fetch_assoc()['total'];
    echo "<p>📊 总文件夹数: {$total}</p>";
    
    if ($total > 0) {
        // 显示前5个文件夹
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
            LIMIT 5
        ";
        
        $result = $conn->query($sql);
        if ($result && $result->num_rows > 0) {
            echo "<h4>前5个文件夹:</h4>";
            echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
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
        }
    }
} else {
    echo "<p>❌ 查询失败: " . $conn->error . "</p>";
}

// 提供测试链接
echo "<h3>🧪 测试工具</h3>";
echo "<div style='display: flex; gap: 10px; margin: 20px 0;'>";
echo "<a href='test_admin_access.php' style='background: #17a2b8; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>测试管理员权限</a>";
echo "<a href='debug_folders_query.php' style='background: #6f42c1; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>调试文件夹查询</a>";
echo "<a href='all_folders.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>返回文件夹列表</a>";
echo "</div>";

$conn->close();
?>
