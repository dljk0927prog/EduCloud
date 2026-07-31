<?php
/**
 * 调试群组权限修复问题
 */

require_once 'db.php';

session_start();

if (!isset($_SESSION['user'])) {
    echo "请先登录";
    exit();
}

$user_id = $_SESSION['user']['id'];
$username = $_SESSION['user']['username'];

echo "<h2>🔍 调试群组权限修复</h2>";
echo "<p>当前用户: {$username} (ID: {$user_id})</p>";

// 1. 检查用户创建的群组
echo "<h3>1. 👑 您创建的群组</h3>";
$owned_groups = $conn->query("SELECT id, group_name, creator_id FROM `groups` WHERE creator_id = {$user_id} ORDER BY id");
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>群组ID</th><th>群组名称</th><th>创建者ID</th><th>状态</th></tr>";

if ($owned_groups->num_rows === 0) {
    echo "<tr><td colspan='4'>您还没有创建任何群组</td></tr>";
} else {
    while ($group = $owned_groups->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$group['id']}</td>";
        echo "<td>{$group['group_name']}</td>";
        echo "<td>{$group['creator_id']}</td>";
        echo "<td style='color: green;'>✅ 您是群主</td>";
        echo "</tr>";
    }
}
echo "</table>";

// 2. 检查用户加入的群组
echo "<h3>2. 👥 您加入的群组</h3>";
$member_groups = $conn->query("SELECT g.id, g.group_name, gm.is_admin, gm.can_invite FROM `groups` g JOIN group_members gm ON g.id = gm.group_id WHERE gm.user_id = {$user_id} ORDER BY g.id");
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>群组ID</th><th>群组名称</th><th>管理员</th><th>可邀请</th><th>状态</th></tr>";

if ($member_groups->num_rows === 0) {
    echo "<tr><td colspan='5'>您还没有加入任何群组</td></tr>";
} else {
    while ($group = $member_groups->fetch_assoc()) {
        $admin_status = $group['is_admin'] ? '是' : '否';
        $invite_status = $group['can_invite'] ? '是' : '否';
        echo "<tr>";
        echo "<td>{$group['id']}</td>";
        echo "<td>{$group['group_name']}</td>";
        echo "<td>{$admin_status}</td>";
        echo "<td>{$invite_status}</td>";
        echo "<td style='color: blue;'>👥 您是成员</td>";
        echo "</tr>";
    }
}
echo "</table>";

// 3. 测试权限验证逻辑
echo "<h3>3. 🧪 测试权限验证逻辑</h3>";

// 获取第一个群组进行测试
$owned_groups->data_seek(0);
$test_group = $owned_groups->fetch_assoc();

if ($test_group) {
    $test_group_id = $test_group['id'];
    $test_group_name = $test_group['group_name'];
    
    echo "<p><strong>测试群组:</strong> {$test_group_name} (ID: {$test_group_id})</p>";
    
    // 模拟 group_folder_view.php 的权限检查逻辑
    echo "<h4>🔍 权限检查步骤:</h4>";
    
    // 步骤1: 检查是否为群组成员
    $check_member = $conn->prepare("SELECT 1 FROM group_members WHERE group_id=? AND user_id=?");
    $check_member->bind_param("ii", $test_group_id, $user_id);
    $check_member->execute();
    $member_result = $check_member->get_result()->fetch_assoc();
    $isMember = $member_result ? true : false;
    
    echo "<p>步骤1 - 检查 group_members 表: ";
    if ($isMember) {
        echo "<span style='color: green;'>✅ 是群组成员</span>";
    } else {
        echo "<span style='color: orange;'>⚠️ 不是群组成员</span>";
    }
    echo "</p>";
    
    // 步骤2: 检查是否为群主
    $check_owner = $conn->prepare("SELECT creator_id FROM `groups` WHERE id = ?");
    $check_owner->bind_param("i", $test_group_id);
    $check_owner->execute();
    $owner_result = $check_owner->get_result()->fetch_assoc();
    $isGroupOwner = ($owner_result && $owner_result['creator_id'] == $user_id) ? true : false;
    
    echo "<p>步骤2 - 检查 groups.creator_id: ";
    if ($isGroupOwner) {
        echo "<span style='color: green;'>✅ 是群主</span>";
    } else {
        echo "<span style='color: red;'>❌ 不是群主</span>";
    }
    echo "</p>";
    
    // 步骤3: 最终权限判断
    $hasAccess = $isMember || $isGroupOwner;
    echo "<p><strong>最终权限判断: ";
    if ($hasAccess) {
        echo "<span style='color: green;'>✅ 有访问权限</span>";
    } else {
        echo "<span style='color: red;'>❌ 无访问权限</span>";
    }
    echo "</strong></p>";
    
    // 显示测试链接
    echo "<h4>🔗 测试链接:</h4>";
    echo "<ul>";
    echo "<li><a href='group_view.php?group_id={$test_group_id}' target='_blank'>📁 查看群组页面</a></li>";
    
    // 检查是否有文件夹可以测试
    $folder_check = $conn->prepare("SELECT name FROM group_folders WHERE group_id = ? LIMIT 1");
    $folder_check->bind_param("i", $test_group_id);
    $folder_check->execute();
    $folder_result = $folder_check->get_result()->fetch_assoc();
    
    if ($folder_result) {
        $folder_name = urlencode($folder_result['name']);
        echo "<li><a href='group_folder_view.php?group_id={$test_group_id}&folder_name={$folder_name}' target='_blank'>📂 测试文件夹访问 (修复后)</a></li>";
    } else {
        echo "<li>⚠️ 该群组还没有文件夹，无法测试文件夹访问</li>";
    }
    echo "</ul>";
    
    $check_member->close();
    $check_owner->close();
    $folder_check->close();
    
} else {
    echo "<p>❌ 没有找到可测试的群组</p>";
}

echo "<h3>🔗 相关链接</h3>";
echo "<ul>";
echo "<li><a href='debug_group_folders.php' target='_blank'>🔍 调试群组文件夹</a></li>";
echo "<li><a href='test_folder_creation.php' target='_blank'>🧪 测试文件夹创建</a></li>";
echo "<li><a href='all_groups.php' target='_blank'>👥 所有群组</a></li>";
echo "</ul>";

$conn->close();
?>
