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

$message = "";
$message_type = "";

if (isset($_GET['action']) && $_GET['action'] === 'accept' && isset($_GET['request_id'])) {
    $user_id = $_SESSION['user']['id'];
    $request_id = intval($_GET['request_id']);

    // 使用 prepare 绑定参数
    $stmt = $conn->prepare("UPDATE share_requests SET status = 'accepted' WHERE id = ? AND receiver_id = ?");
    if ($stmt) {
        $stmt->bind_param("ii", $request_id, $user_id);
        if ($stmt->execute()) {
            $message = "✅ 已接受共享";
            $message_type = "success";
            // 延迟重定向
            header("refresh:2;url=share.php");
        } else {
            $message = "❌ 执行失败：" . $stmt->error;
            $message_type = "error";
        }
    } else {
        $message = "❌ 语句准备失败：" . $conn->error;
        $message_type = "error";
    }
} else {
    header("Location: share.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="<?php echo Language::getCurrentLang(); ?>">
<head>
    <meta charset="UTF-8">
    <title><?php echo Language::get('accept_share'); ?> - <?php echo Language::get('cloud_system'); ?></title>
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
    </style>
</head>
<body data-theme="<?php echo $current_theme; ?>">
    <div class="result-container">
        <h2><?php echo Language::get('accept_share'); ?></h2>
        
        <?php if ($message): ?>
            <div class="<?php echo $message_type === 'success' ? 'success-message' : 'error-message'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <p><a href="share.php" class="back-link">« <?php echo Language::get('back'); ?></a></p>
    </div>
    
    <!-- 引入主题切换器 -->
    <script src="theme_switcher.js"></script>
</body>
</html>
