<?php
// 创建测试群组数据
include 'db.php';

echo "开始创建测试数据...<br><br>";

// 检查是否有用户
$users_result = $conn->query("SELECT COUNT(*) as count FROM users");
$users_count = $users_result->fetch_assoc()['count'];

if ($users_count == 0) {
    echo "❌ 没有用户数据，请先创建用户<br>";
    echo "<a href='register.php'>注册用户</a><br>";
} else {
    echo "✅ 找到 $users_count 个用户<br>";
}

// 检查是否有群组
$groups_result = $conn->query("SELECT COUNT(*) as count FROM `groups`");
$groups_count = $groups_result->fetch_assoc()['count'];

if ($groups_count == 0) {
    echo "❌ 没有群组数据<br>";
    
    // 创建测试群组
    $admin_result = $conn->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
    if ($admin_result && $admin_result->num_rows > 0) {
        $admin = $admin_result->fetch_assoc();
        $admin_id = $admin['id'];
        
        $stmt = $conn->prepare("INSERT INTO `groups` (group_name, description, creator_id, is_public) VALUES (?, ?, ?, ?)");
        $group_name = "测试群组";
        $description = "这是一个测试群组";
        $is_public = true;
        
        $stmt->bind_param("ssii", $group_name, $description, $admin_id, $is_public);
        
        if ($stmt->execute()) {
            $group_id = $conn->insert_id;
            echo "✅ 创建测试群组成功，ID: $group_id<br>";
            
            // 将创建者添加为群组成员
            $member_stmt = $conn->prepare("INSERT INTO group_members (group_id, user_id, is_admin, can_invite, can_edit_files) VALUES (?, ?, 1, 1, 1)");
            $member_stmt->bind_param("ii", $group_id, $admin_id);
            $member_stmt->execute();
            echo "✅ 将创建者添加为群组成员<br>";
            
        } else {
            echo "❌ 创建测试群组失败<br>";
        }
    } else {
        echo "❌ 没有找到管理员用户<br>";
    }
} else {
    echo "✅ 找到 $groups_count 个群组<br>";
}

// 检查群组申请
$requests_result = $conn->query("SELECT COUNT(*) as count FROM group_requests");
$requests_count = $requests_result->fetch_assoc()['count'];
echo "✅ 找到 $requests_count 个群组申请<br>";

echo "<br>测试数据检查完成！<br>";
echo "<a href='group_requests.php?group_id=14'>测试群组申请管理页面</a><br>";
echo "<a href='create_missing_tables.php'>重新创建表</a>";
?>
