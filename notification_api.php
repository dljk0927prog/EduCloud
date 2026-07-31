<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include_once 'notification_system.php';

// 检查用户是否已登录
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user']['id'];

// 设置响应头
header('Content-Type: application/json');

// 处理GET请求
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'get_count':
            $count = getUnreadNotificationCount($user_id);
            echo json_encode(['count' => $count]);
            break;
            
        case 'get_notifications':
            $limit = intval($_GET['limit'] ?? 20);
            $notifications = getUserNotifications($user_id, $limit);
            echo json_encode(['notifications' => $notifications]);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
    }
    exit();
}

// 处理POST请求
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
    
    switch ($action) {
        case 'mark_read':
            $notification_id = intval($input['notification_id'] ?? 0);
            if ($notification_id > 0) {
                $success = $notificationSystem->markAsRead($notification_id, $user_id);
                echo json_encode(['success' => $success]);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid notification ID']);
            }
            break;
            
        case 'mark_all_read':
            $success = $notificationSystem->markAllAsRead($user_id);
            echo json_encode(['success' => $success]);
            break;
            
        case 'delete_notification':
            $notification_id = intval($input['notification_id'] ?? 0);
            if ($notification_id > 0) {
                $success = $notificationSystem->deleteNotification($notification_id, $user_id);
                echo json_encode(['success' => $success]);
            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid notification ID']);
            }
            break;
            
        case 'clear_all':
            $success = $notificationSystem->clearAllNotifications($user_id);
            echo json_encode(['success' => $success]);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
    }
    exit();
}

// 其他HTTP方法
http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
?>
