<?php
// 简化版join_group.php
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

// 检查用户是否登录
if (!isset($_SESSION['user'])) {
    json_response(false, '❌ 用户未登录');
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

$current_user_id = intval($_SESSION['user']['id']);

// 获取POST数据
$input = file_get_contents('php://input');
$post_data = json_decode($input, true);

if (!$post_data) {
    json_response(false, '❌ 无效的请求数据');
}

$group_id = intval($post_data['group_id'] ?? 0);
$join_code = trim($post_data['join_code'] ?? '');

if (!$group_id || empty($join_code)) {
    json_response(false, '❌ 参数缺失');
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
    
    // 检查是否已经是群组成员
    $check_stmt = $conn->prepare("SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?");
    if (!$check_stmt) {
        json_response(false, '❌ 数据库查询准备失败');
    }
    
    $check_stmt->bind_param("ii", $group_id, $current_user_id);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows > 0) {
        json_response(false, '❌ 您已经是此群组的成员');
    }
    
    // 检查是否已有待处理的申请
    $request_stmt = $conn->prepare("SELECT id, status FROM group_requests WHERE group_id = ? AND user_id = ?");
    if (!$request_stmt) {
        json_response(false, '❌ 数据库查询准备失败');
    }
    
    $request_stmt->bind_param("ii", $group_id, $current_user_id);
    $request_stmt->execute();
    $request_result = $request_stmt->get_result();
    
    if ($request_result->num_rows > 0) {
        $request = $request_result->fetch_assoc();
        if ($request['status'] === 'pending') {
            json_response(false, '❌ 您已有待处理的申请，请等待群主审核');
        } elseif ($request['status'] === 'rejected') {
            json_response(false, '❌ 您的申请已被拒绝，无法再次申请');
        }
    }
    
    // 提交申请到群组申请表
    $insert_stmt = $conn->prepare("INSERT INTO group_requests (group_id, user_id, message) VALUES (?, ?, ?)");
    if (!$insert_stmt) {
        json_response(false, '❌ 数据库插入准备失败');
    }
    
    $message = "用户申请加入群组";
    $insert_stmt->bind_param("iis", $group_id, $current_user_id, $message);
    
    if ($insert_stmt->execute()) {
        json_response(true, "✅ 申请已提交，请等待群主审核");
    } else {
        json_response(false, '❌ 提交申请失败');
    }
    
} catch (Exception $e) {
    json_response(false, '❌ 系统错误');
}
?>
