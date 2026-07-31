<?php
// 创建所有缺失的表
include 'db.php';

echo "开始检查和创建缺失的表...<br><br>";

// 1. 创建groups表
$sql_groups = "CREATE TABLE IF NOT EXISTS `groups` (
    id INT PRIMARY KEY AUTO_INCREMENT,
    group_name VARCHAR(255) NOT NULL,
    description TEXT,
    creator_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_public BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (creator_id) REFERENCES users(id) ON DELETE CASCADE
)";

if ($conn->query($sql_groups) === TRUE) {
    echo "✅ groups表创建成功<br>";
} else {
    echo "❌ 创建groups表失败: " . $conn->error . "<br>";
}

// 2. 创建group_members表
$sql_members = "CREATE TABLE IF NOT EXISTS group_members (
    id INT PRIMARY KEY AUTO_INCREMENT,
    group_id INT NOT NULL,
    user_id INT NOT NULL,
    is_admin BOOLEAN DEFAULT FALSE,
    can_invite BOOLEAN DEFAULT FALSE,
    can_edit_files BOOLEAN DEFAULT FALSE,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_member (group_id, user_id)
)";

if ($conn->query($sql_members) === TRUE) {
    echo "✅ group_members表创建成功<br>";
} else {
    echo "❌ 创建group_members表失败: " . $conn->error . "<br>";
}

// 3. 创建group_requests表
$sql_requests = "CREATE TABLE IF NOT EXISTS group_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    group_id INT NOT NULL,
    user_id INT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    message TEXT,
    request_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    response_time TIMESTAMP NULL,
    response_by INT NULL,
    FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (response_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_pending_request (group_id, user_id, status)
)";

if ($conn->query($sql_requests) === TRUE) {
    echo "✅ group_requests表创建成功<br>";
} else {
    echo "❌ 创建group_requests表失败: " . $conn->error . "<br>";
}

// 4. 检查users表
$result = $conn->query("SHOW TABLES LIKE 'users'");
if ($result && $result->num_rows > 0) {
    echo "✅ users表存在<br>";
} else {
    echo "❌ users表不存在，需要先创建用户表<br>";
}

echo "<br>所有表检查完成！<br>";
echo "<a href='group_requests.php?group_id=14'>返回群组申请管理页面</a>";
?>
