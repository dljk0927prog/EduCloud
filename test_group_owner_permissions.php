<?php
/**
 * 测试群主权限控制的脚本
 */

require_once 'db.php';

session_start();

if (!isset($_SESSION['user'])) {
    echo "请先登录";
    exit();
}

$user_id = $_SESSION['user']['id'];
$username = $_SESSION['user']['username'];

echo "<h2>🧪 测试群主权限控制</h2>";
echo "<p>当前用户: {$username} (ID: {$user_id})</p>";

// 获取一个群组用于测试
$groupQuery = $conn->query("SELECT id, group_name, creator_id FROM `groups` LIMIT 1");
if ($groupQuery->num_rows == 0) {
    echo "❌ 没有找到群组，请先创建一个群组";
    exit();
}

$group = $groupQuery->fetch_assoc();
$group_id = $group['id'];
$group_name = $group['group_name'];
$creator_id = $group['creator_id'];

echo "<p>测试群组: {$group_name} (ID: {$group_id})</p>";
echo "<p>群组创建者ID: {$creator_id}</p>";

// 检查当前用户是否为群主
$isGroupOwner = ($creator_id == $user_id);
echo "<p>当前用户是否为群主: " . ($isGroupOwner ? '✅ 是' : '❌ 否') . "</p>";

// 检查当前用户是否为管理员
$adminCheck = $conn->prepare("SELECT is_admin FROM group_members WHERE group_id = ? AND user_id = ?");
$adminCheck->bind_param("ii", $group_id, $user_id);
$adminCheck->execute();
$adminResult = $adminCheck->get_result()->fetch_assoc();
$isGroupAdmin = $adminResult ? (bool)$adminResult['is_admin'] : false;

echo "<p>当前用户是否为管理员: " . ($isGroupAdmin ? '✅ 是' : '❌ 否') . "</p>";

// 检查当前用户是否在群组中
$memberCheck = $conn->prepare("SELECT * FROM group_members WHERE group_id = ? AND user_id = ?");
$memberCheck->bind_param("ii", $group_id, $user_id);
$memberCheck->execute();
$memberResult = $memberCheck->get_result();

if ($memberResult->num_rows > 0) {
    $member = $memberResult->fetch_assoc();
    echo "<p>✅ 当前用户在群组中，加入时间: {$member['joined_at']}</p>";
} else {
    echo "<p>❌ 当前用户不在群组中</p>";
}

// 检查待处理申请
echo "<h3>📋 检查待处理申请:</h3>";
$pendingRequests = [];

if ($isGroupOwner) {
    $requestStmt = $conn->prepare("
        SELECT mr.id, u.username, mr.request_message, mr.created_at 
        FROM member_requests mr
        JOIN users u ON mr.user_id = u.id
        WHERE mr.group_id = ? AND mr.status = 'pending'
        ORDER BY mr.created_at ASC
    ");
    $requestStmt->bind_param("i", $group_id);
    $requestStmt->execute();
    $pendingRequests = $requestStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    echo "<p>✅ 群主可以查看待处理申请，数量: " . count($pendingRequests) . "</p>";
} else {
    echo "<p>❌ 非群主无法查看待处理申请</p>";
}

if (count($pendingRequests) > 0) {
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>用户名</th><th>申请消息</th><th>申请时间</th></tr>";
    foreach ($pendingRequests as $request) {
        echo "<tr>";
        echo "<td>{$request['id']}</td>";
        echo "<td>{$request['username']}</td>";
        echo "<td>{$request['request_message'] ?: '无消息'}</td>";
        echo "<td>{$request['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// 检查权限控制逻辑
echo "<h3>🔐 权限控制逻辑测试:</h3>";

echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 8px; border-left: 4px solid #28a745;'>";
echo "<h4>权限控制规则:</h4>";
echo "<ul>";
echo "<li><strong>待处理申请可见性:</strong> 仅群主可见</li>";
echo "<li><strong>申请审核权限:</strong> 仅群主可操作</li>";
echo "<li><strong>成员管理权限:</strong> 群主和管理员都可操作</li>";
echo "<li><strong>邀请权限:</strong> 群主和管理员都可邀请</li>";
echo "</ul>";
echo "</div>";

echo "<div style='background: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #ffc107;'>";
echo "<h4>当前用户权限状态:</h4>";
echo "<ul>";
echo "<li>群主权限: " . ($isGroupOwner ? '✅ 有' : '❌ 无') . "</li>";
echo "<li>管理员权限: " . ($isGroupAdmin ? '✅ 有' : '❌ 无') . "</li>";
echo "<li>查看待处理申请: " . ($isGroupOwner ? '✅ 可以' : '❌ 不可以') . "</li>";
echo "<li>审核申请: " . ($isGroupOwner ? '✅ 可以' : '❌ 不可以') . "</li>";
echo "<li>邀请新成员: " . (($isGroupAdmin || $isGroupOwner) ? '✅ 可以' : '❌ 不可以') . "</li>";
echo "</ul>";
echo "</div>";

// 测试建议
echo "<h3>🚀 测试建议:</h3>";
echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 8px; border-left: 4px solid #17a2b8;'>";
echo "<ol>";
echo "<li><strong>群主测试:</strong> 如果当前用户是群主，应该能看到待处理申请卡片</li>";
echo "<li><strong>非群主测试:</strong> 如果当前用户不是群主，不应该看到待处理申请卡片</li>";
echo "<li><strong>权限验证:</strong> 确认只有群主可以审核申请</li>";
echo "<li><strong>邀请功能:</strong> 确认群主和管理员都可以邀请新成员</li>";
echo "</ol>";
echo "</div>";

$conn->close();
?>
