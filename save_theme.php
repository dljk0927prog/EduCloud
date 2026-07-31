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

// 检查请求方法
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => '方法不允许']);
    exit();
}

// 获取POST数据 - 支持两种格式
$theme = null;

// 尝试从 JSON 获取数据
$input = json_decode(file_get_contents('php://input'), true);
if (isset($input['theme'])) {
    $theme = $input['theme'];
}

// 如果 JSON 中没有，尝试从 POST 表单数据获取
if (!$theme && isset($_POST['theme'])) {
    $theme = $_POST['theme'];
}

if (!$theme) {
    http_response_code(400);
    echo json_encode(['error' => '缺少主题参数']);
    exit();
}

// 验证主题值
if (!in_array($theme, ['light', 'dark'])) {
    http_response_code(400);
    echo json_encode(['error' => '无效的主题值']);
    exit();
}

try {
    // 确保settings表存在
    $conn->query("CREATE TABLE IF NOT EXISTS settings (
        id INT PRIMARY KEY AUTO_INCREMENT,
        setting_key VARCHAR(100) UNIQUE,
        setting_value TEXT
    )");
    
    // 保存主题设置
    $stmt = $conn->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES ('theme_mode', ?)");
    $stmt->bind_param("s", $theme);
    $stmt->execute();
    
    if ($stmt->affected_rows > 0 || $stmt->errno === 0) {
        echo json_encode([
            'success' => true,
            'message' => '主题设置已保存',
            'theme' => $theme,
            'timestamp' => time()
        ]);
    } else {
        throw new Exception('保存失败');
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => '保存主题设置失败',
        'message' => $e->getMessage()
    ]);
}

$conn->close();
?>
