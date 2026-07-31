<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include 'db.php';
include_once 'languages.php';

// 获取当前主题设置
$current_theme = "light"; // 默认主题
$res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'theme_mode'");
if ($res && $row = $res->fetch_assoc()) {
    $current_theme = $row['setting_value'];
}

// 获取背景设置
$background_image = null;
$res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'background_image'");
if ($row = $res->fetch_assoc()) {
    $background_image = $row['setting_value'];
}

$register_error = "";
$register_success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    $check_stmt = $conn->prepare("SELECT * FROM users WHERE username=?");
    $check_stmt->bind_param("s", $username);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows > 0) {
        $register_error = "❌ " . Language::get('username') . " " . Language::get('already_exists');
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $role = "user"; // ✅ 默认角色为 user

        $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("sss", $username, $hashed_password, $role);
            if ($stmt->execute()) {
                $register_success = "✅ " . Language::get('register_success');
            } else {
                $register_error = "❌ " . Language::get('register_failed');
            }
        } else {
            $register_error = "❌ " . Language::get('database_error') . ": " . $conn->error;
        }
    }
}

// 启用语言切换器
$show_language_switcher = true;
?>
<!DOCTYPE html>
<html lang="<?php echo Language::getCurrentLang(); ?>">
<head>
    <meta charset="UTF-8">
    <title><?php echo Language::get('register'); ?> - <?php echo Language::get('cloud_system'); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet">
    <link href="theme.css" rel="stylesheet">
    <style>
        * { 
            box-sizing: border-box; 
            font-family: 'Poppins', sans-serif; 
        }
        
        body {
            margin: 0;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .register-box {
            background: var(--card-bg);
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 15px 30px var(--shadow-color);
            width: 100%;
            max-width: 400px;
            animation: fadeInUp 0.6s ease-out;
        }
        
        @keyframes fadeInUp {
            from { 
                opacity: 0; 
                transform: translateY(40px); 
            }
            to { 
                opacity: 1; 
                transform: translateY(0); 
            }
        }
        
        h2 {
            color: var(--accent-color);
            text-align: center;
            margin-bottom: 30px;
            font-size: 26px;
        }
        
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 13px 15px;
            margin-bottom: 18px;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            background: var(--input-bg);
            color: var(--text-primary);
            font-size: 15px;
            transition: all 0.3s ease;
        }
        
        input:focus {
            outline: none;
            border-color: var(--input-focus);
            box-shadow: 0 0 0 2px var(--shadow-color);
        }
        
        button {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 10px;
            background: var(--gradient-primary);
            color: var(--button-text);
            font-weight: bold;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px var(--shadow-color);
        }
        
        .error {
            color: var(--danger-color);
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
            background: var(--bg-gradient-danger);
            border-radius: 8px;
            border: 1px solid var(--danger-color);
        }
        
        .success {
            color: var(--success-color);
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
            background: var(--bg-gradient-success);
            border-radius: 8px;
            border: 1px solid var(--success-color);
        }
        
        .login-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .login-link a {
            color: var(--link-color);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }
        
        .login-link a:hover {
            color: var(--link-hover);
            text-decoration: underline;
        }
        
        .language-switcher {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1000;
        }
    </style>
</head>
<body data-theme="<?php echo $current_theme; ?>" style="<?php if ($background_image): ?>background-image: url('<?= htmlspecialchars($background_image) ?>'); background-size: cover; background-position: center; background-repeat: no-repeat; background-attachment: fixed;<?php else: ?>background: var(--gradient-login);<?php endif; ?>">
    <?php include 'language_switcher.php'; ?>
    
    <div class="register-box">
        <h2><?php echo Language::get('register_title'); ?></h2>
        
        <?php if ($register_error): ?>
            <div class="error"><?php echo $register_error; ?></div>
        <?php endif; ?>
        
        <?php if ($register_success): ?>
            <div class="success"><?php echo $register_success; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <input type="text" name="username" placeholder="<?php echo Language::get('username'); ?>" required>
            <input type="password" name="password" placeholder="<?php echo Language::get('password'); ?>" required>
            <input type="password" name="confirm_password" placeholder="<?php echo Language::get('confirm_password'); ?>" required>
            <button type="submit"><?php echo Language::get('register_button'); ?></button>
        </form>
        
        <div class="login-link">
            <a href="login.php"><?php echo Language::get('has_account'); ?></a>
        </div>
    </div>
    
    <script>
        // 密码确认验证
        document.querySelector('form').addEventListener('submit', function(e) {
            const password = document.querySelector('input[name="password"]').value;
            const confirmPassword = document.querySelector('input[name="confirm_password"]').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('<?php echo Language::get('password_mismatch'); ?>');
            }
        });
    </script>

    <!-- 引入主题切换器 -->
    <script src="theme_switcher.js"></script>
</body>
</html>
