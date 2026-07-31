<?php
// 创建group_requests表
include 'db.php';

echo "开始创建group_requests表...<br>";

// 创建group_requests表
$sql = "CREATE TABLE IF NOT EXISTS group_requests (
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

if ($conn->query($sql) === TRUE) {
    echo "✅ group_requests表创建成功<br>";
} else {
    echo "❌ 创建group_requests表失败: " . $conn->error . "<br>";
}

// 检查其他必要的表
$tables = ['groups', 'group_members', 'users'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result && $result->num_rows > 0) {
        echo "✅ $table 表存在<br>";
    } else {
        echo "❌ $table 表不存在<br>";
    }
}

echo "<br>表创建完成！<br>";
echo "<a href='group_requests.php?group_id=14'>返回群组申请管理页面</a>";
?>