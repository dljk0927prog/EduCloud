<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once 'languages.php';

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

$login_error = "";

// 登录处理
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = trim($_POST["password"] ?? "");
    
    if (empty($username) || empty($password)) {
        $login_error = "❌ " . Language::get('please_enter_username_password');
    } else {
        try {
            if ($conn) {
                $stmt = $conn->prepare("SELECT id, username, password, role, email FROM users WHERE username = ?");
                if ($stmt) {
                    $stmt->bind_param("s", $username);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($row = $result->fetch_assoc()) {
                        if (password_verify($password, $row['password'])) {
                            $_SESSION['user'] = [
                                'id' => $row['id'],
                                'username' => $row['username'],
                                'role' => $row['role'],
                                'email' => $row['email']
                            ];
                            
                            // 根据角色跳转
                            switch ($row['role']) {
                                case 'admin':
                                    header("Location: admin_dashboard.php");
                                    break;
                                case 'teacher':
                                    header("Location: teacher_dashboard.php");
                                    break;
                                case 'principal':
                                    header("Location: principal_dashboard.php");
                                    break;
                                default:
                                    header("Location: dashboard.php");
                                    break;
                            }
                            exit();
                        } else {
                            $login_error = "❌ " . Language::get('password_error');
                        }
                    } else {
                        $login_error = "❌ " . Language::get('user_not_exist');
                    }
                    $stmt->close();
                }
            } else {
                // 数据库连接失败时的备用验证
                if ($username === "admin" && $password === "admin123") {
                    $_SESSION['user'] = [
                        'id' => 1,
                        'username' => 'admin',
                        'role' => 'admin'
                    ];
                    header("Location: admin_dashboard.php");
                    exit();
                } else {
                    $login_error = "❌ 数据库连接失败，无法验证用户账号";
                }
            }
        } catch (Exception $e) {
            $login_error = "❌ 登录错误: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title><?php echo Language::get('login'); ?> - <?php echo Language::get('cloud_storage_system'); ?></title>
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
            background: rgba(0, 0, 0, 0.4);
            z-index: 0;
        }
        
        .default-background {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .login-box {
            position: relative;
            z-index: 1;
            background: rgba(255, 255, 255, 0.1);
            padding: 40px;
            border-radius: 16px;
            backdrop-filter: blur(10px);
            width: 100%;
            max-width: 400px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
        }
        
        h2 {
            color: white;
            text-align: center;
            margin-bottom: 30px;
            font-size: 26px;
        }
        
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 13px 15px;
            margin-bottom: 18px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.1);
            color: white;
            font-size: 15px;
        }
        
        input::placeholder {
            color: rgba(255, 255, 255, 0.7);
        }
        
        button {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #1976d2, #42a5f5);
            color: white;
            font-weight: bold;
            font-size: 16px;
            cursor: pointer;
            transition: transform 0.2s ease;
        }
        
        button:hover {
            transform: translateY(-2px);
        }
        
        .error {
            color: #ff6b6b;
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
            background: rgba(255, 107, 107, 0.1);
            border-radius: 8px;
            border: 1px solid #ff6b6b;
        }
        
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .back-link a {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
        }
        
        .back-link a:hover {
            color: white;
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
    
    <div class="login-box">
        <h2>🔐 <?php echo Language::get('user_login'); ?></h2>
        
        <?php if ($login_error): ?>
            <div class="error"><?php echo $login_error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <input type="text" name="username" placeholder="<?php echo Language::get('enter_username'); ?>" value="<?php echo htmlspecialchars($_POST['username'] ?? 'admin'); ?>" required>
            <input type="password" name="password" placeholder="<?php echo Language::get('enter_password'); ?>" value="<?php echo htmlspecialchars($_POST['password'] ?? 'admin123'); ?>" required>
            <button type="submit"><?php echo Language::get('login'); ?></button>
        </form>
        
        <div class="back-link">
            <a href="index.php">← <?php echo Language::get('back_to_home'); ?></a>
        </div>
    </div>
</body>
</html>