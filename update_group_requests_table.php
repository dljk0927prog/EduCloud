<?php
// 更新group_requests表结构，添加访客申请字段
include 'db.php';

echo "开始更新group_requests表结构...<br><br>";

// 检查表是否存在
$result = $conn->query("SHOW TABLES LIKE 'group_requests'");
if ($result && $result->num_rows > 0) {
    echo "✅ group_requests表存在<br>";
    
    // 检查是否需要添加访客字段
    $columns = $conn->query("SHOW COLUMNS FROM group_requests");
    $has_guest_name = false;
    $has_guest_email = false;
    
    while ($row = $columns->fetch_assoc()) {
        if ($row['Field'] === 'guest_name') {
            $has_guest_name = true;
        }
        if ($row['Field'] === 'guest_email') {
            $has_guest_email = true;
        }
    }
    
    // 添加访客姓名字段
    if (!$has_guest_name) {
        $sql = "ALTER TABLE group_requests ADD COLUMN guest_name VARCHAR(255) NULL AFTER user_id";
        if ($conn->query($sql) === TRUE) {
            echo "✅ 添加guest_name字段成功<br>";
        } else {
            echo "❌ 添加guest_name字段失败: " . $conn->error . "<br>";
        }
    } else {
        echo "✅ guest_name字段已存在<br>";
    }
    
    // 添加访客邮箱字段
    if (!$has_guest_email) {
        $sql = "ALTER TABLE group_requests ADD COLUMN guest_email VARCHAR(255) NULL AFTER guest_name";
        if ($conn->query($sql) === TRUE) {
            echo "✅ 添加guest_email字段成功<br>";
        } else {
            echo "❌ 添加guest_email字段失败: " . $conn->error . "<br>";
        }
    } else {
        echo "✅ guest_email字段已存在<br>";
    }
    
    // 修改user_id字段为可空
    $sql = "ALTER TABLE group_requests MODIFY COLUMN user_id INT NULL";
    if ($conn->query($sql) === TRUE) {
        echo "✅ 修改user_id字段为可空成功<br>";
    } else {
        echo "❌ 修改user_id字段失败: " . $conn->error . "<br>";
    }
    
} else {
    echo "❌ group_requests表不存在，请先运行create_missing_tables.php<br>";
}

echo "<br>表结构更新完成！<br>";
echo "<a href='group_view.php?group_id=14&guest=1'>返回群组页面测试</a>";
?>
