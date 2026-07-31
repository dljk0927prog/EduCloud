<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>设置弹窗测试</title>
    <link href="theme.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Arial', sans-serif;
            padding: 20px;
            transition: all 0.3s ease;
        }
        
        .test-button {
            background: var(--gradient-primary);
            color: var(--button-text);
            border: none;
            padding: 15px 30px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            margin: 20px;
            transition: all 0.3s ease;
        }
        
        .test-button:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-medium);
        }
        
        .status {
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            font-weight: 500;
        }
        
        .status.info {
            background: rgba(33, 150, 243, 0.1);
            color: var(--info-color);
            border: 1px solid var(--info-color);
        }
        
        .status.success {
            background: rgba(76, 175, 80, 0.1);
            color: var(--success-color);
            border: 1px solid var(--success-color);
        }
    </style>
</head>
<body>
    <h1>设置弹窗功能测试</h1>
    
    <div class="status info">
        <strong>测试说明:</strong> 点击下方按钮测试设置弹窗功能
    </div>
    
    <button class="test-button" onclick="openSettingsModal()">⚙️ 打开设置弹窗</button>
    
    <div class="status success">
        <strong>功能包括:</strong>
        <ul>
            <li>🎨 主题切换（浅色/深色模式）</li>
            <li>🌐 语言切换（中文/英文）</li>
            <li>📱 响应式设计</li>
            <li>🔔 实时通知反馈</li>
        </ul>
    </div>
    
    <!-- 设置弹窗 -->
    <div id="settingsModal" class="modal-overlay">
        <div class="modal" onclick="event.stopPropagation()">
            <div class="modal-header">
                <h3 class="modal-title">⚙️ 设置</h3>
                <button class="close-btn" onclick="closeModal('settingsModal')">&times;</button>
            </div>
            
            <div class="settings-content">
                <!-- 主题设置 -->
                <div class="setting-section">
                    <h4 class="setting-title">🎨 主题设置</h4>
                    <div class="setting-options">
                        <label class="setting-option">
                            <input type="radio" name="theme" value="light" checked onchange="changeTheme('light')">
                            <span class="option-label">
                                <span class="option-icon">☀️</span>
                                <span class="option-text">浅色主题</span>
                            </span>
                        </label>
                        <label class="setting-option">
                            <input type="radio" name="theme" value="dark" onchange="changeTheme('dark')">
                            <span class="option-label">
                                <span class="option-icon">🌙</span>
                                <span class="option-text">深色主题</span>
                            </span>
                        </label>
                    </div>
                </div>
                
                <!-- 语言设置 -->
                <div class="setting-section">
                    <h4 class="setting-title">🌐 语言设置</h4>
                    <div class="setting-options">
                        <label class="setting-option">
                            <input type="radio" name="language" value="zh" checked onchange="changeLanguage('zh')">
                            <span class="option-label">
                                <span class="option-icon">🇨🇳</span>
                                <span class="option-text">简体中文</span>
                            </span>
                        </label>
                        <label class="setting-option">
                            <input type="radio" name="language" value="en" onchange="changeLanguage('en')">
                            <span class="option-label">
                                <span class="option-icon">🇺🇸</span>
                                <span class="option-text">English</span>
                            </span>
                        </label>
                    </div>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn-secondary" onclick="closeModal('settingsModal')">关闭</button>
            </div>
        </div>
    </div>
    
    <script>
        // 弹窗控制函数
        function openSettingsModal() {
            document.getElementById('settingsModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            document.body.style.overflow = 'auto';
        }
        
        // 主题切换函数
        async function changeTheme(theme) {
            try {
                // 应用新主题
                document.documentElement.setAttribute('data-theme', theme);
                document.body.setAttribute('data-theme', theme);
                
                // 保存到本地存储
                localStorage.setItem('theme', theme);
                
                // 显示成功消息
                showNotification('主题已切换为: ' + (theme === 'light' ? '浅色模式' : '深色模式'), 'success');
            } catch (error) {
                console.error('Theme change error:', error);
                showNotification('主题切换出错', 'error');
            }
        }
        
        // 语言切换函数
        async function changeLanguage(lang) {
            try {
                // 显示成功消息
                showNotification('语言已切换为: ' + (lang === 'zh' ? '简体中文' : 'English'), 'success');
                
                // 延迟刷新页面以应用新语言
                setTimeout(() => {
                    location.reload();
                }, 1000);
            } catch (error) {
                console.error('Language change error:', error);
                showNotification('语言切换出错', 'error');
            }
        }
        
        // 显示通知消息
        function showNotification(message, type = 'info') {
            // 创建通知元素
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.innerHTML = `
                <div class="notification-content">
                    <span class="notification-icon">${type === 'success' ? '✅' : type === 'error' ? '❌' : 'ℹ️'}</span>
                    <span class="notification-message">${message}</span>
                </div>
            `;
            
            // 添加到页面
            document.body.appendChild(notification);
            
            // 显示动画
            setTimeout(() => {
                notification.classList.add('show');
            }, 100);
            
            // 自动隐藏
            setTimeout(() => {
                notification.classList.remove('show');
                setTimeout(() => {
                    notification.remove();
                }, 300);
            }, 3000);
        }
        
        // 事件监听器
        document.addEventListener('DOMContentLoaded', function() {
            // 设置弹窗事件监听器
            document.getElementById('settingsModal').addEventListener('click', function(e) {
                if (e.target === this) {
                    closeModal('settingsModal');
                }
            });
            
            // ESC键关闭弹窗
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeModal('settingsModal');
                }
            });
        });
    </script>
    
    <!-- 引入主题切换器 -->
    <script src="theme_switcher.js"></script>
</body>
</html>
