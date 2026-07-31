<?php
session_start();
include 'db.php';

// 设置响应头
header('Content-Type: application/json');

// 检查用户是否登录
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error' => '未登录']);
    exit();
}

try {
    // 获取当前主题设置
    $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = 'theme_mode'");
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $theme = $row['setting_value'];
    } else {
        // 如果没有设置，使用默认主题
        $theme = 'light';
    }
    
    // 返回主题信息
    echo json_encode([
        'success' => true,
        'theme' => $theme,
        'timestamp' => time()
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => '获取主题设置失败',
        'message' => $e->getMessage()
    ]);
}

$conn->close();
?>
