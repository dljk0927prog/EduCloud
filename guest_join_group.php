<?php
// 访客申请加入群组
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

session_start();

// 设置响应头为JSON
header('Content-Type: application/json');

function json_response($success, $message) {
    echo json_encode(['success' => $success, 'message' => $message]);
    exit;
}

// 检查数据库连接
try {
    include 'db.php';
    if (!$conn || $conn->connect_error) {
        json_response(false, '❌ 数据库连接失败');
    }
} catch (Exception $e) {
    json_response(false, '❌ 数据库连接错误');
}

// 获取POST数据
$input = file_get_contents('php://input');
$post_data = json_decode($input, true);

if (!$post_data) {
    json_response(false, '❌ 无效的请求数据');
}

$group_id = intval($post_data['group_id'] ?? 0);
$join_code = trim($post_data['join_code'] ?? '');
$guest_name = trim($post_data['guest_name'] ?? '');
$guest_email = trim($post_data['guest_email'] ?? '');

if (!$group_id || empty($join_code)) {
    json_response(false, '❌ 参数缺失');
}

if (empty($guest_name)) {
    json_response(false, '❌ 请输入您的姓名');
}

try {
    // 检查群组是否存在
    $stmt = $conn->prepare("SELECT id, group_name, join_code FROM `groups` WHERE id = ?");
    if (!$stmt) {
        json_response(false, '❌ 数据库查询准备失败');
    }
    
    $stmt->bind_param("i", $group_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        json_response(false, '❌ 群组不存在');
    }
    
    $group_info = $result->fetch_assoc();
    
    // 检查邀请码
    if ($group_info['join_code'] !== $join_code) {
        json_response(false, '❌ 邀请码无效');
    }
    
    // 检查是否已有相同的访客申请
    $check_stmt = $conn->prepare("SELECT id, status FROM group_requests WHERE group_id = ? AND guest_name = ? AND guest_email = ?");
    if (!$check_stmt) {
        json_response(false, '❌ 数据库查询准备失败');
    }
    
    $check_stmt->bind_param("iss", $group_id, $guest_name, $guest_email);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $request = $check_result->fetch_assoc();
        if ($request['status'] === 'pending') {
            json_response(false, '❌ 您已有待处理的申请，请等待群主审核');
        } elseif ($request['status'] === 'rejected') {
            json_response(false, '❌ 您的申请已被拒绝，无法再次申请');
        }
    }
    
    // 提交访客申请到群组申请表
    $insert_stmt = $conn->prepare("INSERT INTO group_requests (group_id, guest_name, guest_email, message, status) VALUES (?, ?, ?, ?, 'pending')");
    if (!$insert_stmt) {
        json_response(false, '❌ 数据库插入准备失败');
    }
    
    $message = "访客申请加入群组";
    $insert_stmt->bind_param("isss", $group_id, $guest_name, $guest_email, $message);
    
    if ($insert_stmt->execute()) {
        json_response(true, "✅ 申请已提交，请等待群主审核");
    } else {
        json_response(false, '❌ 提交申请失败');
    }
    
} catch (Exception $e) {
    json_response(false, '❌ 系统错误: ' . $e->getMessage());
}
?>
