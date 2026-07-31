<?php
/**
 * 测试通知系统工作流程的脚本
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

echo "<h2>🧪 测试通知系统工作流程</h2>";
echo "<p>当前用户: {$username} (ID: {$user_id})</p>";

echo "<h3>🔔 通知系统功能:</h3>";
echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 8px; border-left: 4px solid #28a745;'>";
echo "<h4>✅ 已实现的功能:</h4>";
echo "<ul>";
echo "<li><strong>群组邀请通知:</strong> 用户被邀请加入群组时会收到通知</li>";
echo "<li><strong>申请状态通知:</strong> 申请通过或拒绝时会收到通知</li>";
echo "<li><strong>通知中心页面:</strong> 专门的页面查看所有通知</li>";
echo "<li><strong>通知按钮:</strong> 仪表板上的通知按钮显示未读数量</li>";
echo "<li><strong>通知管理:</strong> 标记已读、删除通知等功能</li>";
echo "</ul>";
echo "</div>";

echo "<h3>🔄 工作流程:</h3>";
echo "<div style='background: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #ffc107;'>";
echo "<ol>";
echo "<li><strong>群主邀请用户:</strong> 在群组成员页面邀请其他用户</li>";
echo "<li><strong>发送邀请通知:</strong> 被邀请用户收到群组邀请通知</li>";
echo "<li><strong>查看通知:</strong> 用户点击通知按钮或访问通知中心</li>";
echo "<li><strong>处理邀请:</strong> 用户可以选择查看群组详情</li>";
echo "<li><strong>群主审核:</strong> 群主在成员页面审核申请</li>";
echo "<li><strong>结果通知:</strong> 申请通过或拒绝后发送结果通知</li>";
echo "</ol>";
echo "</div>";

echo "<h3>🚀 测试步骤:</h3>";
echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 8px; border-left: 4px solid #17a2b8;'>";
echo "<ol>";
echo "<li><strong>创建测试群组:</strong> 如果没有群组，先创建一个群组</li>";
echo "<li><strong>邀请其他用户:</strong> 在群组成员页面邀请其他用户</li>";
echo "<li><strong>检查通知:</strong> 被邀请用户登录后查看通知</li>";
echo "<li><strong>测试通知功能:</strong> 标记已读、删除通知等</li>";
echo "<li><strong>审核申请:</strong> 群主审核成员申请</li>";
echo "<li><strong>验证结果通知:</strong> 确认申请结果通知正常发送</li>";
echo "</ol>";
echo "</div>";

echo "<h3>🔍 测试链接:</h3>";
echo "<div style='background: #e2e3e5; padding: 15px; border-radius: 8px; border-left: 4px solid #6c757d;'>";
echo "<a href='all_groups.php' target='_blank' style='display: inline-block; padding: 15px; background: #4facfe; color: white; text-decoration: none; border-radius: 8px; margin: 10px;'>";
echo "🧪 查看所有群组";
echo "</a>";
echo "<a href='notifications.php' target='_blank' style='display: inline-block; padding: 15px; background: #28a745; color: white; text-decoration: none; border-radius: 8px; margin: 10px;'>";
echo "🔔 通知中心";
echo "</a>";
echo "<a href='dashboard.php' target='_blank' style='display: inline-block; padding: 15px; background: #ffc107; color: white; text-decoration: none; border-radius: 8px; margin: 10px;'>";
echo "🏠 仪表板";
echo "</a>";
echo "</div>";

echo "<h3>📋 通知类型说明:</h3>";
echo "<div style='background: #f8d7da; padding: 15px; border-radius: 8px; border-left: 4px solid #dc3545;'>";
echo "<ul>";
echo "<li><strong>👥 group_invite:</strong> 群组邀请通知</li>";
echo "<li><strong>✅ group_approved:</strong> 申请通过通知</li>";
echo "<li><strong>❌ group_rejected:</strong> 申请被拒通知</li>";
echo "<li><strong>👤 member_request:</strong> 成员申请通知（群主/管理员）</li>";
echo "<li><strong>📌 file_pinned:</strong> 文件置顶通知</li>";
echo "<li><strong>🔔 system_message:</strong> 系统消息通知</li>";
echo "</ul>";
echo "</div>";

echo "<h3>⚠️ 注意事项:</h3>";
echo "<div style='background: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #ffc107;'>";
echo "<ul>";
echo "<li><strong>用户权限:</strong> 确保有群组管理权限才能邀请用户</li>";
echo "<li><strong>通知发送:</strong> 邀请后立即发送通知给被邀请用户</li>";
echo "<li><strong>通知显示:</strong> 未读通知会在通知按钮上显示红色徽章</li>";
echo "<li><strong>通知管理:</strong> 可以在通知中心管理所有通知</li>";
echo "<li><strong>实时更新:</strong> 通知数量会定期自动更新</li>";
echo "</ul>";
echo "</div>";

// 显示当前用户的通知统计
$unread_count = $notificationSystem->getUnreadCount($user_id);
$total_notifications = count($notificationSystem->getUserNotifications($user_id, 100));

echo "<h3>📊 当前用户通知统计:</h3>";
echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 8px; border-left: 4px solid #17a2b8;'>";
echo "<p><strong>总通知数:</strong> {$total_notifications}</p>";
echo "<p><strong>未读通知:</strong> {$unread_count}</p>";
echo "<p><strong>已读通知:</strong> " . ($total_notifications - $unread_count) . "</p>";
echo "</div>";

$conn->close();
?>
