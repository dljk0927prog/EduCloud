<?php
session_start();
include "db.php";

if (!isset($_SESSION['user'])) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => '未登录']);
    exit();
}

$user_id = $_SESSION['user']['id'];

// 检查是否为AJAX请求
$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

// 处理主题更新
if (isset($_POST['change_theme'])) {
    $new_theme = $_POST['theme'] ?? '';
    $valid_themes = ['light', 'dark'];
    
    if (in_array($new_theme, $valid_themes)) {
        $stmt = $conn->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES ('theme_mode', ?)");
        $stmt->bind_param("s", $new_theme);
        
        if ($stmt->execute()) {
            $stmt->close();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => true, 'message' => '主题更新成功']);
            exit();
        } else {
            $stmt->close();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => '主题更新失败：' . $stmt->error]);
            exit();
        }
    } else {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => '无效的主题值']);
        exit();
    }
}

// 如果不是AJAX请求，处理传统的表单提交
if (!$is_ajax) {
    // 获取表单数据
    $new_username = trim($_POST['new_username'] ?? '');
    $new_password = trim($_POST['new_password'] ?? '');
    $new_email    = trim($_POST['email'] ?? '');

    // 初始化更新语句
    $fields = [];
    $params = [];
    $types  = "";

    // 构建动态更新字段
    if (!empty($new_username)) {
        $fields[] = "username = ?";
        $params[] = $new_username;
        $types   .= "s";
        $_SESSION['user']['username'] = $new_username; // 更新 session
    }

    if (!empty($new_password)) {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $fields[] = "password = ?";
        $params[] = $hashed_password;
        $types   .= "s";
    }

    if (!empty($new_email)) {
        $fields[] = "email = ?";
        $params[] = $new_email;
        $types   .= "s";
        $_SESSION['user']['email'] = $new_email; // 如果你在别处需要
    }

    if (count($fields) > 0) {
        $sql = "UPDATE users SET " . implode(", ", $fields) . " WHERE id = ?";
        $params[] = $user_id;
        $types   .= "i";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        if ($stmt->execute()) {
            $_SESSION['message'] = "设置已更新。";
        } else {
            $_SESSION['error'] = "更新失败：" . $stmt->error;
        }
        $stmt->close();
    }

    header("Location: dashboard.php"); // 替换为你的仪表板文件名
    exit();
}
