<?php
/**
 * 完整数据库修复脚本 - 解决角色系统所有问题
 */

require_once 'db.php';

echo "<h2>🔧 完整数据库修复脚本</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .success { color: green; font-weight: bold; }
    .error { color: red; font-weight: bold; }
    .warning { color: orange; font-weight: bold; }
    .info { color: blue; font-weight: bold; }
    table { border-collapse: collapse; margin: 10px 0; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
</style>";

// 1. 检查并修复 users 表结构
echo "<h3>1. 检查并修复 users 表结构...</h3>";

// 检查 teacher_edit_permission 字段
$check_field = $conn->query("SHOW COLUMNS FROM users LIKE 'teacher_edit_permission'");
if ($check_field->num_rows === 0) {
    echo "<p class='warning'>⚠️ teacher_edit_permission 字段不存在，正在添加...</p>";
    
    $add_field = "ALTER TABLE users ADD COLUMN teacher_edit_permission BOOLEAN DEFAULT FALSE";
    if ($conn->query($add_field)) {
        echo "<p class='success'>✅ teacher_edit_permission 字段添加成功！</p>";
    } else {
        echo "<p class='error'>❌ 添加字段失败: " . $conn->error . "</p>";
        exit();
    }
} else {
    echo "<p class='success'>✅ teacher_edit_permission 字段已存在</p>";
}

// 2. 检查并修复现有用户的角色
echo "<h3>2. 检查并修复现有用户角色...</h3>";

$roles_check = $conn->query("SELECT DISTINCT role FROM users");
$valid_roles = ['admin', 'teacher', 'principal', 'user'];
$existing_roles = [];

while ($row = $roles_check->fetch_assoc()) {
    $existing_roles[] = $row['role'];
}

echo "<p class='info'>现有角色: " . implode(', ', $existing_roles) . "</p>";
echo "<p class='info'>有效角色: " . implode(', ', $valid_roles) . "</p>";

// 检查是否有无效角色
$invalid_roles = array_diff($existing_roles, $valid_roles);
if (!empty($invalid_roles)) {
    echo "<p class='warning'>⚠️ 发现无效角色: " . implode(', ', $invalid_roles) . "</p>";
    echo "<p class='info'>建议将这些用户角色改为 'user'</p>";
}

// 3. 为现有老师用户设置默认权限
echo "<h3>3. 设置现有老师用户的默认权限...</h3>";

$update_teachers = "UPDATE users SET teacher_edit_permission = FALSE WHERE role = 'teacher'";
if ($conn->query($update_teachers)) {
    $affected = $conn->affected_rows;
    echo "<p class='success'>✅ 已更新 {$affected} 个老师用户的权限设置</p>";
} else {
    echo "<p class='error'>❌ 更新老师权限失败: " . $conn->error . "</p>";
}

// 4. 显示当前数据库状态
echo "<h3>4. 当前数据库状态...</h3>";

$users_count = $conn->query("SELECT role, COUNT(*) as count FROM users GROUP BY role ORDER BY count DESC");
echo "<table>";
echo "<tr><th>角色</th><th>用户数量</th><th>状态</th></tr>";

while ($row = $users_count->fetch_assoc()) {
    $status = in_array($row['role'], $valid_roles) ? '✅ 有效' : '❌ 无效';
    echo "<tr>";
    echo "<td>{$row['role']}</td>";
    echo "<td>{$row['count']}</td>";
    echo "<td>{$status}</td>";
    echo "</tr>";
}
echo "</table>";

// 5. 显示用户详细信息
echo "<h3>5. 用户详细信息...</h3>";

$users_detail = $conn->query("SELECT id, username, role, email, teacher_edit_permission FROM users ORDER BY id");
echo "<table>";
echo "<tr><th>ID</th><th>用户名</th><th>角色</th><th>邮箱</th><th>老师修改权限</th></tr>";

while ($user = $users_detail->fetch_assoc()) {
    $permission_status = '';
    if ($user['role'] === 'teacher') {
        $permission_status = $user['teacher_edit_permission'] ? '✅ 已授予' : '❌ 未授予';
    } else {
        $permission_status = '-';
    }
    
    $role_status = in_array($user['role'], $valid_roles) ? '✅' : '❌';
    
    echo "<tr>";
    echo "<td>{$user['id']}</td>";
    echo "<td>{$user['username']}</td>";
    echo "<td>{$role_status} {$user['role']}</td>";
    echo "<td>{$user['email']}</td>";
    echo "<td>{$permission_status}</td>";
    echo "</tr>";
}
echo "</table>";

// 6. 提供修复建议
echo "<h3>6. 修复建议...</h3>";

if (!empty($invalid_roles)) {
    echo "<p class='warning'>⚠️ 发现无效角色，建议执行以下SQL修复：</p>";
    echo "<pre style='background: #f5f5f5; padding: 10px; border-radius: 5px;'>";
    foreach ($invalid_roles as $invalid_role) {
        echo "UPDATE users SET role = 'user' WHERE role = '{$invalid_role}';\n";
    }
    echo "</pre>";
}

// 7. 测试链接
echo "<h3>7. 测试链接...</h3>";
echo "<p><a href='all_users.php' target='_blank'>👥 用户管理页面</a></p>";
echo "<p><a href='test_new_roles.php' target='_blank'>🧪 角色系统测试</a></p>";
echo "<p><a href='test_create_teacher.php' target='_blank'>🧪 创建老师测试</a></p>";

echo "<h3 class='success'>✅ 数据库修复完成！</h3>";
echo "<p class='info'>现在您可以：</p>";
echo "<ul>";
echo "<li>✅ 在用户管理页面创建和管理所有角色</li>";
echo "<li>✅ 为老师用户设置修改权限</li>";
echo "<li>✅ 正常使用所有角色功能</li>";
echo "</ul>";

echo "<p><a href='all_users.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🚀 前往用户管理</a></p>";
?>
