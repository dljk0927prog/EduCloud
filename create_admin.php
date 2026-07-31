<?php
include 'db.php';

$username = 'admin';
$password = 'admin123';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
$stmt->bind_param("ss", $username, $hashed_password);

if ($stmt->execute()) {
    echo "✅ 管理员账号创建成功！";
} else {
    echo "❌ 创建失败: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
