<?php
session_start();
include 'db.php';
include_once 'languages.php';

// 获取当前主题设置
$current_theme = "light"; // 默认主题
$res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'theme_mode'");
if ($res && $row = $res->fetch_assoc()) {
    $current_theme = $row['setting_value'];
}

// 管理员权限检查
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$user = $_SESSION['user'];
$current_lang = Language::getCurrentLang();
$browser_langs = Language::getBrowserLanguages();
$available_langs = Language::getAvailableLanguages();

$message = "";
$message_type = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_language'])) {
    $new_lang = $_POST['language'];
    
    if (in_array($new_lang, $available_langs)) {
        Language::setLanguage($new_lang);
        $message = Language::get('language_changed_successfully');
        $message_type = "success";
        $current_lang = $new_lang;
    } else {
        $message = Language::get('invalid_language_selection');
        $message_type = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="<?php echo Language::getCurrentLang(); ?>">
<head>
    <meta charset="UTF-8">
    <title><?php echo Language::get('language_settings'); ?> - <?php echo Language::get('admin_panel'); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link href="theme.css" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        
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
            padding: 40px;
            background: linear-gradient(to bottom right, var(--bg-secondary), var(--bg-primary));
            color: var(--text-primary);
            min-height: 100vh;
            transition: all 0.3s ease;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: var(--card-bg);
            border-radius: 20px;
            box-shadow: 0 15px 35px var(--shadow-color);
            overflow: hidden;
            border: 1px solid var(--border-color);
        }
        
        .header {
            background: linear-gradient(135deg, var(--accent-color), var(--accent-hover));
            color: var(--button-text);
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 600;
        }
        
        .content {
            padding: 40px;
        }
        
        .language-section {
            margin-bottom: 40px;
        }
        
        .language-section h3 {
            color: var(--text-primary);
            margin-bottom: 20px;
            font-size: 20px;
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 10px;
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
            border: 1px solid var(--border-color);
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
        .btn {
            background: var(--button-bg);
            color: var(--button-text);
            padding: 12px 28px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        .btn:hover {
            background: var(--button-hover);
            transform: translateY(-1px);
        }
        .back-btn {
            display: inline-block;
            text-decoration: none;
            background: var(--accent-color);
            color: var(--button-text);
            padding: 15px 25px;
            border-radius: 30px;
            font-weight: 700;
            font-size: 16px;
            transition: all 0.3s ease;
            margin-bottom: 20px;
        }
        .back-btn:hover {
            background: var(--accent-hover);
            transform: translateY(-2px);
        }
    </style>
</head>
<body data-theme="<?php echo $current_theme; ?>">
    <!-- 语言切换器已移除 - 只在登录界面显示 -->
    
    <div class="container">
        <div class="header">
            <h1>🌐 <?php echo Language::get('language_settings'); ?></h1>
        </div>
        
        <div class="content">
            <?php if (!empty($message)): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <div class="language-section">
                <h3>📋 <?php echo Language::get('available_languages'); ?></h3>
                
                <form method="POST">
                    <?php foreach ($available_langs as $lang): ?>
                        <label class="language-option <?php echo $lang === $current_lang ? 'selected' : ''; ?>">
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
                                        简体中文 - 系统默认语言
                                    <?php else: ?>
                                        English - English language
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
                    
                    <div class="form-actions">
                        <button type="submit" name="change_language" class="btn btn-primary">
                            💾 <?php echo Language::get('save_changes'); ?>
                        </button>
                    </div>
                </form>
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
            
            <div class="back-link">
                <a href="<?php 
    switch ($user['role']) {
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
?>">
                    ← <?php echo Language::get('back_to_dashboard'); ?>
                </a>
            </div>
        </div>
    </div>
    
    <script>
        // 点击语言选项时自动选中
        document.querySelectorAll('.language-option').forEach(option => {
            option.addEventListener('click', function() {
                // 移除其他选中状态
                document.querySelectorAll('.language-option').forEach(opt => {
                    opt.classList.remove('selected');
                });
                
                // 添加当前选中状态
                this.classList.add('selected');
                
                // 选中对应的radio按钮
                const radio = this.querySelector('input[type="radio"]');
                radio.checked = true;
            });
        });
    </script>
    <!-- 引入主题切换器 -->
    <script src="theme_switcher.js"></script>
</body>
</html>
