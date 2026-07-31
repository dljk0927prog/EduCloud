<?php
// User Manual 按钮组件
// 使用方法：在任何页面中包含此文件即可添加 User Manual 按钮

// 确保语言系统可用
if (!class_exists('Language')) {
    include_once 'languages.php';
}

// 获取当前页面名称
$current_page = basename($_SERVER['PHP_SELF'], '.php');

// 根据用户角色确定按钮样式
$user_role = isset($_SESSION['user']['role']) ? $_SESSION['user']['role'] : 'user';
$is_admin = ($user_role === 'admin');

// 按钮样式（可以通过CSS变量自定义）
$button_style = "
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    color: white;
    border: none;
    border-radius: 25px;
    padding: 12px 20px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    box-shadow: 0 4px 15px rgba(79, 70, 229, 0.3);
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    border: 2px solid rgba(255, 255, 255, 0.2);
";

// 悬停效果样式
$hover_style = "
    .user-manual-btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 20px rgba(79, 70, 229, 0.4);
        background: linear-gradient(135deg, #6366f1, #8b5cf6);
    }
    
    .user-manual-btn:active {
        transform: translateY(-1px);
    }
    
    /* 深色模式适配 */
    [data-theme='dark'] .user-manual-btn {
        background: var(--gradient-primary);
        border: 2px solid rgba(255, 255, 255, 0.2);
    }
    
    [data-theme='dark'] .user-manual-btn:hover {
        border: 2px solid rgba(255, 255, 255, 0.3);
    }
    
    /* 响应式设计 */
    @media (max-width: 1024px) {
        .user-manual-btn {
            right: 15px;
        }
    }
    
    @media (max-width: 768px) {
        .user-manual-btn {
            top: 80px;
            right: 15px;
            padding: 10px 16px;
            font-size: 13px;
        }
    }
    
    @media (max-width: 480px) {
        .user-manual-btn {
            padding: 8px 12px;
            font-size: 12px;
        }
        
        .user-manual-btn .btn-text {
            display: none;
        }
    }
";

// 输出样式
echo "<style>" . $hover_style . "</style>";

// 输出按钮
?>
<a href="user_manual.php?page=<?php echo urlencode($current_page); ?>&role=<?php echo urlencode($user_role); ?>" 
   target="_blank" 
   class="user-manual-btn" 
   style="<?php echo $button_style; ?>"
   title="<?php echo Language::get('user_manual'); ?>">
    <span>📘</span>
    <span class="btn-text"><?php echo Language::get('user_manual'); ?></span>
</a>

<script>
// User Manual 按钮交互增强
document.addEventListener('DOMContentLoaded', function() {
    const manualBtn = document.querySelector('.user-manual-btn');
    
    if (manualBtn) {
        // 添加脉冲动画（首次访问提示）
        const hasSeenManual = localStorage.getItem('hasSeenManual_<?php echo $current_page; ?>');
        
        if (!hasSeenManual) {
            manualBtn.style.animation = 'pulse 2s infinite';
            
            // 点击后停止脉冲动画
            manualBtn.addEventListener('click', function() {
                localStorage.setItem('hasSeenManual_<?php echo $current_page; ?>', 'true');
                manualBtn.style.animation = 'none';
            });
            
            // 5秒后自动停止脉冲动画
            setTimeout(function() {
                manualBtn.style.animation = 'none';
            }, 10000);
        }
        
        // 键盘快捷键支持 (F1)
        document.addEventListener('keydown', function(e) {
            if (e.key === 'F1') {
                e.preventDefault();
                manualBtn.click();
            }
        });
    }
});
</script>

<style>
@keyframes pulse {
    0% {
        box-shadow: 0 0 0 0 rgba(var(--accent-rgb), 0.7);
    }
    70% {
        box-shadow: 0 0 0 10px rgba(var(--accent-rgb), 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(var(--accent-rgb), 0);
    }
}
</style>
