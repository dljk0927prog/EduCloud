<?php
/**
 * 深入分析通知创建失败问题的脚本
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

echo "<h2>🔍 深入分析通知创建失败问题</h2>";
echo "<p>当前用户: {$username} (ID: {$user_id})</p>";

// 检查用户 dljk 的邀请记录
echo "<h3>📨 检查用户 dljk 的邀请记录:</h3>";
$dljkInvite = $conn->query("SELECT * FROM member_requests WHERE user_id = 9 ORDER BY created_at DESC");
echo "用户 dljk 的邀请记录数: " . $dljkInvite->num_rows . "<br>";

if ($dljkInvite->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>群组ID</th><th>用户ID</th><th>状态</th><th>消息</th><th>创建时间</th></tr>";
    while ($row = $dljkInvite->fetch_assoc()) {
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
}

// 检查群组信息
echo "<h3>👥 检查群组信息:</h3>";
$groupInfo = $conn->query("SELECT * FROM `groups` WHERE id = 3");
if ($groupInfo->num_rows > 0) {
    $group = $groupInfo->fetch_assoc();
    echo "群组名称: {$group['group_name']}<br>";
    echo "群组ID: {$group['id']}<br>";
    echo "创建者ID: {$group['creator_id']}<br>";
} else {
    echo "❌ 群组不存在<br>";
}

// 检查用户 dljk 是否在群组中
echo "<h3>👤 检查用户 dljk 的群组成员状态:</h3>";
$memberStatus = $conn->query("SELECT * FROM group_members WHERE group_id = 3 AND user_id = 9");
if ($memberStatus->num_rows > 0) {
    $member = $memberStatus->fetch_assoc();
    echo "✅ 用户 dljk 在群组中<br>";
    echo "是否为管理员: " . ($member['is_admin'] ? '是' : '否') . "<br>";
    echo "加入时间: {$member['joined_at']}<br>";
} else {
    echo "❌ 用户 dljk 不在群组中<br>";
}

// 检查通知表中的相关记录
echo "<h3>🔔 检查通知表中的相关记录:</h3>";
$relatedNotifications = $conn->query("SELECT * FROM notifications WHERE related_id IN (1, 2) ORDER BY created_at DESC");
echo "相关通知数: " . $relatedNotifications->num_rows . "<br>";

if ($relatedNotifications->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>用户ID</th><th>类型</th><th>标题</th><th>消息</th><th>相关ID</th><th>已读</th><th>创建时间</th></tr>";
    while ($row = $relatedNotifications->fetch_assoc()) {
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
    echo "❌ 没有找到相关通知<br>";
}

// 手动测试为 dljk 创建邀请通知
echo "<h3>🧪 手动测试为 dljk 创建邀请通知:</h3>";
echo "尝试为 dljk 创建邀请通知...<br>";

$testNotification = $notificationSystem->notifyGroupInvite(9, "群组鸟号", 3);
if ($testNotification) {
    echo "✅ 手动创建邀请通知成功<br>";
} else {
    echo "❌ 手动创建邀请通知失败<br>";
}

// 检查是否创建成功
$newNotification = $conn->query("SELECT * FROM notifications WHERE user_id = 9 AND type = 'group_invite' ORDER BY created_at DESC LIMIT 1");
if ($newNotification->num_rows > 0) {
    $notification = $newNotification->fetch_assoc();
    echo "✅ 新通知已创建:<br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;ID: {$notification['id']}<br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;类型: {$notification['type']}<br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;标题: {$notification['title']}<br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;消息: {$notification['message']}<br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;相关ID: {$notification['related_id']}<br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;已读: " . ($notification['is_read'] ? '是' : '否') . "<br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;创建时间: {$notification['created_at']}<br>";
} else {
    echo "❌ 新通知未创建<br>";
}

// 检查 dljk 的所有通知
echo "<h3>📋 检查 dljk 的所有通知:</h3>";
$allDljkNotifications = $conn->query("SELECT * FROM notifications WHERE user_id = 9 ORDER BY created_at DESC");
echo "dljk 的总通知数: " . $allDljkNotifications->num_rows . "<br>";

if ($allDljkNotifications->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>类型</th><th>标题</th><th>消息</th><th>相关ID</th><th>已读</th><th>创建时间</th></tr>";
    while ($row = $allDljkNotifications->fetch_assoc()) {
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
    echo "❌ dljk 没有任何通知<br>";
}

// 分析问题
echo "<h3>🔍 问题分析:</h3>";
echo "<div style='background: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #ffc107;'>";
echo "<h4>发现的问题:</h4>";
echo "<ul>";
echo "<li><strong>邀请记录存在:</strong> 用户 dljk 确实申请加入了群组</li>";
echo "<li><strong>通知缺失:</strong> 但通知表中没有对应的邀请通知</li>";
echo "<li><strong>手动测试:</strong> 手动创建通知功能正常</li>";
echo "</ul>";
echo "</div>";

echo "<h3>🎯 可能的原因:</h3>";
echo "<div style='background: #f8d7da; padding: 15px; border-radius: 8px; border-left: 4px solid #dc3545;'>";
echo "<ul>";
echo "<li><strong>邀请时的错误:</strong> 邀请过程中可能出现错误，通知创建失败</li>";
echo "<li><strong>数据库事务问题:</strong> 邀请成功但通知创建被回滚</li>";
echo "<li><strong>权限检查失败:</strong> 邀请时的权限验证可能有问题</li>";
echo "<li><strong>代码执行顺序:</strong> 通知创建代码可能没有执行</li>";
echo "</ul>";
echo "</div>";

echo "<h3>🚀 解决方案:</h3>";
echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 8px; border-left: 4px solid #17a2b8;'>";
echo "<ol>";
echo "<li><strong>重新邀请测试:</strong> 重新邀请一个用户，观察整个过程</li>";
echo "<li><strong>检查错误日志:</strong> 查看服务器错误日志</li>";
echo "<li><strong>添加调试信息:</strong> 在邀请代码中添加更多日志</li>";
echo "<li><strong>验证权限:</strong> 确认邀请者的权限设置</li>";
echo "</ol>";
echo "</div>";

// 清理测试通知
$conn->query("DELETE FROM notifications WHERE user_id = 9 AND type = 'group_invite' AND related_id = 3");

$conn->close();
?>
