<?php
// 顶部按钮容器组件
if (!isset($_SESSION['user'])) {
    return; // 未登录用户不显示
}
?>

<style>
.top-buttons-container {
    position: relative;
    width: 100%;
    height: 0;
    z-index: 10000;
    pointer-events: none;
}

.top-buttons-container > * {
    pointer-events: all;
}

/* 确保按钮在页面顶部正确定位 */
body {
    position: relative;
}

/* 顶部按钮布局样式 */
.top-buttons-wrapper {
    position: absolute;
    top: 20px;
    right: 20px;
    z-index: 10000;
    display: flex;
    flex-direction: column;
    gap: 12px;
    align-items: flex-end;
}

.top-row {
    display: flex;
    gap: 12px;
    align-items: center;
}

.bottom-row {
    display: flex;
    gap: 12px;
    align-items: center;
}

/* 设置和登出按钮样式 */
.settings-btn, .logout-btn {
    background: linear-gradient(135deg, #9c27b0, #ba68c8);
    color: white;
    border: none;
    border-radius: 25px;
    padding: 10px 16px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    box-shadow: 0 4px 15px rgba(156, 39, 176, 0.3);
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-block;
    border: 2px solid rgba(255, 255, 255, 0.2);
    font-family: inherit;
}

.settings-btn:hover, .logout-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(156, 39, 176, 0.4);
    background: linear-gradient(135deg, #ab47bc, #ce93d8);
}

.logout-btn {
    background: linear-gradient(135deg, #ff4b4b, #ff6f61);
    box-shadow: 0 4px 15px rgba(255, 77, 77, 0.4);
}

.logout-btn:hover {
    box-shadow: 0 6px 20px rgba(255, 77, 77, 0.5);
    background: linear-gradient(135deg, #ff6b6b, #ff8a80);
}

/* 响应式设计 */
@media (max-width: 768px) {
    .top-buttons-wrapper {
        top: 15px;
        right: 15px;
        gap: 8px;
    }
    
    .top-row, .bottom-row {
        gap: 8px;
    }
    
    .settings-btn, .logout-btn {
        padding: 8px 12px;
        font-size: 13px;
    }
}

@media (max-width: 480px) {
    .top-buttons-wrapper {
        top: 10px;
        right: 10px;
    }
    
    .settings-btn, .logout-btn {
        padding: 6px 10px;
        font-size: 12px;
    }
}
</style>

<div class="top-buttons-container">
    <div class="top-buttons-wrapper">
        <!-- 上面一行：手册、通知、个人资料三个按钮 -->
        <div class="top-row">
            <!-- User Manual 按钮 -->
            <?php include 'user_manual_button.php'; ?>
            
            <!-- 通知按钮 -->
            <?php include 'notification_button.php'; ?>
            
            <!-- Profile 按钮 -->
            <?php include 'profile_button.php'; ?>
        </div>
        
        <!-- 下面一行：设置和登出按钮 -->
        <div class="bottom-row">
            <button type="button" class="settings-btn" onclick="openSettingsModal()">
                ⚙️ <?php echo Language::get('settings'); ?>
            </button>
            <a href="logout.php" class="logout-btn">
                🚪 <?php echo Language::get('logout'); ?>
            </a>
        </div>
    </div>
</div>
