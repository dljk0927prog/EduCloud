<?php
// 禁用错误输出到浏览器
error_reporting(0);
ini_set('display_errors', 0);

// 设置内容类型为JSON
header('Content-Type: application/json; charset=utf-8');

session_start();

try {
    include "db.php";
    
    // 检查数据库连接
    if (!$conn) {
        echo json_encode(['success' => false, 'message' => '数据库连接失败']);
        exit();
    }
    
    // 检查用户是否为管理员
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
        echo json_encode(['success' => false, 'message' => '权限不足']);
        exit();
    }
    
    // 检查是否为POST请求
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => '无效的请求方法']);
        exit();
    }
    
    // 获取表单数据
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';
    
    // 验证输入
    if (empty($username) || empty($password) || empty($role)) {
        echo json_encode(['success' => false, 'message' => '请填写所有必填字段']);
        exit();
    }
    
    // 验证角色
    if (!in_array($role, ['user', 'principal'])) {
        echo json_encode(['success' => false, 'message' => '无效的用户角色']);
        exit();
    }
    
    // 检查用户名是否已存在
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    if (!$check_stmt) {
        echo json_encode(['success' => false, 'message' => '数据库查询准备失败']);
        exit();
    }
    
    $check_stmt->bind_param("s", $username);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => '用户名已存在']);
        exit();
    }
    
    // 密码加密
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // 插入新用户
    $insert_stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    if (!$insert_stmt) {
        echo json_encode(['success' => false, 'message' => '数据库插入准备失败']);
        exit();
    }
    
    $insert_stmt->bind_param("sss", $username, $hashed_password, $role);
    
    if ($insert_stmt->execute()) {
        $user_id = $conn->insert_id;
        
        // 记录操作日志（可选）
        try {
            $log_stmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, target_user_id, details) VALUES (?, ?, ?, ?)");
            if ($log_stmt) {
                $action = "创建用户";
                $details = "创建了角色为 '{$role}' 的用户 '{$username}'";
                $log_stmt->bind_param("iiss", $_SESSION['user']['id'], $action, $user_id, $details);
                $log_stmt->execute();
            }
        } catch (Exception $e) {
            // 如果日志表不存在，忽略错误
            // 这不会影响用户创建的成功
        }
        
        $role_name = $role === 'principal' ? '校长' : '普通用户';
        echo json_encode([
            'success' => true, 
            'message' => "成功创建{$role_name}：{$username}"
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => '创建用户失败：' . $conn->error]);
    }
    
} catch (Exception $e) {
    // 捕获所有异常并返回JSON错误信息
    echo json_encode(['success' => false, 'message' => '系统错误：' . $e->getMessage()]);
} catch (Error $e) {
    // 捕获PHP 7+ 的错误
    echo json_encode(['success' => false, 'message' => '系统错误：' . $e->getMessage()]);
}

// 确保关闭数据库连接
if (isset($conn)) {
    $conn->close();
}
?>
