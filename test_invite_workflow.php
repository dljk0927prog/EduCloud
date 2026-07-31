<?php
/**
 * 测试完整邀请工作流程的脚本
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

echo "<h2>🧪 测试完整邀请工作流程</h2>";
echo "<p>当前用户: {$username} (ID: {$user_id})</p>";

// 获取一个群组用于测试
$groupQuery = $conn->query("SELECT id, group_name FROM `groups` LIMIT 1");
if ($groupQuery->num_rows == 0) {
    echo "❌ 没有找到群组，请先创建一个群组";
    exit();
}

$group = $groupQuery->fetch_assoc();
$group_id = $group['id'];
$group_name = $group['group_name'];

echo "<p>测试群组: {$group_name} (ID: {$group_id})</p>";

// 检查当前用户是否在群组中
$memberCheck = $conn->prepare("SELECT * FROM group_members WHERE group_id = ? AND user_id = ?");
$memberCheck->bind_param("ii", $group_id, $user_id);
$memberCheck->execute();
$memberResult = $memberCheck->get_result();

if ($memberResult->num_rows == 0) {
    echo "❌ 当前用户不在该群组中，无法测试邀请功能";
    exit();
}

$member = $memberResult->fetch_assoc();
$isAdmin = $member['is_admin'];
$isOwner = false;

// 检查是否为群主
$ownerCheck = $conn->query("SELECT creator_id FROM `groups` WHERE id = {$group_id}");
$owner = $ownerCheck->fetch_assoc();
if ($owner && $owner['creator_id'] == $user_id) {
    $isOwner = true;
}

if (!$isAdmin && !$isOwner) {
    echo "❌ 当前用户不是群主或管理员，无法测试邀请功能";
    exit();
}

echo "<p>✅ 用户权限检查通过（管理员: " . ($isAdmin ? '是' : '否') . ", 群主: " . ($isOwner ? '是' : '否') . "）</p>";

// 获取一个可邀请的用户
$availableUserQuery = $conn->prepare("
    SELECT u.id, u.username 
    FROM users u 
    WHERE u.id NOT IN (
        SELECT gm.user_id 
        FROM group_members gm 
        WHERE gm.group_id = ?
    ) 
    AND u.id NOT IN (
        SELECT mr.user_id 
        FROM member_requests mr 
        WHERE mr.group_id = ? AND mr.status = 'pending'
    )
    AND u.id != ?
    LIMIT 1
");
$availableUserQuery->bind_param("iii", $group_id, $group_id, $user_id);
$availableUserQuery->execute();
$availableUserResult = $availableUserQuery->get_result();

if ($availableUserResult->num_rows == 0) {
    echo "❌ 没有可邀请的用户";
    exit();
}

$targetUser = $availableUserResult->fetch_assoc();
$targetUserId = $targetUser['id'];
$targetUsername = $targetUser['username'];

echo "<p>目标用户: {$targetUsername} (ID: {$targetUserId})</p>";

// 开始测试邀请过程
echo "<h3>🚀 开始测试邀请过程:</h3>";

// 1. 创建成员申请
echo "1. 创建成员申请...<br>";
$insertRequest = $conn->prepare("INSERT INTO member_requests (group_id, user_id, request_message) VALUES (?, ?, ?)");
$insertRequest->bind_param("iis", $group_id, $targetUserId, "测试邀请消息");
$insertResult = $insertRequest->execute();

if ($insertResult) {
    $request_id = $conn->insert_id;
    echo "✅ 成员申请创建成功，ID: {$request_id}<br>";
} else {
    echo "❌ 成员申请创建失败<br>";
    exit();
}

// 2. 发送通知给被邀请的用户
echo "2. 发送通知给被邀请用户...<br>";
$notificationResult = $notificationSystem->notifyGroupInvite($targetUserId, $group_name, $group_id);

if ($notificationResult) {
    echo "✅ 邀请通知发送成功<br>";
} else {
    echo "❌ 邀请通知发送失败<br>";
}

// 3. 发送通知给群主和管理员
echo "3. 发送通知给群主和管理员...<br>";
$adminStmt = $conn->prepare("
    SELECT DISTINCT u.id 
    FROM users u 
    JOIN group_members gm ON u.id = gm.user_id 
    WHERE gm.group_id = ? AND (gm.is_admin = 1 OR u.id = (SELECT creator_id FROM `groups` WHERE id = ?))
");
$adminStmt->bind_param("ii", $group_id, $group_id);
$adminStmt->execute();
$adminResult = $adminStmt->get_result();

$admin_ids = [];
while ($admin = $adminResult->fetch_assoc()) {
    $admin_ids[] = $admin['id'];
}

if (!empty($admin_ids)) {
    $adminNotificationResult = $notificationSystem->notifyMemberRequest($admin_ids, $targetUsername, $group_name, $request_id);
    if ($adminNotificationResult > 0) {
        echo "✅ 管理员通知发送成功，发送给 {$adminNotificationResult} 个管理员<br>";
    } else {
        echo "❌ 管理员通知发送失败<br>";
    }
} else {
    echo "⚠️ 没有找到管理员或群主<br>";
}

// 4. 验证通知是否创建
echo "<h3>🔍 验证通知创建结果:</h3>";

// 检查被邀请用户的通知
$inviteNotification = $conn->query("SELECT * FROM notifications WHERE user_id = {$targetUserId} AND type = 'group_invite' ORDER BY created_at DESC LIMIT 1");
if ($inviteNotification->num_rows > 0) {
    $notification = $inviteNotification->fetch_assoc();
    echo "✅ 被邀请用户通知已创建:<br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;ID: {$notification['id']}<br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;类型: {$notification['id']}<br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;标题: {$notification['title']}<br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;消息: {$notification['message']}<br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;相关ID: {$notification['related_id']}<br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;已读: " . ($notification['is_read'] ? '是' : '否') . "<br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;创建时间: {$notification['created_at']}<br>";
} else {
    echo "❌ 被邀请用户通知未创建<br>";
}

// 检查管理员通知
$adminNotification = $conn->query("SELECT * FROM notifications WHERE user_id IN (" . implode(',', $admin_ids) . ") AND type = 'member_request' ORDER BY created_at DESC LIMIT 1");
if ($adminNotification->num_rows > 0) {
    $notification = $adminNotification->fetch_assoc();
    echo "✅ 管理员通知已创建:<br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;ID: {$notification['id']}<br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;类型: {$notification['type']}<br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;标题: {$notification['title']}<br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;消息: {$notification['message']}<br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;相关ID: {$notification['related_id']}<br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;已读: " . ($notification['is_read'] ? '是' : '否') . "<br>";
    echo "&nbsp;&nbsp;&nbsp;&nbsp;创建时间: {$notification['created_at']}<br>";
} else {
    echo "❌ 管理员通知未创建<br>";
}

// 5. 测试通知系统函数
echo "<h3>🔧 测试通知系统函数:</h3>";

// 测试获取被邀请用户的通知
$targetUserNotifications = $notificationSystem->getUserNotifications($targetUserId, 5);
echo "被邀请用户通知数量: " . count($targetUserNotifications) . "<br>";

$targetUserUnread = $notificationSystem->getUnreadCount($targetUserId);
echo "被邀请用户未读通知数量: {$targetUserUnread}<br>";

// 6. 清理测试数据
echo "<h3>🧹 清理测试数据:</h3>";
$conn->query("DELETE FROM member_requests WHERE id = {$request_id}");
$conn->query("DELETE FROM notifications WHERE related_id = {$request_id}");

echo "✅ 测试数据已清理<br>";

echo "<h3>📋 测试总结:</h3>";
echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 8px; border-left: 4px solid #28a745;'>";
echo "<p>修复后的邀请功能应该能够：</p>";
echo "<ul>";
echo "<li>✅ 成功创建成员申请</li>";
echo "<li>✅ 成功发送邀请通知给被邀请用户</li>";
echo "<li>✅ 成功发送通知给群主和管理员</li>";
echo "<li>✅ 在出错时提供详细的错误信息</li>";
echo "<li>✅ 使用数据库事务确保数据一致性</li>";
echo "</ul>";
echo "</div>";

echo "<h3>🚀 下一步测试:</h3>";
echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 8px; border-left: 4px solid #17a2b8;'>";
echo "<ol>";
echo "<li>运行这个测试脚本，确认修复后的功能正常</li>";
echo "<li>在群组成员页面重新尝试邀请用户</li>";
echo "<li>观察是否显示成功消息</li>";
echo "<li>检查被邀请用户是否收到通知</li>";
echo "<li>验证通知按钮和通知中心是否正常显示</li>";
echo "</ol>";
echo "</div>";

$conn->close();
?>
