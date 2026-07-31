<?php
session_start();
include "db.php";
include_once "languages.php";

// 获取当前主题设置
$current_theme = "light"; // 默认主题
$res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'theme_mode'");
if ($res && $row = $res->fetch_assoc()) {
    $current_theme = $row['setting_value'];
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user']['id'];
$username = $_SESSION['user']['username'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $folder_name = trim($_POST['folder_name']);
    // 基础校验：允许的文件夹名，避免特殊字符
    if (preg_match('/^[a-zA-Z0-9_\-]{1,50}$/', $folder_name) !== 1) {
        $error_message = '文件夹名称只能包含字母、数字、下划线和短横线，且长度不超过50';
        $error_type = 'validation';
    } else {
        $folder_path = "uploads/" . $folder_name;

        if (is_dir($folder_path)) {
            $error_message = '文件夹已存在，请换一个名字';
            $error_type = 'exists';
        } else {
            if (mkdir($folder_path, 0755, true)) {
                $created_at = date('Y-m-d H:i:s');

                // 插入数据库
                $stmt = $conn->prepare("INSERT INTO folders (folder_name, creator_id, creator_username, created_at) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("siss", $folder_name, $user_id, $username, $created_at);
                $stmt->execute();

                $success_message = '文件夹创建成功';
            } else {
                $error_message = '创建文件夹失败，请检查权限';
                $error_type = 'permission';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo Language::getCurrentLang(); ?>">
<head>
    <meta charset="UTF-8">
    <title><?php echo Language::get('create_folder'); ?> - <?php echo Language::get('cloud_system'); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet">
    <link href="theme.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            padding: 20px;
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        
        .result-container {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 8px 25px var(--shadow-color);
            max-width: 600px;
            width: 100%;
            text-align: center;
        }
        
        .success-message {
            color: var(--success-color);
            background: var(--bg-gradient-success);
            border: 1px solid var(--success-color);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .error-message {
            color: var(--danger-color);
            background: var(--bg-gradient-danger);
            border: 1px solid var(--danger-color);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .back-link {
            color: var(--link-color);
            text-decoration: none;
            font-weight: 500;
            padding: 10px 20px;
            border: 1px solid var(--link-color);
            border-radius: 6px;
            transition: all 0.3s ease;
        }
        
        .back-link:hover {
            background: var(--link-color);
            color: var(--button-text);
        }
        
        /* 表单容器样式 */
        .form-container {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            padding: 40px;
            box-shadow: 0 8px 25px var(--shadow-color);
            max-width: 500px;
            width: 100%;
        }
        
        .folder-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .form-group label {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 14px;
        }
        
        .form-input {
            padding: 12px 16px;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            background: var(--input-bg);
            color: var(--text-primary);
            font-size: 16px;
            transition: all 0.3s ease;
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(var(--primary-rgb), 0.1);
        }
        
        .form-hint {
            font-size: 12px;
            color: var(--text-secondary);
            margin-top: 4px;
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 10px;
        }
        
        .btn-primary {
            background: var(--primary-color);
            color: var(--button-text);
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            flex: 1;
        }
        
        .btn-primary:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: var(--secondary-color);
            color: var(--button-text);
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            flex: 1;
        }
        
        .btn-secondary:hover {
            background: var(--secondary-hover);
            transform: translateY(-2px);
        }
    </style>
</head>
<body data-theme="<?php echo $current_theme; ?>">
    <?php if (isset($success_message) || isset($error_message)): ?>
        <div class="result-container">
            <h2><?php echo Language::get('create_folder'); ?></h2>
            
            <?php if (isset($success_message)): ?>
                <div class="success-message"><?php echo $success_message; ?></div>
                <script>
                    setTimeout(function() {
                        window.location.href = '<?php 
                            $user_role = $_SESSION['user']['role'];
                            switch ($user_role) {
                                case 'admin':
                                    echo 'admin_dashboard.php';
                                    break;
                                case 'principal':
                                    echo 'principal_dashboard.php';
                                    break;
                                default:
                                    echo 'dashboard.php';
                                    break;
                            }
                        ?>';
                    }, 2000);
                </script>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="error-message"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <p><a href="<?php 
                $user_role = $_SESSION['user']['role'];
                switch ($user_role) {
                    case 'admin':
                        echo 'admin_dashboard.php';
                        break;
                    case 'principal':
                        echo 'principal_dashboard.php';
                        break;
                    default:
                        echo 'dashboard.php';
                        break;
                }
            ?>" class="back-link">« <?php echo Language::get('back'); ?></a></p>
        </div>
    <?php else: ?>
        <!-- 创建文件夹表单 -->
        <div class="form-container">
            <h2><?php echo Language::get('create_folder'); ?></h2>
            <form method="post" class="folder-form">
                <div class="form-group">
                    <label for="folder_name"><?php echo Language::get('folder_name'); ?></label>
                    <input type="text" id="folder_name" name="folder_name" required 
                           placeholder="<?php echo Language::get('enter_folder_name'); ?>" 
                           class="form-input">
                    <div class="form-hint">
                        <?php echo Language::get('folder_name_hint'); ?>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-primary"><?php echo Language::get('create_folder'); ?></button>
                    <a href="<?php 
                        $user_role = $_SESSION['user']['role'];
                        switch ($user_role) {
                            case 'admin':
                                echo 'admin_dashboard.php';
                                break;
                            case 'principal':
                                echo 'principal_dashboard.php';
                                break;
                            default:
                                echo 'dashboard.php';
                                break;
                        }
                    ?>" class="btn-secondary"><?php echo Language::get('cancel'); ?></a>
                </div>
            </form>
        </div>
    <?php endif; ?>
    
    <!-- 引入主题切换器 -->
    <script src="theme_switcher.js"></script>
</body>
</html>
