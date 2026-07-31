<?php
// 通知系统核心文件
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include_once 'db.php';

// 创建通知表（如果不存在）
$conn->query("CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('group_invite', 'group_approved', 'group_rejected', 'file_pinned', 'member_request', 'system_message') NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    related_id INT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_read (user_id, is_read),
    INDEX idx_created (created_at)
)");

class NotificationSystem {
    private $conn;
    
    public function __construct($database) {
        $this->conn = $database;
    }
    
    /**
     * 创建通知
     */
    public function createNotification($user_id, $type, $title, $message, $related_id = null) {
        $stmt = $this->conn->prepare("
            INSERT INTO notifications (user_id, type, title, message, related_id) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("isssi", $user_id, $type, $title, $message, $related_id);
        return $stmt->execute();
    }
    
    /**
     * 批量创建通知
     */
    public function createBulkNotification($user_ids, $type, $title, $message, $related_id = null) {
        $stmt = $this->conn->prepare("
            INSERT INTO notifications (user_id, type, title, message, related_id) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $success_count = 0;
        foreach ($user_ids as $user_id) {
            $stmt->bind_param("isssi", $user_id, $type, $title, $message, $related_id);
            if ($stmt->execute()) {
                $success_count++;
            }
        }
        return $success_count;
    }
    
    /**
     * 获取用户通知
     */
    public function getUserNotifications($user_id, $limit = 20, $unread_only = false) {
        $where_clause = "WHERE user_id = ?";
        if ($unread_only) {
            $where_clause .= " AND is_read = FALSE";
        }
        
        $stmt = $this->conn->prepare("
            SELECT * FROM notifications 
            {$where_clause}
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->bind_param("ii", $user_id, $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * 获取未读通知数量
     */
    public function getUnreadCount($user_id) {
        $stmt = $this->conn->prepare("
            SELECT COUNT(*) as count FROM notifications 
            WHERE user_id = ? AND is_read = FALSE
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        return $result['count'];
    }
    
    /**
     * 标记通知为已读
     */
    public function markAsRead($notification_id, $user_id) {
        $stmt = $this->conn->prepare("
            UPDATE notifications 
            SET is_read = TRUE 
            WHERE id = ? AND user_id = ?
        ");
        $stmt->bind_param("ii", $notification_id, $user_id);
        return $stmt->execute();
    }
    
    /**
     * 标记所有通知为已读
     */
    public function markAllAsRead($user_id) {
        $stmt = $this->conn->prepare("
            UPDATE notifications 
            SET is_read = TRUE 
            WHERE user_id = ? AND is_read = FALSE
        ");
        $stmt->bind_param("i", $user_id);
        return $stmt->execute();
    }
    
    /**
     * 删除通知
     */
    public function deleteNotification($notification_id, $user_id) {
        $stmt = $this->conn->prepare("
            DELETE FROM notifications 
            WHERE id = ? AND user_id = ?
        ");
        $stmt->bind_param("ii", $notification_id, $user_id);
        return $stmt->execute();
    }
    
    /**
     * 清空用户所有通知
     */
    public function clearAllNotifications($user_id) {
        $stmt = $this->conn->prepare("
            DELETE FROM notifications 
            WHERE user_id = ?
        ");
        $stmt->bind_param("i", $user_id);
        return $stmt->execute();
    }
    
    /**
     * 群组相关通知
     */
    public function notifyGroupInvite($user_id, $group_name, $group_id) {
        return $this->createNotification(
            $user_id,
            'group_invite',
            '群组邀请',
            "您被邀请加入群组 「{$group_name}」",
            $group_id
        );
    }
    
    public function notifyGroupApproved($user_id, $group_name, $group_id) {
        return $this->createNotification(
            $user_id,
            'group_approved',
            '申请通过',
            "您加入群组 「{$group_name}」 的申请已通过",
            $group_id
        );
    }
    
    public function notifyGroupRejected($user_id, $group_name, $group_id) {
        return $this->createNotification(
            $user_id,
            'group_rejected',
            '申请被拒',
            "您加入群组 「{$group_name}」 的申请被拒绝",
            $group_id
        );
    }
    
    public function notifyFilePinned($user_ids, $filename, $file_id) {
        return $this->createBulkNotification(
            $user_ids,
            'file_pinned',
            '文件置顶',
            "管理员将文件 「{$filename}」 设为置顶，请查看",
            $file_id
        );
    }
    
    public function notifyMemberRequest($admin_ids, $username, $group_name, $request_id) {
        return $this->createBulkNotification(
            $admin_ids,
            'member_request',
            '成员申请',
            "用户 「{$username}」 申请加入群组 「{$group_name}」",
            $request_id
        );
    }
    
    /**
     * 获取通知图标
     */
    public function getNotificationIcon($type) {
        $icons = [
            'group_invite' => '👥',
            'group_approved' => '✅',
            'group_rejected' => '❌',
            'file_pinned' => '📌',
            'member_request' => '👤',
            'system_message' => '🔔'
        ];
        return $icons[$type] ?? '🔔';
    }
    
    /**
     * 获取通知颜色类
     */
    public function getNotificationColor($type) {
        $colors = [
            'group_invite' => 'info',
            'group_approved' => 'success',
            'group_rejected' => 'danger',
            'file_pinned' => 'warning',
            'member_request' => 'info',
            'system_message' => 'primary'
        ];
        return $colors[$type] ?? 'info';
    }
}

// 全局通知系统实例
$notificationSystem = new NotificationSystem($conn);

/**
 * 快捷函数：创建通知
 */
function createNotification($user_id, $type, $title, $message, $related_id = null) {
    global $notificationSystem;
    return $notificationSystem->createNotification($user_id, $type, $title, $message, $related_id);
}

/**
 * 快捷函数：获取未读通知数量
 */
function getUnreadNotificationCount($user_id) {
    global $notificationSystem;
    return $notificationSystem->getUnreadCount($user_id);
}

/**
 * 快捷函数：获取用户通知
 */
function getUserNotifications($user_id, $limit = 20) {
    global $notificationSystem;
    return $notificationSystem->getUserNotifications($user_id, $limit);
}
?>
