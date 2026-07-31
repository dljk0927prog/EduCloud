<?php
/**
 * 测试创建老师功能的脚本
 */

require_once 'db.php';
include_once 'languages.php';

echo "<h2>🧪 测试创建老师功能</h2>";

// 检查数据库结构
echo "<h3>1. 检查数据库结构...</h3>";

$check_field = $conn->query("SHOW COLUMNS FROM users LIKE 'teacher_edit_permission'");
if ($check_field->num_rows > 0) {
    echo "<p style='color: green;'>✅ teacher_edit_permission 字段存在</p>";
} else {
    echo "<p style='color: red;'>❌ teacher_edit_permission 字段不存在</p>";
}

// 显示现有老师用户
echo "<h3>2. 现有老师用户...</h3>";

$teachers_query = "SELECT id, username, email, teacher_edit_permission FROM users WHERE role = 'teacher' ORDER BY id";
$teachers_result = $conn->query($teachers_query);

if ($teachers_result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0; width: 100%;'>";
    echo "<tr><th>ID</th><th>用户名</th><th>邮箱</th><th>修改权限</th></tr>";
    
    while ($teacher = $teachers_result->fetch_assoc()) {
        $permission_status = $teacher['teacher_edit_permission'] ? '✅ 已授予' : '❌ 未授予';
        echo "<tr>";
        echo "<td>{$teacher['id']}</td>";
        echo "<td>{$teacher['username']}</td>";
        echo "<td>{$teacher['email']}</td>";
        echo "<td>{$permission_status}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: orange;'>⚠️ 目前没有老师用户</p>";
}

// 测试创建老师功能
echo "<h3>3. 测试创建老师功能...</h3>";

echo "<p>请使用以下方式测试：</p>";
echo "<ol>";
echo "<li>在用户管理页面点击 <strong>👨‍🏫 创建老师</strong> 按钮</li>";
echo "<li>填写老师信息（用户名、密码、邮箱）</li>";
echo "<li>选择是否默认授予修改权限</li>";
echo "<li>点击创建按钮</li>";
echo "</ol>";

// 提供测试链接
echo "<h3>4. 测试链接...</h3>";
echo "<p><a href='all_users.php' target='_blank'>👥 用户管理页面</a></p>";
echo "<p><a href='test_new_roles.php' target='_blank'>🧪 角色系统测试</a></p>";

echo "<h3>✅ 测试说明完成！</h3>";
echo "<p>请访问用户管理页面测试创建老师功能。</p>";
?>
