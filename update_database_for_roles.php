<?php
/**
 * 数据库更新脚本 - 为新的角色系统添加必要字段
 */

require_once 'db.php';

echo "<h2>🔧 数据库更新脚本</h2>";

// 1. 检查并添加 teacher_edit_permission 字段到 users 表
echo "<h3>1. 检查 users 表结构...</h3>";

$check_field = $conn->query("SHOW COLUMNS FROM users LIKE 'teacher_edit_permission'");
if ($check_field->num_rows === 0) {
    echo "<p>❌ teacher_edit_permission 字段不存在，正在添加...</p>";
    
    $add_field = "ALTER TABLE users ADD COLUMN teacher_edit_permission BOOLEAN DEFAULT FALSE";
    if ($conn->query($add_field)) {
        echo "<p style='color: green;'>✅ teacher_edit_permission 字段添加成功！</p>";
    } else {
        echo "<p style='color: red;'>❌ 添加字段失败: " . $conn->error . "</p>";
    }
} else {
    echo "<p style='color: green;'>✅ teacher_edit_permission 字段已存在</p>";
}

// 2. 检查现有用户的角色，确保角色值有效
echo "<h3>2. 检查用户角色...</h3>";

$roles_check = $conn->query("SELECT DISTINCT role FROM users");
$valid_roles = ['admin', 'teacher', 'principal', 'user'];
$existing_roles = [];

while ($row = $roles_check->fetch_assoc()) {
    $existing_roles[] = $row['role'];
}

echo "<p>现有角色: " . implode(', ', $existing_roles) . "</p>";
echo "<p>有效角色: " . implode(', ', $valid_roles) . "</p>";

// 3. 为现有老师用户设置默认权限
echo "<h3>3. 设置现有老师用户的默认权限...</h3>";

$update_teachers = "UPDATE users SET teacher_edit_permission = FALSE WHERE role = 'teacher'";
if ($conn->query($update_teachers)) {
    $affected = $conn->affected_rows;
    echo "<p style='color: green;'>✅ 已更新 {$affected} 个老师用户的权限设置</p>";
} else {
    echo "<p style='color: red;'>❌ 更新老师权限失败: " . $conn->error . "</p>";
}

// 4. 显示当前数据库状态
echo "<h3>4. 当前数据库状态...</h3>";

$users_count = $conn->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
echo "<tr><th>角色</th><th>用户数量</th></tr>";
while ($row = $users_count->fetch_assoc()) {
    echo "<tr><td>{$row['role']}</td><td>{$row['count']}</td></tr>";
}
echo "</table>";

echo "<h3>✅ 数据库更新完成！</h3>";
echo "<p><a href='all_users.php'>返回用户管理</a></p>";
?>
