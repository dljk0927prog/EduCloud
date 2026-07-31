<?php
// Profile 按钮组件
if (!isset($_SESSION['user'])) {
    return; // 未登录用户不显示
}

if (!class_exists('Language')) {
    include_once 'languages.php';
}

$username = $_SESSION['user']['username'];
$user_role = $_SESSION['user']['role'];
?>

<style>
.profile-container {
    position: absolute;
    top: 20px;
    right: 180px;
    z-index: 9997;
}

.profile-btn {
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    border: none;
    border-radius: 50%;
    width: 50px;
    height: 50px;
    font-size: 20px;
    cursor: pointer;
    box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
    transition: all 0.3s ease;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2px solid rgba(255, 255, 255, 0.2);
}

.profile-btn:hover {
    transform: translateY(-3px) scale(1.05);
    box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
    background: linear-gradient(135deg, #34d399, #10b981);
}

.profile-dropdown {
    position: absolute;
    top: 60px;
    left: 0;
    width: 280px;
    background: var(--card-bg);
    border-radius: 16px;
    box-shadow: var(--shadow-extra);
    border: 2px solid var(--border-color);
    overflow: hidden;
    display: none;
    animation: slideDown 0.3s ease;
    backdrop-filter: blur(20px);
}

.profile-header {
    padding: 20px;
    background: var(--gradient-card);
    border-bottom: 2px solid var(--border-color);
}

.profile-user-info {
    display: flex;
    align-items: center;
    gap: 12px;
}

.profile-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: var(--gradient-primary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    font-weight: 600;
    color: var(--button-text);
}

.profile-details h4 {
    margin: 0;
    font-size: 16px;
    font-weight: 600;
    color: var(--text-primary);
}

.profile-role {
    font-size: 12px;
    color: var(--text-secondary);
    margin-top: 2px;
}

.profile-menu {
    padding: 10px 0;
}

.profile-menu-item {
    display: block;
    padding: 12px 20px;
    color: var(--text-primary);
    text-decoration: none;
    transition: all 0.3s ease;
    border: none;
    background: none;
    width: 100%;
    text-align: left;
    cursor: pointer;
    font-size: 14px;
    font-family: inherit;
}

.profile-menu-item:hover {
    background: var(--bg-hover);
}

.profile-menu-item i {
    margin-right: 10px;
    width: 16px;
    text-align: center;
}

.profile-separator {
    height: 1px;
    background: var(--border-color);
    margin: 5px 0;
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

/* 深色模式 */
[data-theme="dark"] .profile-dropdown {
    background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
    border: 2px solid #404040;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.8),
                0 0 0 1px rgba(255, 255, 255, 0.1);
}

[data-theme="dark"] .profile-header {
    background: linear-gradient(135deg, #333333, #262626);
}

/* 响应式设计 */
@media (max-width: 1024px) {
    .profile-container {
        right: 195px;
    }
}

@media (max-width: 768px) {
    .profile-container {
        top: 20px;
        right: 135px;
    }
    
    .profile-btn {
        width: 45px;
        height: 45px;
        font-size: 18px;
    }
    
    .profile-dropdown {
        width: 250px;
    }
}

@media (max-width: 480px) {
    .profile-dropdown {
        width: calc(100vw - 40px);
        left: -10px;
    }
}
</style>

<div class="profile-container">
    <button class="profile-btn" onclick="toggleProfile()" title="<?php echo Language::get('profile_title'); ?>">
        👤
    </button>
    
    <div class="profile-dropdown" id="profileDropdown">
        <div class="profile-header">
            <div class="profile-user-info">
                <div class="profile-avatar">
                    <?php echo strtoupper(mb_substr($username, 0, 1)); ?>
                </div>
                <div class="profile-details">
                    <h4><?php echo htmlspecialchars($username); ?></h4>
                    <div class="profile-role">
                        <?php echo $user_role === 'admin' ? '👑 ' . Language::get('role_admin') : '👤 ' . Language::get('role_user'); ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="profile-menu">
            <a href="profile.php" class="profile-menu-item">
                <i>✏️</i>
                <?php echo Language::get('edit_profile'); ?>
            </a>
            
            <button type="button" class="profile-menu-item" onclick="hideProfile(); openSettingsModal();">
                <i>⚙️</i>
                <?php echo $user_role === 'admin' ? Language::get('system_admin_settings') : Language::get('settings'); ?>
            </button>
            
            <?php if ($user_role === 'admin'): ?>
            <div class="profile-separator"></div>
            <a href="admin_dashboard.php" class="profile-menu-item">
                <i>👑</i>
                <?php echo Language::get('admin_panel'); ?>
            </a>
            <?php endif; ?>
            
            <div class="profile-separator"></div>
            
            <a href="logout.php" class="profile-menu-item" style="color: var(--danger-color);">
                <i>🚪</i>
                <?php echo Language::get('logout'); ?>
            </a>
        </div>
    </div>
</div>

<script>
let profileDropdown = null;

document.addEventListener('DOMContentLoaded', function() {
    profileDropdown = document.getElementById('profileDropdown');
    
    // 点击外部关闭个人资料下拉
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.profile-container')) {
            hideProfile();
        }
    });
});

function toggleProfile() {
    if (profileDropdown.style.display === 'block') {
        hideProfile();
    } else {
        showProfile();
    }
}

function showProfile() {
    profileDropdown.style.display = 'block';
}

function hideProfile() {
    profileDropdown.style.display = 'none';
}
</script>
