<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include "db.php";
include_once "languages.php";

// 获取当前主题设置
$current_theme = "light";
$res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'theme_mode'");
if ($res && $row = $res->fetch_assoc()) {
    $current_theme = $row['setting_value'];
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user']['id'];
$user_role = $_SESSION['user']['role'];

// 获取用户信息
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$success_message = "";
$error_message = "";

// 处理表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_username = trim($_POST['username'] ?? '');
    $new_email = trim($_POST['email'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // 验证输入
    $errors = [];
    
    if (empty($new_username)) {
        $errors[] = "用户名不能为空";
    }
    
    if (!empty($new_email) && !filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "邮箱格式不正确";
    }
    
    // 如果要修改密码，验证当前密码
    if (!empty($new_password)) {
        if (empty($current_password)) {
            $errors[] = "修改密码需要输入当前密码";
        } elseif (!password_verify($current_password, $user['password'])) {
            $errors[] = "当前密码错误";
        } elseif (strlen($new_password) < 6) {
            $errors[] = "新密码长度至少6位";
        } elseif ($new_password !== $confirm_password) {
            $errors[] = "两次输入的新密码不一致";
        }
    }
    
    // 检查用户名是否已存在（排除当前用户）
    if (!empty($new_username) && $new_username !== $user['username']) {
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $checkStmt->bind_param("si", $new_username, $user_id);
        $checkStmt->execute();
        if ($checkStmt->get_result()->num_rows > 0) {
            $errors[] = "用户名已存在";
        }
    }
    
    // 检查邮箱是否已存在（排除当前用户）
    if (!empty($new_email) && $new_email !== $user['email']) {
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $checkStmt->bind_param("si", $new_email, $user_id);
        $checkStmt->execute();
        if ($checkStmt->get_result()->num_rows > 0) {
            $errors[] = "邮箱已存在";
        }
    }
    
    if (empty($errors)) {
        // 构建更新语句
        $update_fields = [];
        $params = [];
        $types = "";
        
        if ($new_username !== $user['username']) {
            $update_fields[] = "username = ?";
            $params[] = $new_username;
            $types .= "s";
        }
        
        if ($new_email !== $user['email']) {
            $update_fields[] = "email = ?";
            $params[] = $new_email;
            $types .= "s";
        }
        
        if (!empty($new_password)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_fields[] = "password = ?";
            $params[] = $hashed_password;
            $types .= "s";
        }
        
        if (!empty($update_fields)) {
            $sql = "UPDATE users SET " . implode(", ", $update_fields) . " WHERE id = ?";
            $params[] = $user_id;
            $types .= "i";
            
            $updateStmt = $conn->prepare($sql);
            $updateStmt->bind_param($types, ...$params);
            
            if ($updateStmt->execute()) {
                // 更新session信息
                $_SESSION['user']['username'] = $new_username;
                if (!empty($new_email)) {
                    $_SESSION['user']['email'] = $new_email;
                }
                
                $success_message = "个人资料更新成功！";
                
                // 重新获取用户信息
                $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
            } else {
                $error_message = "更新失败，请重试";
            }
        } else {
            $success_message = "没有需要更新的内容";
        }
    } else {
        $error_message = implode("<br>", $errors);
    }
}

// 获取用户统计信息
$stats = [];

// 文件统计
$stmt = $conn->prepare("SELECT COUNT(*) as file_count, COALESCE(SUM(file_size), 0) as total_size FROM files WHERE uploader = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$file_stats = $stmt->get_result()->fetch_assoc();
$stats['files'] = $file_stats['file_count'];
$stats['storage'] = round($file_stats['total_size'] / 1048576, 2); // MB

// 文件夹统计
$stmt = $conn->prepare("SELECT COUNT(*) as folder_count FROM folders WHERE creator_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$folder_stats = $stmt->get_result()->fetch_assoc();
$stats['folders'] = $folder_stats['folder_count'];

// 群组统计
$stmt = $conn->prepare("SELECT COUNT(*) as group_count FROM group_members WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$group_stats = $stmt->get_result()->fetch_assoc();
$stats['groups'] = $group_stats['group_count'];

// 返回链接
// 根据角色设置正确的仪表板链接
switch ($user_role) {
    case 'admin':
        $back_link = 'admin_dashboard.php';
        break;
    case 'teacher':
        $back_link = 'teacher_dashboard.php';
        break;
    case 'principal':
        $back_link = 'principal_dashboard.php';
        break;
    default:
        $back_link = 'dashboard.php';
        break;
}
?>

<!DOCTYPE html>
<html lang="<?php echo Language::getCurrentLang(); ?>" data-theme="<?php echo $current_theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>👤 个人资料 - <?php echo htmlspecialchars($user['username']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="theme.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-gradient-primary);
            color: var(--text-primary);
            min-height: 100vh;
            padding: 40px 20px;
            transition: all 0.3s ease;
            line-height: 1.6;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            animation: fadeInUp 0.8s ease-out;
        }

        /* 顶部导航 */
        .top-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .back-btn {
            background: var(--gradient-secondary);
            color: var(--button-text);
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: var(--shadow-medium);
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-large);
        }

        .page-title {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* 个人资料卡片 */
        .profile-header {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 30px;
            box-shadow: var(--shadow-card);
            border: 1px solid var(--border-color);
            position: relative;
            overflow: hidden;
        }

        .profile-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--gradient-primary);
        }

        .profile-info {
            display: flex;
            align-items: center;
            gap: 30px;
            margin-bottom: 30px;
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            font-weight: 700;
            color: var(--button-text);
            box-shadow: var(--shadow-large);
            flex-shrink: 0;
        }

        .profile-details h1 {
            font-size: 28px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 8px;
        }

        .profile-role {
            background: var(--gradient-warning);
            color: var(--button-text);
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
            display: inline-block;
            margin-bottom: 12px;
        }

        .profile-email {
            color: var(--text-secondary);
            font-size: 16px;
        }

        /* 统计卡片 */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }

        .stat-card {
            background: var(--gradient-card);
            border-radius: 16px;
            padding: 25px;
            text-align: center;
            box-shadow: var(--shadow-light);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-large);
        }

        .stat-icon {
            font-size: 32px;
            margin-bottom: 12px;
        }

        .stat-number {
            font-size: 24px;
            font-weight: 700;
            color: var(--accent-color);
            margin-bottom: 6px;
        }

        .stat-label {
            font-size: 14px;
            color: var(--text-secondary);
            font-weight: 500;
        }

        /* 表单样式 */
        .form-section {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 30px;
            box-shadow: var(--shadow-card);
            border: 1px solid var(--border-color);
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--border-color);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-label {
            font-weight: 500;
            color: var(--text-primary);
            font-size: 14px;
        }

        .form-input {
            padding: 14px 18px;
            border: 2px solid var(--border-color);
            border-radius: 12px;
            background: var(--input-bg);
            color: var(--text-primary);
            font-size: 14px;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(var(--accent-rgb), 0.1);
        }

        .form-input:disabled {
            background: var(--input-disabled-bg);
            cursor: not-allowed;
            opacity: 0.7;
        }

        .btn-submit {
            background: var(--gradient-primary);
            color: var(--button-text);
            padding: 14px 28px;
            border: none;
            border-radius: 12px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 16px;
            margin-top: 20px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-large);
        }

        /* 消息提示 */
        .message {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 500;
            animation: slideInDown 0.5s ease;
        }

        .success {
            background: rgba(34, 197, 94, 0.1);
            color: var(--success-color);
            border: 2px solid rgba(34, 197, 94, 0.2);
        }

        .error {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
            border: 2px solid rgba(239, 68, 68, 0.2);
        }

        /* 动画 */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* 深色模式增强 */
        [data-theme="dark"] .profile-header {
            background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
            border: 2px solid #404040;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5),
                        0 0 0 1px rgba(255, 255, 255, 0.1);
        }

        [data-theme="dark"] .form-section {
            background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
            border: 2px solid #404040;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.5),
                        0 0 0 1px rgba(255, 255, 255, 0.1);
        }

        [data-theme="dark"] .stat-card {
            background: linear-gradient(135deg, #333333, #262626);
            border: 2px solid #505050;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.4),
                        0 0 0 1px rgba(255, 255, 255, 0.1);
        }

        /* 响应式设计 */
        @media (max-width: 768px) {
            body {
                padding: 20px 15px;
            }

            .top-nav {
                flex-direction: column;
                align-items: stretch;
            }

            .page-title {
                font-size: 24px;
                text-align: center;
            }

            .profile-info {
                flex-direction: column;
                text-align: center;
                gap: 20px;
            }

            .profile-header {
                padding: 25px 20px;
            }

            .form-section {
                padding: 20px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    

    <div class="container">
        <!-- 顶部导航 -->
        <div class="top-nav">
            <a href="<?php echo $back_link; ?>" class="back-btn">
                <span>←</span>
                <span>返回仪表板</span>
            </a>
            <h1 class="page-title">
                <span>👤</span>
                <span>个人资料</span>
            </h1>
        </div>

        <!-- 消息提示 -->
        <?php if (!empty($success_message)): ?>
        <div class="message success">
            ✅ <?php echo $success_message; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
        <div class="message error">
            ❌ <?php echo $error_message; ?>
        </div>
        <?php endif; ?>

        <!-- 个人资料头部 -->
        <div class="profile-header">
            <div class="profile-info">
                <div class="profile-avatar">
                    <?php echo strtoupper(mb_substr($user['username'], 0, 1)); ?>
                </div>
                <div class="profile-details">
                    <h1><?php echo htmlspecialchars($user['username']); ?></h1>
                    <span class="profile-role">
                        <?php echo $user_role === 'admin' ? '👑 管理员' : '👤 用户'; ?>
                    </span>
                    <div class="profile-email">
                        📧 <?php echo htmlspecialchars($user['email'] ?? '未设置邮箱'); ?>
                    </div>
                </div>
            </div>

            <!-- 统计信息 -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">📁</div>
                    <div class="stat-number"><?php echo $stats['files']; ?></div>
                    <div class="stat-label">上传文件</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">📂</div>
                    <div class="stat-number"><?php echo $stats['folders']; ?></div>
                    <div class="stat-label">创建文件夹</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-number"><?php echo $stats['groups']; ?></div>
                    <div class="stat-label">加入群组</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">💾</div>
                    <div class="stat-number"><?php echo $stats['storage']; ?> MB</div>
                    <div class="stat-label">存储使用</div>
                </div>
            </div>
        </div>

        <!-- 编辑资料表单 -->
        <div class="form-section">
            <h2 class="section-title">
                <span>✏️</span>
                <span>编辑个人资料</span>
            </h2>
            
            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">用户名</label>
                        <input type="text" name="username" class="form-input" 
                               value="<?php echo htmlspecialchars($user['username']); ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">邮箱地址</label>
                        <input type="email" name="email" class="form-input" 
                               value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" 
                               placeholder="请输入邮箱地址">
                    </div>
                </div>
                
                <h3 style="margin: 30px 0 20px; color: var(--text-primary); font-size: 18px;">
                    🔐 修改密码（可选）
                </h3>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">当前密码</label>
                        <input type="password" name="current_password" class="form-input" 
                               placeholder="输入当前密码以修改密码">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">新密码</label>
                        <input type="password" name="new_password" class="form-input" 
                               placeholder="留空则不修改密码">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">确认新密码</label>
                        <input type="password" name="confirm_password" class="form-input" 
                               placeholder="再次输入新密码">
                    </div>
                </div>
                
                <button type="submit" class="btn-submit">
                    💾 保存更改
                </button>
            </form>
        </div>
    </div>

    <script>
        // 表单验证
        document.querySelector('form').addEventListener('submit', function(e) {
            const newPassword = document.querySelector('input[name="new_password"]').value;
            const confirmPassword = document.querySelector('input[name="confirm_password"]').value;
            const currentPassword = document.querySelector('input[name="current_password"]').value;
            
            if (newPassword && !currentPassword) {
                e.preventDefault();
                alert('修改密码需要输入当前密码');
                return;
            }
            
            if (newPassword && newPassword !== confirmPassword) {
                e.preventDefault();
                alert('两次输入的新密码不一致');
                return;
            }
            
            if (newPassword && newPassword.length < 6) {
                e.preventDefault();
                alert('新密码长度至少6位');
                return;
            }
        });

        // 密码强度提示
        document.querySelector('input[name="new_password"]').addEventListener('input', function(e) {
            const password = e.target.value;
            let strength = 0;
            
            if (password.length >= 6) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            // 可以添加密码强度指示器
        });
    </script>
</body>
</html>
