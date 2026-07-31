<?php
// 简化版index.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 测试基本功能
echo "<!-- PHP开始执行 -->";

// 尝试连接数据库
$conn = null;
$bg_image = null;
$current_theme = "light";

try {
    if (file_exists('db.php')) {
        include 'db.php';
        if ($conn && !$conn->connect_error) {
            // 获取主题设置
            $res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'theme_mode'");
            if ($res && $row = $res->fetch_assoc()) {
                $current_theme = $row['setting_value'];
            }
            
            // 获取背景设置
            $res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'background_image'");
            if ($res && $row = $res->fetch_assoc()) {
                $bg_image = $row['setting_value'];
            }
        }
    }
} catch (Exception $e) {
    // 忽略错误，使用默认值
}

// 尝试加载语言文件
$welcome_text = "欢迎";
$enter_text = "进入系统";
try {
    if (file_exists('languages.php')) {
        include_once 'languages.php';
        if (class_exists('Language')) {
            $welcome_text = Language::get('welcome');
            $enter_text = Language::get('enter_system');
        }
    }
} catch (Exception $e) {
    // 忽略错误，使用默认文本
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title><?php echo $welcome_text; ?> - 云盘系统</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        
        .background-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            z-index: -1;
        }
        
        .background-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.3);
            z-index: 0;
        }
        
        .content-container {
            position: relative;
            z-index: 1;
            text-align: center;
            padding: 40px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            backdrop-filter: blur(10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
        }
        
        h1 {
            font-size: 3em;
            margin-bottom: 30px;
            color: white;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
        }
        
        .enter-button {
            padding: 20px 40px;
            font-size: 20px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, #1976d2, #42a5f5);
            color: white;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: transform 0.2s ease;
        }
        
        .enter-button:hover {
            transform: translateY(-2px);
        }
        
        .default-background {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
    </style>
</head>
<body>
    <!-- 背景图片 -->
    <?php if ($bg_image): ?>
        <div class="background-image" style="background-image: url('<?php echo htmlspecialchars($bg_image); ?>');"></div>
    <?php else: ?>
        <div class="background-image default-background"></div>
    <?php endif; ?>
    
    <!-- 背景遮罩层 -->
    <div class="background-overlay"></div>
    
    <!-- 主要内容 -->
    <div class="content-container">
        <h1>🚀 <?php echo $welcome_text; ?></h1>
        <a href="login.php" class="enter-button"><?php echo $enter_text; ?></a>
    </div>
</body>
</html>