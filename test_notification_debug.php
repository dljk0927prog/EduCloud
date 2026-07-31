<?php
/**
 * 调试通知系统问题的脚本
 */

require_once 'db.php';
require_once 'notification_system.php';

session_start();

if (!isset($_SESSION['user'])) {
    echo "请先登录";
    exit();
}

$user_id = $_SESSION['user']['id'];
$username = $_SESSION['user']['username'];

echo "<h2>🔍 通知系统调试</h2>";
echo "<p>当前用户: {$username} (ID: {$user_id})</p>";

// 检查通知表是否存在
echo "<h3>📋 数据库检查:</h3>";
$tableCheck = $conn->query("SHOW TABLES LIKE 'notifications'");
if ($tableCheck->num_rows > 0) {
    echo "✅ notifications 表存在<br>";
} else {
    echo "❌ notifications 表不存在<br>";
    exit();
}

// 检查通知表中的数据
echo "<h3>📊 通知数据检查:</h3>";
$notifications = $conn->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 10");
echo "总通知数: " . $notifications->num_rows . "<br>";

if ($notifications->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>用户ID</th><th>类型</th><th>标题</th><th>消息</th><th>相关ID</th><th>已读</th><th>创建时间</th></tr>";
    while ($row = $notifications->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['user_id']}</td>";
        echo "<td>{$row['type']}</td>";
        echo "<td>{$row['title']}</td>";
        echo "<td>{$row['message']}</td>";
        echo "<td>{$row['related_id']}</td>";
        echo "<td>" . ($row['is_read'] ? '是' : '否') . "</td>";
        echo "<td>{$row['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ 通知表中没有数据<br>";
}

// 检查当前用户的通知
echo "<h3>👤 当前用户通知检查:</h3>";
$userNotifications = $conn->query("SELECT * FROM notifications WHERE user_id = {$user_id} ORDER BY created_at DESC");
echo "当前用户通知数: " . $userNotifications->num_rows . "<br>";

if ($userNotifications->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>类型</th><th>标题</th><th>消息</th><th>相关ID</th><th>已读</th><th>创建时间</th></tr>";
    while ($row = $userNotifications->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['type']}</td>";
        echo "<td>{$row['title']}</td>";
        echo "<td>{$row['message']}</td>";
        echo "<td>{$row['related_id']}</td>";
        echo "<td>" . ($row['is_read'] ? '是' : '否') . "</td>";
        echo "<td>{$row['created_at']}</td>";
        echo "</tr>";
    }
        echo "</table>";
} else {
    echo "❌ 当前用户没有通知<br>";
}

// 检查通知系统函数
echo "<h3>🔧 通知系统函数测试:</h3>";

// 测试创建通知
echo "测试创建通知...<br>";
$testResult = $notificationSystem->createNotification(
    $user_id, 
    'system_message', 
    '测试通知', 
    '这是一个测试通知，用于验证通知系统是否正常工作'
);
if ($testResult) {
    echo "✅ 测试通知创建成功<br>";
} else {
    echo "❌ 测试通知创建失败<br>";
}

// 测试获取未读数量
$unreadCount = $notificationSystem->getUnreadCount($user_id);
echo "未读通知数量: {$unreadCount}<br>";

// 测试获取用户通知
$userNotifs = $notificationSystem->getUserNotifications($user_id, 5);
echo "用户通知数量: " . count($userNotifs) . "<br>";

// 检查快捷函数
echo "<h3>⚡ 快捷函数测试:</h3>";
$shortcutUnread = getUnreadNotificationCount($user_id);
echo "快捷函数未读数量: {$shortcutUnread}<br>";

$shortcutNotifs = getUserNotifications($user_id, 5);
echo "快捷函数通知数量: " . count($shortcutNotifs) . "<br>";

// 检查最近的邀请记录
echo "<h3>📨 最近邀请记录检查:</h3>";
$recentInvites = $conn->query("SELECT * FROM member_requests ORDER BY created_at DESC LIMIT 5");
echo "最近邀请记录数: " . $recentInvites->num_rows . "<br>";

if ($recentInvites->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>群组ID</th><th>用户ID</th><th>状态</th><th>消息</th><th>创建时间</th></tr>";
    while ($row = $recentInvites->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['group_id']}</td>";
        echo "<td>{$row['user_id']}</td>";
        echo "<td>{$row['status']}</td>";
        echo "<td>{$row['request_message']}</td>";
        echo "<td>{$row['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ 没有找到邀请记录<br>";
}

// 清理测试通知
$conn->query("DELETE FROM notifications WHERE title = '测试通知' AND user_id = {$user_id}");

echo "<h3>🔍 问题诊断:</h3>";
echo "<div style='background: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #ffc107;'>";
echo "<h4>可能的问题:</h4>";
echo "<ul>";
echo "<li><strong>通知表未创建:</strong> 检查 notifications 表是否存在</li>";
echo "<li><strong>邀请逻辑问题:</strong> 检查邀请时是否正确调用通知函数</li>";
echo "<li><strong>权限问题:</strong> 检查用户是否有权限接收通知</li>";
echo "<li><strong>数据库连接问题:</strong> 检查数据库连接是否正常</li>";
echo "<li><strong>函数调用问题:</strong> 检查通知函数是否正确执行</li>";
echo "</ul>";
echo "</div>";

echo "<h3>🚀 测试建议:</h3>";
echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 8px; border-left: 4px solid #17a2b8;'>";
echo "<ol>";
echo "<li>重新邀请一个用户，观察是否创建通知</li>";
echo "<li>检查浏览器控制台是否有JavaScript错误</li>";
echo "<li>检查服务器错误日志</li>";
echo "<li>验证通知按钮是否正确显示</li>";
echo "<li>测试通知中心页面是否正常</li>";
echo "</ol>";
echo "</div>";

$conn->close();
?>
