<?php
session_start();
include 'db.php';
include_once 'languages.php';

// 检查用户是否已登录
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user']['id'];
$username = $_SESSION['user']['username'];
$user_role = $_SESSION['user']['role'];

// 获取当前主题设置
$current_theme = "light"; // 默认主题
$res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'theme_mode'");
if ($res && $row = $res->fetch_assoc()) {
    $current_theme = $row['setting_value'];
}

// 获取当前语言设置
$current_language = Language::getCurrentLang();

$message = "";
$message_type = "";

// 处理个人设置更新
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $new_username = trim($_POST['new_username'] ?? '');
        $new_email = trim($_POST['new_email'] ?? '');
        $new_password = trim($_POST['new_password'] ?? '');
        
        $fields = [];
        $params = [];
        $types = "";
        
        if (!empty($new_username) && $new_username !== $username) {
            $fields[] = "username = ?";
            $params[] = $new_username;
            $types .= "s";
        }
        
        if (!empty($new_email)) {
            $fields[] = "email = ?";
            $params[] = $new_email;
            $types .= "s";
        }
        
        if (!empty($new_password)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $fields[] = "password = ?";
            $params[] = $hashed_password;
            $types .= "s";
        }
        
        if (count($fields) > 0) {
            $sql = "UPDATE users SET " . implode(", ", $fields) . " WHERE id = ?";
            $params[] = $user_id;
            $types .= "i";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            
            if ($stmt->execute()) {
                // 更新session中的用户信息
                if (!empty($new_username)) {
                    $_SESSION['user']['username'] = $new_username;
                }
                if (!empty($new_email)) {
                    $_SESSION['user']['email'] = $new_email;
                }
                
                $message = "✅ " . Language::get('personal_settings_updated_successfully');
                $message_type = "success";
                
                // 刷新页面数据
                $username = $_SESSION['user']['username'];
            } else {
                $message = "❌ " . Language::get('update_failed') . "：" . $stmt->error;
                $message_type = "error";
            }
            $stmt->close();
        }
    }
    
    // 处理主题设置
    if (isset($_POST['change_theme'])) {
        $new_theme = $_POST['theme'];
        $valid_themes = ['light', 'dark'];
        
        if (in_array($new_theme, $valid_themes)) {
            $stmt = $conn->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES ('theme_mode', ?)");
            $stmt->bind_param("s", $new_theme);
            $stmt->execute();
            $current_theme = $new_theme;
            $message = "✅ " . Language::get('theme_changed_to') . "：" . ($new_theme === 'light' ? Language::get('light_theme') : Language::get('dark_theme'));
            $message_type = "success";
        }
    }
}

// 获取用户当前信息
$stmt = $conn->prepare("SELECT username, email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_info = $result->fetch_assoc();
$stmt->close();

$current_email = $user_info['email'] ?? '';
?>

<!DOCTYPE html>
<html lang="<?php echo Language::getCurrentLang(); ?>" data-theme="<?php echo $current_theme; ?>">
<head>
    <meta charset="UTF-8">
    <title>⚙️ <?php echo Language::get('settings'); ?> - <?php echo Language::get('cloud_system'); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link href="theme.css" rel="stylesheet">
    <style>
        * { 
            box-sizing: border-box; 
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-primary);
            margin: 0;
            padding: 30px;
            color: var(--text-primary);
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: var(--card-bg);
            border-radius: 20px;
            box-shadow: var(--card-shadow);
            overflow: hidden;
            border: 1px solid var(--border-color);
        }
        
        .header {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            margin: 0;
            font-size: 2em;
            font-weight: 700;
        }
        
        .header p {
            margin: 10px 0 0 0;
            opacity: 0.9;
        }
        
        .content {
            padding: 40px;
        }
        
        .section {
            margin-bottom: 40px;
            padding: 25px;
            background: var(--bg-secondary);
            border-radius: 16px;
            border: 1px solid var(--border-color);
        }
        
        .section h2 {
            margin: 0 0 20px 0;
            color: var(--text-primary);
            font-size: 1.5em;
            font-weight: 600;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            font-size: 15px;
            background: var(--input-bg);
            color: var(--text-primary);
            transition: all 0.3s ease;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(78, 154, 241, 0.1);
        }
        
        .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            font-size: 15px;
            background: var(--input-bg);
            color: var(--text-primary);
            cursor: pointer;
        }
        
        .btn {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(79, 172, 254, 0.3);
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(79, 172, 254, 0.4);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #667eea, #764ba2);
        }
        
        .btn-secondary:hover {
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }
        
        .message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .message.success {
            background: rgba(76, 175, 80, 0.1);
            color: #4caf50;
            border: 1px solid rgba(76, 175, 80, 0.3);
        }
        
        .message.error {
            background: rgba(244, 67, 54, 0.1);
            color: #f44336;
            border: 1px solid rgba(244, 67, 54, 0.3);
        }
        
        .back-btn {
            display: inline-block;
            background: linear-gradient(135deg, #9c27b0, #ba68c8);
            color: white;
            text-decoration: none;
            padding: 12px 24px;
            border-radius: 10px;
            font-weight: 600;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        
        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(156, 39, 176, 0.4);
        }
        
        .theme-preview {
            display: flex;
            gap: 20px;
            margin-top: 15px;
        }
        
        .theme-option {
            flex: 1;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.3s ease;
        }
        
        .theme-option.light {
            background: #ffffff;
            color: #333;
            border-color: #e0e0e0;
        }
        
        .theme-option.dark {
            background: #1a1a1a;
            color: var(--text-primary);
            border-color: #404040;
        }
        
        .theme-option:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }
        
        .theme-option.selected {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(78, 154, 241, 0.2);
        }
        
        .theme-option input[type="radio"] {
            display: none;
        }
        
        .theme-option .theme-icon {
            font-size: 2em;
            margin-bottom: 10px;
        }
        
        /* 语言选项样式 */
        .language-preview {
            display: flex;
            gap: 20px;
            margin-top: 15px;
        }
        
        .language-option {
            flex: 1;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.3s ease;
            background: var(--bg-secondary);
            color: var(--text-primary);
        }
        
        .language-option:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }
        
        .language-option.selected {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(78, 154, 241, 0.2);
        }
        
        .language-option .language-icon {
            font-size: 2em;
            margin-bottom: 10px;
        }
        
        @media (max-width: 768px) {
            body {
                padding: 20px;
            }
            
            .content {
                padding: 25px;
            }
            
            .theme-preview {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>⚙️ <?php echo Language::get('settings'); ?></h1>
            <p><?php echo Language::get('manage_your_personal_settings'); ?></p>
        </div>
        
        <div class="content">
            <a href="dashboard.php" class="back-btn">← <?php echo Language::get('back'); ?> <?php echo Language::get('dashboard'); ?></a>
            
            <?php if (!empty($message)): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <!-- 个人资料设置 -->
            <div class="section">
                <h2>👤 <?php echo Language::get('personal_profile_settings'); ?></h2>
                <form method="POST">
                    <div class="form-group">
                        <label for="new_username"><?php echo Language::get('username'); ?></label>
                        <input type="text" id="new_username" name="new_username" value="<?php echo htmlspecialchars($username); ?>" placeholder="<?php echo Language::get('enter_new_username'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="new_email"><?php echo Language::get('email'); ?></label>
                        <input type="email" id="new_email" name="new_email" value="<?php echo htmlspecialchars($current_email); ?>" placeholder="<?php echo Language::get('enter_new_email'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password"><?php echo Language::get('new_password'); ?></label>
                        <input type="password" id="new_password" name="new_password" placeholder="<?php echo Language::get('leave_empty_no_change'); ?>">
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn">💾 <?php echo Language::get('save_changes'); ?></button>
                </form>
            </div>
            
            <!-- 主题设置 -->
            <div class="section">
                <h2>🎨 <?php echo Language::get('theme_settings'); ?></h2>
                <div class="form-group">
                    <label><?php echo Language::get('select_theme'); ?></label>
                    <div class="theme-preview">
                        <label class="theme-option light <?php echo $current_theme === 'light' ? 'selected' : ''; ?>" data-theme="light">
                            <div class="theme-icon">☀️</div>
                            <div><?php echo Language::get('light_theme'); ?></div>
                        </label>
                        
                        <label class="theme-option dark <?php echo $current_theme === 'dark' ? 'selected' : ''; ?>" data-theme="dark">
                            <div class="theme-icon">🌙</div>
                            <div><?php echo Language::get('dark_theme'); ?></div>
                        </label>
                    </div>
                </div>
            </div>
            
            <!-- 语言设置 -->
            <div class="section">
                <h2>🌐 <?php echo Language::get('language_settings'); ?></h2>
                <div class="form-group">
                    <label><?php echo Language::get('select_language'); ?></label>
                    <div class="language-preview">
                        <label class="language-option <?php echo $current_language === 'zh' ? 'selected' : ''; ?>" data-language="zh">
                            <div class="language-icon">🇨🇳</div>
                            <div><?php echo Language::get('chinese'); ?></div>
                        </label>
                        
                        <label class="language-option <?php echo $current_language === 'en' ? 'selected' : ''; ?>" data-language="en">
                            <div class="language-icon">🇺🇸</div>
                            <div><?php echo Language::get('english'); ?></div>
                        </label>
                    </div>
                </div>
            </div>
            

        </div>
    </div>
    
    <script>
        // 主题选择交互 - 点击后立即切换
        document.querySelectorAll('.theme-option').forEach(option => {
            option.addEventListener('click', function() {
                const theme = this.getAttribute('data-theme');
                
                // 移除其他选项的选中状态
                document.querySelectorAll('.theme-option').forEach(opt => opt.classList.remove('selected'));
                // 添加当前选项的选中状态
                this.classList.add('selected');
                
                // 立即切换主题
                switchTheme(theme);
            });
        });
        
        // 语言选择交互 - 点击后立即切换
        document.querySelectorAll('.language-option').forEach(option => {
            option.addEventListener('click', function() {
                const language = this.getAttribute('data-language');
                
                // 移除其他选项的选中状态
                document.querySelectorAll('.language-option').forEach(opt => opt.classList.remove('selected'));
                // 添加当前选项的选中状态
                this.classList.add('selected');
                
                // 立即切换语言
                switchLanguage(language);
            });
        });
        
        // 切换主题函数
        function switchTheme(theme) {
            fetch('update_settings.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'change_theme=1&theme=' + encodeURIComponent(theme)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // 更新页面主题
                    document.documentElement.setAttribute('data-theme', theme);
                    
                    // 显示成功消息
                    showMessage('✅ ' + (theme === 'light' ? '<?php echo Language::get("theme_changed_to_light"); ?>' : '<?php echo Language::get("theme_changed_to_dark"); ?>'), 'success');
                } else {
                    showMessage('❌ <?php echo Language::get("theme_switch_failed"); ?>：' + (data.message || '<?php echo Language::get("unknown_error"); ?>'), 'error');
                }
            })
            .catch(error => {
                console.error('<?php echo Language::get("theme_switch_error"); ?>:', error);
                showMessage('❌ <?php echo Language::get("theme_switch_failed"); ?>：<?php echo Language::get("network_error"); ?>', 'error');
            });
        }
        
        // 切换语言函数
        function switchLanguage(language) {
            fetch('change_language.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'lang=' + encodeURIComponent(language)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // 显示成功消息
                    showMessage('✅ <?php echo Language::get("language_changed_to"); ?>：' + (language === 'zh' ? '<?php echo Language::get("chinese"); ?>' : '<?php echo Language::get("english"); ?>'), 'success');
                    
                    // 延迟刷新页面以应用新语言
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    showMessage('❌ <?php echo Language::get("language_switch_failed"); ?>：' + (data.message || '<?php echo Language::get("unknown_error"); ?>'), 'error');
                }
            })
            .catch(error => {
                console.error('<?php echo Language::get("language_switch_error"); ?>:', error);
                showMessage('❌ <?php echo Language::get("language_switch_failed"); ?>：<?php echo Language::get("network_error"); ?>', 'error');
            });
        }
        
        // 显示消息函数
        function showMessage(message, type) {
            // 移除现有消息
            const existingMessage = document.querySelector('.message');
            if (existingMessage) {
                existingMessage.remove();
            }
            
            // 创建新消息
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${type}`;
            messageDiv.textContent = message;
            
            // 插入到页面顶部
            const content = document.querySelector('.content');
            content.insertBefore(messageDiv, content.firstChild);
            
            // 3秒后自动移除消息
            setTimeout(() => {
                if (messageDiv.parentNode) {
                    messageDiv.remove();
                }
            }, 3000);
        }
    </script>
</body>
</html>
