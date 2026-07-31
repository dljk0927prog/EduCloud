<?php
session_start();
include 'db.php';
include_once 'languages.php';

// 管理员权限检查
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "";

// 处理语言设置提交
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_language'])) {
    $new_lang = $_POST['language'];
    $available_langs = Language::getAvailableLanguages();
    
    if (in_array($new_lang, $available_langs)) {
        Language::setLanguage($new_lang);
        $message = Language::get('language_changed_successfully');
        $message_type = "success";
    } else {
        $message = Language::get('invalid_language_selection');
        $message_type = "error";
    }
}

// 处理夜视模式设置提交
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_theme'])) {
    $new_theme = $_POST['theme'];
    $valid_themes = ['light', 'dark'];
    
    if (in_array($new_theme, $valid_themes)) {
        $stmt = $conn->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES ('theme_mode', ?)");
        $stmt->bind_param("s", $new_theme);
        $stmt->execute();
        $message = "✅ " . Language::get('theme_changed_successfully');
        $message_type = "success";
    } else {
        $message = "❌ " . Language::get('invalid_theme_selection');
        $message_type = "error";
    }
}

// 创建 settings 表（仅一次）
$conn->query("CREATE TABLE IF NOT EXISTS settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE,
    setting_value TEXT
)");

// 处理背景图片提交
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['change_language']) && !isset($_POST['change_theme'])) {
    if (isset($_FILES['bg_image']) && $_FILES['bg_image']['error'] === 0) {
        $targetDir = "uploads/";
        if (!is_dir($targetDir)) mkdir($targetDir);
        $filename = basename($_FILES['bg_image']['name']);
        $targetFile = $targetDir . $filename;

        if (move_uploaded_file($_FILES['bg_image']['tmp_name'], $targetFile)) {
            $stmt = $conn->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES ('background_image', ?)");
            $stmt->bind_param("s", $targetFile);
            $stmt->execute();
            $message = "✅ " . Language::get('background_uploaded');
            $message_type = "success";
        } else {
            $message = "❌ " . Language::get('upload_failed');
            $message_type = "error";
        }
    } elseif (!empty($_POST['image_url'])) {
        $imageUrl = trim($_POST['image_url']);
        $stmt = $conn->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES ('background_image', ?)");
        $stmt->bind_param("s", $imageUrl);
        $stmt->execute();
        $message = "✅ " . Language::get('background_saved');
        $message_type = "success";
    }
}

// 获取当前设置
$current = "";
$res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'background_image'");
if ($row = $res->fetch_assoc()) {
    $current = $row['setting_value'];
}

// 获取当前主题设置
$current_theme = "light"; // 默认主题
$res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'theme_mode'");
if ($row = $res->fetch_assoc()) {
    $current_theme = $row['setting_value'];
}

// 获取当前语言信息
$current_lang = Language::getCurrentLang();
$browser_langs = Language::getBrowserLanguages();
$available_langs = Language::getAvailableLanguages();
?>

<!DOCTYPE html>
<html lang="<?php echo Language::getCurrentLang(); ?>">
<head>
    <meta charset="UTF-8">
    <title><?php echo Language::get('settings'); ?> - <?php echo Language::get('admin_panel'); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link href="theme.css" rel="stylesheet">
    <style>
        :root {
            --bg-primary: #ffffff;
            --bg-secondary: #fafafa;
            --text-primary: #333;
            --text-secondary: #666;
            --border-color: #e0e0e0;
            --shadow-color: rgba(0,0,0,0.1);
            --accent-color: #4e9af1;
            --accent-hover: #3b86e5;
        }

        [data-theme="dark"] {
            --bg-primary: #1a1a1a;
            --bg-secondary: #2d2d2d;
            --text-primary: #ffffff;
            --text-secondary: #cccccc;
            --border-color: #404040;
            --shadow-color: rgba(0,0,0,0.3);
            --accent-color: #6fcbff;
            --accent-hover: #58baff;
        }

        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(to bottom right, var(--bg-secondary), var(--bg-primary));
            color: var(--text-primary);
            padding: 40px;
            transition: all 0.3s ease;
        }
        .container {
            max-width: 800px;
            margin: auto;
            margin-top: 80px;
            background: var(--bg-primary);
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 6px 20px var(--shadow-color);
            transition: all 0.3s ease;
        }
        h1 {
            margin-bottom: 20px;
            color: var(--accent-color);
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 10px;
            transition: all 0.3s ease;
        }
        .section {
            margin-bottom: 40px;
            padding: 20px;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            background: var(--bg-secondary);
            transition: all 0.3s ease;
        }
        input[type="file"], input[type="text"] {
            width: 100%;
            padding: 14px;
            margin: 12px 0;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            background: var(--bg-primary);
            color: var(--text-primary);
            transition: all 0.3s ease;
        }
        button, .back-btn {
            padding: 12px 28px;
            background: linear-gradient(to right, var(--accent-color), var(--accent-hover));
            border: none;
            color: white;
            font-weight: bold;
            border-radius: 10px;
            cursor: pointer;
            transition: 0.3s ease;
            margin-top: 10px;
        }
        button:hover, .back-btn:hover {
            background: linear-gradient(to right, var(--accent-hover), var(--accent-color));
        }
        .message {
            margin-top: 20px;
            padding: 15px 20px;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 500;
        }
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .preview {
            margin-top: 20px;
        }
        .preview img {
            max-width: 100%;
            border-radius: 12px;
            border: 1px solid var(--border-color);
        }
        .back-wrapper {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1000;
        }
        .back-btn {
            display: inline-block;
            text-decoration: none;
            background: linear-gradient(135deg, var(--accent-color), var(--accent-hover));
            color: white;
            border: 3px solid var(--accent-color);
            box-shadow: 0 6px 20px rgba(110, 203, 255, 0.4);
            padding: 15px 25px;
            border-radius: 30px;
            font-weight: 700;
            font-size: 16px;
            transition: all 0.3s ease;
            text-shadow: 0 1px 2px rgba(0,0,0,0.3);
        }
        /* 添加轻微的脉冲动画效果 */
        @keyframes subtle-pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .back-btn {
            animation: subtle-pulse 3s ease-in-out infinite;
        }
        
        .back-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(110, 203, 255, 0.6);
            border-color: var(--accent-hover);
            background: linear-gradient(135deg, var(--accent-hover), var(--accent-color));
            animation: none;
        }
        .language-option {
            display: flex;
            align-items: center;
            padding: 20px;
            border: 2px solid var(--border-color);
            border-radius: 15px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .language-option:hover {
            border-color: var(--accent-color);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(79, 172, 254, 0.2);
        }
        .language-option.selected {
            border-color: var(--accent-color);
            background: linear-gradient(135deg, var(--bg-secondary), var(--bg-primary));
        }
        .language-flag {
            font-size: 32px;
            margin-right: 20px;
        }
        .language-info {
            flex: 1;
        }
        .language-name {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 5px;
        }
        .language-desc {
            color: var(--text-secondary);
            font-size: 14px;
        }
        .language-status {
            margin-left: 20px;
        }
        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-current {
            background: linear-gradient(135deg, #38ef7d, #11998e);
            color: white;
        }
        .status-available {
            background: var(--border-color);
            color: var(--text-secondary);
        }
        .browser-info {
            background: var(--bg-primary);
            padding: 20px;
            border-radius: 15px;
            margin-top: 20px;
        }
        .browser-info h4 {
            color: var(--text-primary);
            margin-bottom: 15px;
        }
        .browser-langs {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .browser-lang {
            background: var(--border-color);
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 12px;
            color: var(--text-secondary);
        }
        .form-actions {
            text-align: center;
            margin-top: 20px;
        }
        
        /* 主题切换样式 */
        .theme-option {
            display: flex;
            align-items: center;
            padding: 20px;
            border: 2px solid var(--border-color);
            border-radius: 15px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .theme-option:hover {
            border-color: var(--accent-color);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(79, 172, 254, 0.2);
        }
        .theme-option.selected {
            border-color: var(--accent-color);
            background: linear-gradient(135deg, var(--bg-secondary), var(--bg-primary));
        }
        .theme-icon {
            font-size: 32px;
            margin-right: 20px;
        }
        .theme-info {
            flex: 1;
        }
        .theme-name {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 5px;
        }
        .theme-desc {
            color: var(--text-secondary);
            font-size: 14px;
        }
        .theme-status {
            margin-left: 20px;
        }
    </style>
</head>
<body data-theme="<?php echo $current_theme; ?>">
    <!-- 返回按钮 - 固定在左上角 -->
    <div class="back-wrapper">
        <a href="<?php 
            switch ($_SESSION['user']['role']) {
                case 'admin':
                    echo 'admin_dashboard.php';
                    break;
                case 'teacher':
                    echo 'teacher_dashboard.php';
                    break;
                case 'principal':
                    echo 'principal_dashboard.php';
                    break;
                default:
                    echo 'dashboard.php';
                    break;
            }
        ?>" class="back-btn">← <?php echo Language::get('back_to_dashboard'); ?></a>
    </div>
    
    <div class="container">
        <h1>⚙️ <?php echo Language::get('settings'); ?></h1>
        
        <?php if (!empty($message)): ?>
            <div class='message <?php echo $message_type; ?>'><?= $message ?></div>
        <?php endif; ?>

        <!-- 主题设置部分 -->
        <div class="section">
            <h2>🌙 <?php echo Language::get('theme_settings'); ?></h2>
            
            <div class="theme-options">
                <label class="theme-option <?php echo $current_theme === 'light' ? 'selected' : ''; ?>" data-theme="light">
                    <input type="radio" name="theme" value="light" 
                           <?php echo $current_theme === 'light' ? 'checked' : ''; ?> 
                           style="display: none;">
                    
                    <div class="theme-icon">☀️</div>
                    
                    <div class="theme-info">
                        <div class="theme-name"><?php echo Language::get('light_mode'); ?></div>
                        <div class="theme-desc"><?php echo Language::get('light_mode_desc'); ?></div>
                    </div>
                    
                    <div class="theme-status">
                        <?php if ($current_theme === 'light'): ?>
                            <span class="status-badge status-current"><?php echo Language::get('current'); ?></span>
                        <?php else: ?>
                            <span class="status-badge status-available"><?php echo Language::get('available'); ?></span>
                        <?php endif; ?>
                    </div>
                </label>
                
                <label class="theme-option <?php echo $current_theme === 'dark' ? 'selected' : ''; ?>" data-theme="dark">
                    <input type="radio" name="theme" value="dark" 
                           <?php echo $current_theme === 'light' ? 'checked' : ''; ?> 
                           style="display: none;">
                    
                    <div class="theme-icon">🌙</div>
                    
                    <div class="theme-info">
                        <div class="theme-name"><?php echo Language::get('dark_mode'); ?></div>
                        <div class="theme-desc"><?php echo Language::get('dark_mode_desc'); ?></div>
                    </div>
                    
                    <div class="theme-status">
                        <?php if ($current_theme === 'dark'): ?>
                            <span class="status-badge status-current"><?php echo Language::get('current'); ?></span>
                        <?php else: ?>
                            <span class="status-badge status-available"><?php echo Language::get('available'); ?></span>
                        <?php endif; ?>
                    </div>
                </label>
            </div>
        </div>

        <!-- 语言设置部分 -->
        <div class="section">
            <h2>🌐 <?php echo Language::get('language_settings'); ?></h2>
            
            <div class="language-options">
                <?php foreach ($available_langs as $lang): ?>
                    <label class="language-option <?php echo $lang === $current_lang ? 'selected' : ''; ?>" data-lang="<?php echo $lang; ?>">
                        <input type="radio" name="language" value="<?php echo $lang; ?>" 
                               <?php echo $lang === $current_lang ? 'checked' : ''; ?> 
                               style="display: none;">
                        
                        <div class="language-flag">
                            <?php echo $lang === 'zh' ? '🇨🇳' : '🇺🇸'; ?>
                        </div>
                        
                        <div class="language-info">
                            <div class="language-name">
                                <?php echo Language::getLanguageName($lang); ?>
                            </div>
                            <div class="language-desc">
                                <?php if ($lang === 'zh'): ?>
                                    <?php echo Language::get('chinese_language_desc'); ?>
                                <?php else: ?>
                                    <?php echo Language::get('english_language_desc'); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="language-status">
                            <?php if ($lang === $current_lang): ?>
                                <span class="status-badge status-current">
                                    <?php echo Language::get('current'); ?>
                                </span>
                            <?php else: ?>
                                <span class="status-badge status-available">
                                    <?php echo Language::get('available'); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </label>
                <?php endforeach; ?>
            </div>
            
            <div class="browser-info">
                <h4>🔍 <?php echo Language::get('browser_language_detection'); ?></h4>
                <p><?php echo Language::get('browser_language_info'); ?></p>
                
                <?php if (!empty($browser_langs)): ?>
                    <div class="browser-langs">
                        <?php foreach ($browser_langs as $lang): ?>
                            <span class="browser-lang"><?php echo $lang; ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p><?php echo Language::get('no_browser_language_detected'); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <!-- 背景图片设置部分 -->
        <div class="section">
            <h2>🖼️ <?php echo Language::get('background_settings'); ?></h2>
            <form method="POST" enctype="multipart/form-data">
                <label><?php echo Language::get('upload_image'); ?>：</label>
                <input type="file" name="bg_image" accept="image/*">
                <div style="text-align: center; margin: 10px;"><?php echo Language::get('or'); ?></div>
                <label><?php echo Language::get('image_url'); ?>：</label>
                <input type="text" name="image_url" placeholder="https://..." value="<?= htmlspecialchars($current) ?>">
                <button type="submit"><?php echo Language::get('save_settings'); ?></button>
            </form>

            <?php if (!empty($current)): ?>
                <div class="preview">
                    <h4>🎨 <?php echo Language::get('current_background_preview'); ?>：</h4>
                    <img src="<?= htmlspecialchars($current) ?>" alt="<?php echo Language::get('current_background'); ?>">
                </div>
            <?php endif; ?>
        </div>

    </div>

    <script>
        // 点击语言选项时自动选中并立即切换
        document.querySelectorAll('.language-option').forEach(option => {
            option.addEventListener('click', function() {
                const lang = this.getAttribute('data-lang');
                
                // 移除其他选中状态
                document.querySelectorAll('.language-option').forEach(opt => {
                    opt.classList.remove('selected');
                });
                
                // 添加当前选中状态
                this.classList.add('selected');
                
                // 选中对应的radio按钮
                const radio = this.querySelector('input[type="radio"]');
                radio.checked = true;
                
                // 立即切换语言
                changeLanguage(lang);
            });
        });

        // 点击主题选项时自动选中并立即切换
        document.querySelectorAll('.theme-option').forEach(option => {
            option.addEventListener('click', function() {
                const theme = this.getAttribute('data-theme');
                
                // 移除其他选中状态
                document.querySelectorAll('.theme-option').forEach(opt => {
                    opt.classList.remove('selected');
                });
                
                // 添加当前选中状态
                this.classList.add('selected');
                
                // 选中对应的radio按钮
                const radio = this.querySelector('input[type="radio"]');
                radio.checked = true;
                
                // 立即切换主题
                changeTheme(theme);
            });
        });

        // 立即切换语言函数
        function changeLanguage(lang) {
            const formData = new FormData();
            formData.append('change_language', '1');
            formData.append('language', lang);
            
            fetch('settings.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(data => {
                // 语言切换成功后刷新页面以应用新语言
                location.reload();
            })
            .catch(error => {
                console.error('语言切换失败:', error);
                alert('语言切换失败，请重试');
            });
        }

        // 立即切换主题函数
        function changeTheme(theme) {
            // 使用主题切换器来应用主题
            if (window.themeSwitcher) {
                window.themeSwitcher.setTheme(theme);
            }
            
            // 更新状态显示
            updateThemeStatus(theme);
        }

        // 更新主题状态显示
        function updateThemeStatus(theme) {
                    // 更新状态徽章
        document.querySelectorAll('.theme-option').forEach(option => {
            const statusDiv = option.querySelector('.theme-status');
            const badge = statusDiv.querySelector('.status-badge');
            
            if (option.getAttribute('data-theme') === theme) {
                badge.className = 'status-badge status-current';
                badge.textContent = '<?php echo Language::get('current'); ?>';
            } else {
                badge.className = 'status-badge status-available';
                badge.textContent = '<?php echo Language::get('available'); ?>';
            }
        });
        }
    </script>
    
    <!-- 引入主题切换器 -->
    <script src="theme_switcher.js"></script>
</body>
</html>
