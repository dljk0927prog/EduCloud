<?php
session_start();
include "db.php";
include_once "notification_system.php";

// 获取当前主题设置
$current_theme = "light"; // 默认主题
$res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'theme_mode'");
if ($res && $row = $res->fetch_assoc()) {
    $current_theme = $row['setting_value'];
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$user = $_SESSION['user'];
$user_id = $user['id'];
$username = $user['username'];

// 处理通知操作
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && isset($_POST['notification_id'])) {
        $action = $_POST['action'];
        $notification_id = intval($_POST['notification_id']);
        
        if ($action === 'mark_read') {
            $notificationSystem->markAsRead($notification_id, $user_id);
        } elseif ($action === 'delete') {
            $notificationSystem->deleteNotification($notification_id, $user_id);
        } elseif ($action === 'mark_all_read') {
            $notificationSystem->markAllAsRead($user_id);
        }
        
        // 重定向以避免重复提交
        header("Location: notifications.php");
        exit();
    }
}

// 获取用户通知
$notifications = $notificationSystem->getUserNotifications($user_id, 50);
$unread_count = $notificationSystem->getUnreadCount($user_id);

// 返回链接
// 根据角色设置正确的仪表板链接
switch ($user['role']) {
    case 'admin':
        $dashboardLink = 'admin_dashboard.php';
        break;
    case 'teacher':
        $dashboardLink = 'teacher_dashboard.php';
        break;
    case 'principal':
        $dashboardLink = 'principal_dashboard.php';
        break;
    default:
        $dashboardLink = 'dashboard.php';
        break;
}
?>
<!DOCTYPE html>
<html lang="zh-CN" data-theme="<?php echo $current_theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🔔 通知中心</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="theme.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body { 
            font-family: 'Poppins', sans-serif; 
            background: var(--bg-gradient-primary); 
            color: var(--text-primary);
            padding: 40px 20px;
            transition: all 0.3s ease;
            min-height: 100vh;
            line-height: 1.6;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            animation: fadeInUp 0.8s ease-out;
        }

        /* 顶部导航栏 */
        .top-nav { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 40px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .btn { 
            background: var(--gradient-secondary);
            color: var(--button-text);
            padding: 12px 24px;
            border: none; 
            border-radius: 12px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: var(--shadow-medium);
            font-size: 14px;
        }

        .btn:hover { 
            transform: translateY(-2px);
            box-shadow: var(--shadow-large);
        }

        .btn-primary {
            background: var(--gradient-primary);
        }

        .btn-success { 
            background: var(--gradient-success); 
        }

        .btn-danger {
            background: var(--gradient-danger);
        }

        /* 页面标题 */
        .page-title {
            font-size: 28px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* 通知统计 */
        .notification-stats {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .stat-card {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 20px;
            box-shadow: var(--shadow-card);
            border: 1px solid var(--border-color);
            flex: 1;
            min-width: 200px;
            text-align: center;
        }

        .stat-number {
            font-size: 32px;
            font-weight: 700;
            color: var(--accent-color);
            margin-bottom: 8px;
        }

        .stat-label {
            color: var(--text-secondary);
            font-size: 14px;
        }

        /* 通知列表 */
        .notification-list {
            background: var(--card-bg);
            border-radius: 20px;
            box-shadow: var(--shadow-card);
            border: 1px solid var(--border-color);
            overflow: hidden;
        }

        .notification-item {
            padding: 20px;
            border-bottom: 1px solid var(--border-color);
            transition: all 0.3s ease;
            display: flex;
            align-items: flex-start;
            gap: 16px;
        }

        .notification-item:last-child {
            border-bottom: none;
        }

        .notification-item:hover {
            background: var(--bg-hover);
        }

        .notification-item.unread {
            background: rgba(var(--accent-rgb), 0.05);
            border-left: 4px solid var(--accent-color);
        }

        .notification-icon {
            font-size: 24px;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: var(--gradient-card);
            flex-shrink: 0;
        }

        .notification-content {
            flex: 1;
        }

        .notification-title {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 8px;
            font-size: 16px;
        }

        .notification-message {
            color: var(--text-secondary);
            margin-bottom: 12px;
            line-height: 1.5;
        }

        .notification-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
            color: var(--text-secondary);
        }

        .notification-time {
            color: var(--text-secondary);
        }

        .notification-actions {
            display: flex;
            gap: 8px;
            margin-top: 12px;
        }

        .action-btn {
            background: var(--gradient-secondary);
            color: var(--button-text);
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .action-btn:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow-medium);
        }

        .btn-accept {
            background: var(--gradient-success);
        }

        .btn-decline {
            background: var(--gradient-danger);
        }

        /* 空状态 */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-secondary);
        }

        .empty-icon {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        /* 动画 */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* 响应式设计 */
        @media (max-width: 768px) {
            body {
                padding: 20px 15px;
            }

            .top-nav {
                flex-direction: column;
                align-items: stretch;
            }

            .notification-stats {
                flex-direction: column;
            }

            .stat-card {
                min-width: auto;
            }

            .notification-item {
                flex-direction: column;
                gap: 12px;
            }

            .notification-actions {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- 顶部导航 -->
        <div class="top-nav">
            <a href="<?= $dashboardLink ?>" class="btn">
                <span>←</span>
                <span>返回仪表板</span>
            </a>
            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                <?php if ($unread_count > 0): ?>
                <form method="post" style="display: inline;">
                    <input type="hidden" name="action" value="mark_all_read">
                    <button type="submit" class="btn btn-success">
                        <span>✅</span>
                        <span>全部标记为已读</span>
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- 页面标题 -->
        <h1 class="page-title">
            <span>🔔</span>
            <span>通知中心</span>
        </h1>

        <!-- 通知统计 -->
        <div class="notification-stats">
            <div class="stat-card">
                <div class="stat-number"><?= count($notifications) ?></div>
                <div class="stat-label">总通知数</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $unread_count ?></div>
                <div class="stat-label">未读通知</div>
            </div>
        </div>

        <!-- 通知列表 -->
        <div class="notification-list">
            <?php if (empty($notifications)): ?>
            <div class="empty-state">
                <div class="empty-icon">🔔</div>
                <h3>暂无通知</h3>
                <p>您还没有收到任何通知</p>
            </div>
            <?php else: ?>
                <?php foreach ($notifications as $notification): ?>
                <div class="notification-item <?= !$notification['is_read'] ? 'unread' : '' ?>">
                    <div class="notification-icon">
                        <?= $notificationSystem->getNotificationIcon($notification['type']) ?>
                    </div>
                    
                    <div class="notification-content">
                        <div class="notification-title"><?= htmlspecialchars($notification['title']) ?></div>
                        <div class="notification-message"><?= htmlspecialchars($notification['message']) ?></div>
                        
                        <div class="notification-actions">
                            <?php if (!$notification['is_read']): ?>
                            <form method="post" style="display: inline;">
                                <input type="hidden" name="action" value="mark_read">
                                <input type="hidden" name="notification_id" value="<?= $notification['id'] ?>">
                                <button type="submit" class="action-btn">✅ 标记已读</button>
                            </form>
                            <?php endif; ?>
                            
                            <?php if ($notification['type'] === 'group_invite' && $notification['related_id']): ?>
                            <a href="group_view.php?group_id=<?= $notification['related_id'] ?>" class="action-btn btn-accept">
                                👥 查看群组
                            </a>
                            <?php endif; ?>
                            
                            <form method="post" style="display: inline;" onsubmit="return confirm('确定要删除这条通知吗？')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="notification_id" value="<?= $notification['id'] ?>">
                                <button type="submit" class="action-btn btn-decline">🗑️ 删除</button>
                            </form>
                        </div>
                        
                        <div class="notification-meta">
                            <span class="notification-time">
                                <?= date('Y-m-d H:i', strtotime($notification['created_at'])) ?>
                            </span>
                            <?php if (!$notification['is_read']): ?>
                            <span style="color: var(--accent-color); font-weight: 500;">● 未读</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- 引入主题切换器 -->
    <script src="theme_switcher.js"></script>
</body>
</html>
