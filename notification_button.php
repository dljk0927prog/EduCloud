<?php
// 通知按钮组件
if (!isset($_SESSION['user'])) {
    return; // 未登录用户不显示通知
}

if (!class_exists('Language')) {
    include_once 'languages.php';
}

include_once 'notification_system.php';

$user_id = $_SESSION['user']['id'];
$unread_count = getUnreadNotificationCount($user_id);
$notifications = getUserNotifications($user_id, 10);
?>

<style>
.notification-container {
    position: absolute;
    top: 20px;
    right: 280px;
    z-index: 9998;
}

.notification-btn {
    background: linear-gradient(135deg, #f59e0b, #f97316);
    color: white;
    border: none;
    border-radius: 50%;
    width: 50px;
    height: 50px;
    font-size: 20px;
    cursor: pointer;
    box-shadow: 0 4px 15px rgba(245, 158, 11, 0.3);
    transition: all 0.3s ease;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2px solid rgba(255, 255, 255, 0.2);
}

.notification-btn:hover {
    transform: translateY(-3px) scale(1.05);
    box-shadow: 0 6px 20px rgba(245, 158, 11, 0.4);
    background: linear-gradient(135deg, #fbbf24, #fb923c);
}

.notification-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: #ff4757;
    color: white;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    font-size: 11px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    animation: pulse 2s infinite;
    box-shadow: 0 2px 8px rgba(255, 71, 87, 0.4);
}

.notification-dropdown {
    position: absolute;
    top: 60px;
    left: 0;
    width: 350px;
    max-height: 400px;
    background: var(--card-bg);
    border-radius: 16px;
    box-shadow: var(--shadow-extra);
    border: 2px solid var(--border-color);
    overflow: hidden;
    display: none;
    animation: slideDown 0.3s ease;
    backdrop-filter: blur(20px);
}

.notification-header {
    padding: 20px;
    border-bottom: 2px solid var(--border-color);
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: var(--gradient-card);
}

.notification-title {
    font-weight: 600;
    color: var(--text-primary);
    font-size: 16px;
}

.mark-all-read {
    background: var(--gradient-primary);
    color: var(--button-text);
    border: none;
    border-radius: 8px;
    padding: 6px 12px;
    font-size: 12px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.mark-all-read:hover {
    transform: scale(1.05);
}

.notification-list {
    max-height: 300px;
    overflow-y: auto;
    padding: 0;
}

.notification-item {
    padding: 16px 20px;
    border-bottom: 1px solid var(--border-color);
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
}

.notification-item:hover {
    background: var(--bg-hover);
}

.notification-item.unread {
    background: rgba(var(--accent-rgb), 0.05);
    border-left: 4px solid var(--accent-color);
}

.notification-item.unread::before {
    content: '';
    position: absolute;
    top: 20px;
    left: 20px;
    width: 8px;
    height: 8px;
    background: var(--accent-color);
    border-radius: 50%;
    animation: glow 2s infinite;
}

.notification-content {
    display: flex;
    align-items: flex-start;
    gap: 12px;
}

.notification-icon {
    font-size: 18px;
    margin-top: 2px;
}

.notification-text {
    flex: 1;
}

.notification-text h4 {
    margin: 0 0 4px 0;
    font-size: 14px;
    font-weight: 600;
    color: var(--text-primary);
}

.notification-text p {
    margin: 0;
    font-size: 13px;
    color: var(--text-secondary);
    line-height: 1.4;
}

.notification-time {
    font-size: 11px;
    color: var(--text-secondary);
    margin-top: 6px;
}

.notification-empty {
    padding: 40px 20px;
    text-align: center;
    color: var(--text-secondary);
}

.notification-empty-icon {
    font-size: 32px;
    margin-bottom: 12px;
    opacity: 0.5;
}

/* 动画 */
@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes pulse {
    0%, 100% {
        transform: scale(1);
    }
    50% {
        transform: scale(1.1);
    }
}

@keyframes glow {
    0%, 100% {
        opacity: 1;
    }
    50% {
        opacity: 0.5;
    }
}

/* 深色模式 */
[data-theme="dark"] .notification-dropdown {
    background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
    border: 2px solid #404040;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.8),
                0 0 0 1px rgba(255, 255, 255, 0.1);
}

[data-theme="dark"] .notification-header {
    background: linear-gradient(135deg, #333333, #262626);
}

[data-theme="dark"] .notification-item.unread {
    background: rgba(99, 179, 237, 0.1);
}

/* 响应式设计 */
@media (max-width: 1024px) {
    .notification-container {
        right: 135px;
    }
}

@media (max-width: 768px) {
    .notification-container {
        top: 20px;
        right: 75px;
    }
    
    .notification-btn {
        width: 45px;
        height: 45px;
        font-size: 18px;
    }
    
    .notification-dropdown {
        width: 300px;
    }
}

@media (max-width: 480px) {
    .notification-dropdown {
        width: calc(100vw - 40px);
        left: -10px;
    }
}
</style>

<div class="notification-container">
    <button class="notification-btn" onclick="goToNotifications()" title="<?php echo Language::get('notification_center'); ?>">
        🔔
        <?php if ($unread_count > 0): ?>
        <span class="notification-badge"><?= $unread_count > 99 ? '99+' : $unread_count ?></span>
        <?php endif; ?>
    </button>
    
    <div class="notification-dropdown" id="notificationDropdown">
        <div class="notification-header">
            <span class="notification-title">🔔 <?php echo Language::get('notification_center'); ?></span>
            <?php if ($unread_count > 0): ?>
            <button class="mark-all-read" onclick="markAllAsRead()"><?php echo Language::get('mark_all_as_read'); ?></button>
            <?php endif; ?>
        </div>
        
        <div class="notification-list">
            <?php if (empty($notifications)): ?>
            <div class="notification-empty">
                <div class="notification-empty-icon">🔕</div>
                <p><?php echo Language::get('no_notifications'); ?></p>
            </div>
            <?php else: ?>
                <?php foreach ($notifications as $notification): ?>
                <div class="notification-item <?= $notification['is_read'] ? '' : 'unread' ?>" 
                     onclick="markAsRead(<?= $notification['id'] ?>)" 
                     data-id="<?= $notification['id'] ?>">
                    <div class="notification-content">
                        <span class="notification-icon">
                            <?= $notificationSystem->getNotificationIcon($notification['type']) ?>
                        </span>
                        <div class="notification-text">
                            <h4><?= htmlspecialchars($notification['title']) ?></h4>
                            <p><?= htmlspecialchars($notification['message']) ?></p>
                            <div class="notification-time">
                                <?= date('Y-m-d H:i', strtotime($notification['created_at'])) ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
let notificationDropdown = null;

document.addEventListener('DOMContentLoaded', function() {
    notificationDropdown = document.getElementById('notificationDropdown');
    
    // 点击外部关闭通知下拉
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.notification-container')) {
            hideNotifications();
        }
    });
});

function goToNotifications() {
    window.location.href = 'notifications.php';
}

function toggleNotifications() {
    if (notificationDropdown.style.display === 'block') {
        hideNotifications();
    } else {
        showNotifications();
    }
}

function showNotifications() {
    notificationDropdown.style.display = 'block';
}

function hideNotifications() {
    notificationDropdown.style.display = 'none';
}

function markAsRead(notificationId) {
    fetch('notification_api.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'mark_read',
            notification_id: notificationId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // 更新UI
            const item = document.querySelector(`[data-id="${notificationId}"]`);
            if (item) {
                item.classList.remove('unread');
            }
            updateBadgeCount();
        }
    })
    .catch(error => console.error('Error:', error));
}

function markAllAsRead() {
    fetch('notification_api.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'mark_all_read'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // 更新UI
            document.querySelectorAll('.notification-item.unread').forEach(item => {
                item.classList.remove('unread');
            });
            document.querySelector('.mark-all-read')?.remove();
            updateBadgeCount();
        }
    })
    .catch(error => console.error('Error:', error));
}

function updateBadgeCount() {
    fetch('notification_api.php?action=get_count')
    .then(response => response.json())
    .then(data => {
        const badge = document.querySelector('.notification-badge');
        if (data.count > 0) {
            if (badge) {
                badge.textContent = data.count > 99 ? '99+' : data.count;
            } else {
                // 创建新徽章
                const btn = document.querySelector('.notification-btn');
                const newBadge = document.createElement('span');
                newBadge.className = 'notification-badge';
                newBadge.textContent = data.count > 99 ? '99+' : data.count;
                btn.appendChild(newBadge);
            }
        } else {
            if (badge) {
                badge.remove();
            }
        }
    })
    .catch(error => console.error('Error:', error));
}

// 定期检查新通知
setInterval(updateBadgeCount, 30000); // 每30秒检查一次
</script>
