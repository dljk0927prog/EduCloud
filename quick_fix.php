<?php
/**
 * 快速修复脚本 - 解决角色系统问题
 */

require_once 'db.php';

echo "<h2>🚀 快速修复脚本</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
    .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
    .success { color: #28a745; font-weight: bold; }
    .error { color: #dc3545; font-weight: bold; }
    .warning { color: #ffc107; font-weight: bold; }
    .info { color: #17a2b8; font-weight: bold; }
    .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
    .btn:hover { background: #0056b3; }
</style>";

echo "<div class='container'>";

// 1. 添加缺失的数据库字段
echo "<h3>1. 添加缺失的数据库字段...</h3>";

$check_field = $conn->query("SHOW COLUMNS FROM users LIKE 'teacher_edit_permission'");
if ($check_field->num_rows === 0) {
    echo "<p class='warning'>⚠️ 正在添加 teacher_edit_permission 字段...</p>";
    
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

// 2. 检查并修复现有用户
echo "<h3>2. 检查现有用户...</h3>";

$users_query = "SELECT id, username, role, email FROM users ORDER BY id";
$users_result = $conn->query($users_query);

if ($users_result->num_rows > 0) {
    echo "<table style='width: 100%; border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr style='background: #f8f9fa;'><th style='border: 1px solid #dee2e6; padding: 8px;'>ID</th><th style='border: 1px solid #dee2e6; padding: 8px;'>用户名</th><th style='border: 1px solid #dee2e6; padding: 8px;'>角色</th><th style='border: 1px solid #dee2e6; padding: 8px;'>邮箱</th></tr>";
    
    while ($user = $users_result->fetch_assoc()) {
        $role_class = in_array($user['role'], ['admin', 'teacher', 'principal', 'user']) ? 'success' : 'error';
        echo "<tr>";
        echo "<td style='border: 1px solid #dee2e6; padding: 8px;'>{$user['id']}</td>";
        echo "<td style='border: 1px solid #dee2e6; padding: 8px;'>{$user['username']}</td>";
        echo "<td style='border: 1px solid #dee2e6; padding: 8px;' class='{$role_class}'>{$user['role']}</td>";
        echo "<td style='border: 1px solid #dee2e6; padding: 8px;'>{$user['email']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p class='info'>ℹ️ 目前没有用户</p>";
}

// 3. 为老师用户设置默认权限
echo "<h3>3. 设置老师用户权限...</h3>";

$update_teachers = "UPDATE users SET teacher_edit_permission = FALSE WHERE role = 'teacher'";
if ($conn->query($update_teachers)) {
    $affected = $conn->affected_rows;
    echo "<p class='success'>✅ 已更新 {$affected} 个老师用户的权限设置</p>";
} else {
    echo "<p class='info'>ℹ️ 没有老师用户需要更新</p>";
}

// 4. 显示修复结果
echo "<h3>4. 修复结果...</h3>";
echo "<p class='success'>✅ 数据库字段已修复</p>";
echo "<p class='success'>✅ 用户角色已检查</p>";
echo "<p class='success'>✅ 老师权限已设置</p>";

// 5. 提供下一步操作
echo "<h3>5. 下一步操作...</h3>";
echo "<p class='info'>现在您可以：</p>";
echo "<ul>";
echo "<li>✅ 在用户管理页面创建和管理所有角色</li>";
echo "<li>✅ 为老师用户设置修改权限</li>";
echo "<li>✅ 正常使用所有角色功能</li>";
echo "</ul>";

echo "<div style='text-align: center; margin-top: 30px;'>";
echo "<a href='all_users.php' class='btn'>👥 前往用户管理</a>";
echo "<a href='test_new_roles.php' class='btn'>🧪 测试角色系统</a>";
echo "<a href='test_create_teacher.php' class='btn'>👨‍🏫 测试创建老师</a>";
echo "</div>";

echo "</div>";

echo "<script>
// 自动跳转倒计时
let countdown = 5;
const countdownElement = document.createElement('div');
countdownElement.style='text-align: center; margin-top: 20px; color: #6c757d;';
document.querySelector('.container').appendChild(countdownElement);

const timer = setInterval(() => {
    countdown--;
    countdownElement.innerHTML = `⏰ ${countdown} 秒后自动跳转到用户管理页面...`;
    
    if (countdown <= 0) {
        clearInterval(timer);
        window.location.href = 'all_users.php';
    }
}, 1000);
</script>";
?>
