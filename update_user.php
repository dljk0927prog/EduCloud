<?php
session_start();
include "db.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $role     = isset($_POST['role']) ? trim($_POST['role']) : '';
    $email    = isset($_POST['email']) ? trim($_POST['email']) : '';

    // 允许角色值
    $valid_roles = ['admin', 'teacher', 'principal', 'user'];

    if ($id > 0 && $username !== '' && $email !== '' && in_array($role, $valid_roles)) {
        $stmt = $conn->prepare("UPDATE users SET username = ?, role = ?, email = ? WHERE id = ?");
        if (!$stmt) {
            die("❌ SQL 预处理失败：" . $conn->error);
        }

        $stmt->bind_param("sssi", $username, $role, $email, $id);

        if (!$stmt->execute()) {
            die("❌ SQL 执行失败：" . $stmt->error);
        }

        $stmt->close();
        header("Location: all_users.php");
        exit();
    } else {
        echo "<h3 style='color:red;'>❌ 输入无效，请检查以下内容：</h3>";
        echo "用户名：" . htmlspecialchars($username) . "<br>";
        echo "邮箱：" . htmlspecialchars($email) . "<br>";
        echo "角色：" . htmlspecialchars($role) . "<br>";
        echo "允许角色：" . implode(', ', $valid_roles);
        exit();
    }
}
?>
