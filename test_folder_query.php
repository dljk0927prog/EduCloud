<?php
session_start();
include 'db.php';

echo "<h2>🧪 测试文件夹查询</h2>";

if (!isset($_SESSION['user'])) {
    echo "<p>❌ 未登录</p>";
    exit;
}

$user_id = $_SESSION['user']['id'];
$user_role = $_SESSION['user']['role'] ?? '';

echo "<p>用户: {$_SESSION['user']['username']} (ID: {$user_id}, 角色: {$user_role})</p>";

// 测试1: 简单查询所有文件夹
echo "<h3>📁 测试1: 简单查询所有文件夹</h3>";
$sql1 = "SELECT COUNT(*) as total FROM folders";
$result1 = $conn->query($sql1);

if ($result1) {
    $total1 = $result1->fetch_assoc()['total'];
    echo "<p>✅ 简单查询成功: 找到 {$total1} 个文件夹</p>";
} else {
    echo "<p>❌ 简单查询失败: " . $conn->error . "</p>";
}

// 测试2: 显示前5个文件夹
echo "<h3>📁 测试2: 显示前5个文件夹</h3>";
$sql2 = "SELECT id, folder_name, creator_id, created_at FROM folders ORDER BY created_at DESC LIMIT 5";
$result2 = $conn->query($sql2);

if ($result2 && $result2->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>文件夹名</th><th>创建者ID</th><th>创建时间</th></tr>";
    
    while ($row = $result2->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['folder_name']}</td>";
        echo "<td>{$row['creator_id']}</td>";
        echo "<td>{$row['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>❌ 没有找到文件夹或查询失败</p>";
}

// 测试3: 检查用户表
echo "<h3>👥 测试3: 检查用户表</h3>";
$sql3 = "SELECT id, username, role FROM users ORDER BY id LIMIT 5";
$result3 = $conn->query($sql3);

if ($result3 && $result3->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>用户名</th><th>角色</th></tr>";
    
    while ($row = $result3->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['username']}</td>";
        echo "<td>{$row['role']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>❌ 没有找到用户或查询失败</p>";
}

// 测试4: 检查是否有无效的 creator_id
echo "<h3>🔍 测试4: 检查无效的 creator_id</h3>";
$sql4 = "
    SELECT f.id, f.folder_name, f.creator_id, u.username 
    FROM folders f 
    LEFT JOIN users u ON f.creator_id = u.id 
    WHERE u.id IS NULL
    LIMIT 5
";
$result4 = $conn->query($sql4);

if ($result4 && $result4->num_rows > 0) {
    echo "<p>⚠️ 发现 {$result4->num_rows} 个文件夹的创建者ID无效:</p>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
    echo "<tr><th>文件夹ID</th><th>文件夹名</th><th>无效的创建者ID</th></tr>";
    
    while ($row = $result4->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['folder_name']}</td>";
        echo "<td>{$row['creator_id']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>✅ 所有文件夹的创建者ID都有效</p>";
}

// 测试5: 使用 LEFT JOIN 查询
echo "<h3>🔗 测试5: 使用 LEFT JOIN 查询</h3>";
$sql5 = "
    SELECT 
        f.id,
        f.folder_name,
        f.creator_id,
        COALESCE(u.username, '未知用户') as username,
        COALESCE(u.role, 'unknown') as creator_role
    FROM folders f
    LEFT JOIN users u ON f.creator_id = u.id
    ORDER BY f.created_at DESC
    LIMIT 5
";
$result5 = $conn->query($sql5);

if ($result5 && $result5->num_rows > 0) {
    echo "<p>✅ LEFT JOIN 查询成功: 找到 {$result5->num_rows} 个文件夹</p>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>文件夹名</th><th>创建者ID</th><th>创建者</th><th>创建者角色</th></tr>";
    
    while ($row = $result5->fetch_assoc()) {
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
    echo "<p>❌ LEFT JOIN 查询失败: " . $conn->error . "</p>";
}

echo "<p><a href='all_folders.php'>返回文件夹列表</a></p>";

$conn->close();
?>
