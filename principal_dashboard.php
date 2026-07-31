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

// 检查校长权限
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'principal') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user']['id'];
$username = htmlspecialchars($_SESSION['user']['username']);

// 获取校长自己的统计数据
$my_files = $conn->query("SELECT COUNT(*) as count FROM files WHERE uploader = $user_id")->fetch_assoc()['count'];
$my_folders = $conn->query("SELECT COUNT(*) as count FROM folders WHERE creator_id = $user_id")->fetch_assoc()['count'];

// 获取校长加入的群组数量
$my_groups = $conn->query("SELECT COUNT(*) as count FROM group_members WHERE user_id = $user_id")->fetch_assoc()['count'];

// 获取校长最近上传的文件
$recent_files = $conn->query("
    SELECT f.filename, f.uploaded_at, f.filepath
    FROM files f 
    WHERE f.uploader = $user_id
    ORDER BY f.uploaded_at DESC 
    LIMIT 10
");

// 获取校长最近创建的文件夹
$recent_folders = $conn->query("
    SELECT f.folder_name, f.created_at, f.folder_name as folder_path
    FROM folders f 
    WHERE f.creator_id = $user_id
    ORDER BY f.created_at DESC 
    LIMIT 10
");

// 获取校长加入的群组
$my_group_list = $conn->query("
    SELECT g.group_name, gm.joined_at, g.id as group_id
    FROM `groups` g 
    JOIN group_members gm ON g.id = gm.group_id
    WHERE gm.user_id = $user_id
    ORDER BY gm.joined_at DESC 
    LIMIT 10
");
?>
<!DOCTYPE html>
<html lang="<?php echo Language::getCurrentLang(); ?>" data-theme="<?php echo $current_theme; ?>">
<head>
    <meta charset="UTF-8">
    <title><?php echo Language::get('principal_dashboard'); ?> - <?php echo Language::get('cloud_system'); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="theme.css" rel="stylesheet">
    <link href="dashboard_enhanced.css" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --warning-gradient: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            --shadow-soft: 0 10px 30px rgba(0, 0, 0, 0.1);
            --shadow-hover: 0 20px 40px rgba(0, 0, 0, 0.15);
            --border-radius: 20px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'Poppins', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            overflow-y: auto;
            min-height: 100vh;
            transition: var(--transition);
        }

        .top-nav {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            padding: 15px 30px;
            z-index: 1000;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .nav-brand {
            font-size: 1.5em;
            font-weight: 700;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .nav-actions {
            display: flex;
            gap: 15px;
        }

        .nav-btn {
            background: var(--primary-gradient);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 500;
            font-size: 14px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
            box-shadow: var(--shadow-soft);
        }

        .nav-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        .nav-btn.secondary {
            background: var(--secondary-gradient);
        }

        .nav-btn.success {
            background: var(--success-gradient);
        }

        .nav-btn.warning {
            background: var(--warning-gradient);
        }

        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px;
            padding-top: 100px;
        }

        .welcome-section {
            background: var(--primary-gradient);
            color: white;
            padding: 40px;
            border-radius: var(--border-radius);
            margin-bottom: 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .welcome-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }

        .welcome-section h1 {
            margin: 0 0 15px 0;
            font-size: 3em;
            font-weight: 700;
            position: relative;
            z-index: 1;
        }

        .welcome-section p {
            margin: 0;
            font-size: 1.3em;
            opacity: 0.95;
            position: relative;
            z-index: 1;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: var(--card-bg);
            padding: 30px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-soft);
            text-align: center;
            transition: var(--transition);
            cursor: pointer;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
            transform: scaleX(0);
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-8px);
            border-color: transparent;
            box-shadow: var(--shadow-hover);
        }

        .stat-card:hover::before {
            transform: scaleX(1);
        }

        .stat-card.clickable:hover {
            background: var(--hover-bg);
        }

        .stat-icon {
            font-size: 3em;
            margin-bottom: 20px;
            display: block;
        }

        .stat-number {
            font-size: 3em;
            font-weight: 700;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 15px;
        }

        .stat-label {
            font-size: 1.2em;
            color: var(--text-secondary);
            font-weight: 500;
        }

        .content-sections {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }

        .content-section {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--shadow-soft);
            transition: var(--transition);
            cursor: pointer;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .content-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--secondary-gradient);
            transform: scaleX(0);
            transition: var(--transition);
        }

        .content-section:hover {
            transform: translateY(-5px);
            border-color: transparent;
            box-shadow: var(--shadow-hover);
        }

        .content-section:hover::before {
            transform: scaleX(1);
        }

        .content-section h3 {
            margin: 0 0 25px 0;
            font-size: 1.5em;
            color: var(--text-primary);
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .content-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .content-list li {
            padding: 15px 0;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: var(--transition);
        }

        .content-list li:hover {
            background: var(--hover-bg);
            margin: 0 -30px;
            padding: 15px 30px;
            border-radius: 10px;
        }

        .content-list li:last-child {
            border-bottom: none;
        }

        .content-info {
            flex: 1;
        }

        .content-name {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 5px;
        }

        .content-meta {
            font-size: 0.9em;
            color: var(--text-secondary);
        }

        .content-date {
            font-size: 0.85em;
            color: var(--text-secondary);
            background: var(--hover-bg);
            padding: 5px 12px;
            border-radius: 15px;
            font-weight: 500;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 40px;
            flex-wrap: wrap;
        }

        .action-btn {
            background: var(--primary-gradient);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 30px;
            cursor: pointer;
            font-weight: 600;
            font-size: 16px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: var(--transition);
            box-shadow: var(--shadow-soft);
            min-width: 180px;
            justify-content: center;
        }

        .action-btn:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
        }

        .action-btn.secondary {
            background: var(--secondary-gradient);
        }

        .action-btn.success {
            background: var(--success-gradient);
        }

        /* 弹窗样式 */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(10px);
            z-index: 10000;
            justify-content: center;
            align-items: center;
        }

        .modal {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            padding: 45px;
            width: 90%;
            max-width: 650px;
            box-shadow: var(--shadow-hover);
            border: 1px solid var(--border-color);
            animation: modalSlideIn 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 35px;
            padding-bottom: 25px;
            border-bottom: 2px solid var(--border-color);
        }

        .modal-title {
            margin: 0;
            font-size: 1.8em;
            color: var(--text-primary);
            font-weight: 600;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 28px;
            cursor: pointer;
            color: var(--text-secondary);
            transition: var(--transition);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .close-btn:hover {
            color: var(--text-primary);
            background: var(--hover-bg);
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: var(--text-primary);
            font-size: 16px;
        }

        .form-input {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid var(--border-color);
            border-radius: 12px;
            background: var(--input-bg);
            color: var(--text-primary);
            font-size: 16px;
            transition: var(--transition);
            box-sizing: border-box;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }

        .form-hint {
            font-size: 13px;
            color: var(--text-secondary);
            margin-top: 10px;
            line-height: 1.5;
        }

        .form-actions {
            display: flex;
            gap: 20px;
            margin-top: 30px;
        }

        .btn-primary {
            background: var(--primary-gradient);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            flex: 1;
            font-size: 16px;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        .btn-secondary {
            background: var(--secondary-gradient);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            flex: 1;
            font-size: 16px;
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        /* 设置弹窗样式 */
        .settings-content {
            margin-bottom: 30px;
            padding: 0 10px;
        }

        .setting-section {
            margin-bottom: 35px;
            padding-bottom: 25px;
            border-bottom: 2px solid var(--border-color);
            position: relative;
        }

        .setting-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .setting-title {
            margin: 0 0 25px 0;
            font-size: 1.4em;
            color: var(--text-primary);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0 5px;
        }

        .setting-options {
            display: flex;
            flex-direction: column;
            gap: 16px;
            padding: 0 5px;
        }

        .setting-option {
            display: flex;
            align-items: center;
            cursor: pointer;
            padding: 16px 18px;
            border: 2px solid var(--border-color);
            border-radius: 15px;
            transition: all 0.3s ease;
            background: var(--card-bg);
            position: relative;
            min-height: 55px;
        }

        .setting-option:hover {
            border-color: var(--accent-color);
            background: var(--bg-hover);
            transform: translateY(-3px);
            box-shadow: var(--shadow-medium);
        }

        .setting-option input[type="radio"] {
            margin-right: 18px;
            width: 18px;
            height: 18px;
            accent-color: var(--accent-color);
            flex-shrink: 0;
            position: relative;
            z-index: 2;
        }

        .option-label {
            display: flex;
            align-items: center;
            gap: 12px;
            flex: 1;
            min-width: 0;
            padding: 3px 0;
        }

        .option-icon {
            font-size: 18px;
            width: 22px;
            text-align: center;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 8px;
        }

        .option-text {
            font-size: 15px;
            font-weight: 500;
            color: var(--text-primary);
            flex: 1;
            min-width: 0;
            white-space: nowrap;
            line-height: 1.3;
            padding-left: 2px;
        }

        .setting-option input[type="radio"]:checked + .option-label .option-text {
            color: var(--accent-color);
            font-weight: 600;
        }

        /* 选中状态的视觉反馈 */
        .setting-option input[type="radio"]:checked {
            transform: scale(1.05);
        }

        .setting-option input[type="radio"]:checked + .option-label .option-icon {
            transform: scale(1.05);
            transition: transform 0.2s ease;
        }

        /* 悬停状态的优化 */
        .setting-option:hover {
            border-color: var(--accent-color);
            background: var(--bg-hover);
            transform: translateY(-2px);
            box-shadow: var(--shadow-medium);
        }

        /* 确保弹窗内容有足够的空间 */
        .modal {
            max-height: 90vh;
            overflow-y: auto;
        }

        /* 响应式调整 */
        @media (max-width: 768px) {
            .setting-option {
                padding: 14px 16px;
                min-height: 50px;
            }
            
            .setting-options {
                gap: 14px;
            }
            
            .setting-section {
                margin-bottom: 28px;
                padding-bottom: 18px;
            }
            
            .option-icon {
                font-size: 16px;
                width: 20px;
            }
            
            .option-text {
                font-size: 14px;
            }
        }

        /* 通知消息样式 */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--card-bg);
            border: 2px solid var(--border-color);
            border-radius: 12px;
            padding: 15px 20px;
            box-shadow: var(--shadow-large);
            z-index: 10000;
            transform: translateX(400px);
            transition: all 0.3s ease;
            max-width: 350px;
        }

        .notification.show {
            transform: translateX(0);
        }

        .notification-content {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .notification-icon {
            font-size: 18px;
            flex-shrink: 0;
        }

        .notification-message {
            color: var(--text-primary);
            font-weight: 500;
            font-size: 14px;
        }

        .notification-success {
            border-color: var(--success-color);
            background: rgba(76, 175, 80, 0.1);
        }

        .notification-error {
            border-color: var(--danger-color);
            background: rgba(244, 67, 54, 0.1);
        }

        .notification-info {
            border-color: var(--info-color);
            background: rgba(33, 150, 243, 0.1);
        }

        /* 上传选项样式 */
        .upload-options {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 30px;
        }

        .option-card {
            background: var(--card-bg);
            border: 2px solid var(--border-color);
            border-radius: 16px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .option-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--success-gradient);
            transform: scaleX(0);
            transition: var(--transition);
        }

        .option-card:hover {
            border-color: var(--primary-color);
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }

        .option-card:hover::before {
            transform: scaleX(1);
        }

        .option-icon {
            font-size: 56px;
            margin-bottom: 20px;
            display: block;
        }

        .option-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 15px;
        }

        .option-desc {
            font-size: 15px;
            color: var(--text-secondary);
            line-height: 1.5;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-60px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 20px;
                padding-top: 90px;
            }
            
            .welcome-section {
                padding: 30px 20px;
            }
            
            .welcome-section h1 {
                font-size: 2.2em;
            }
            
            .content-sections {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 20px;
            }

            .top-nav {
                padding: 15px 20px;
            }

            .nav-actions {
                gap: 10px;
            }

            .nav-btn {
                padding: 8px 16px;
                font-size: 13px;
            }

            .action-buttons {
                flex-direction: column;
                align-items: center;
            }

            .action-btn {
                width: 100%;
                max-width: 300px;
            }

            .upload-options {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .welcome-section h1 {
                font-size: 1.8em;
            }
        }
    </style>
</head>
<body data-theme="<?php echo $current_theme; ?>">
<?php include 'settings_modal.php'; ?>

<!-- 顶部导航栏 -->
<div class="top-nav">
    <div class="nav-brand"><?php echo Language::get('cloud_system'); ?></div>
    <div class="nav-actions">
        <button class="nav-btn secondary" onclick="openSettingsModal()"><?php echo Language::get('settings'); ?></button>
        <a href="notifications.php" class="nav-btn secondary"><?php echo Language::get('notifications'); ?></a>
        <a href="profile.php" class="nav-btn success"><?php echo Language::get('profile'); ?></a>
        <a href="logout.php" class="nav-btn warning"><?php echo Language::get('logout'); ?></a>
    </div>
</div>

<div class="dashboard-container">
    <!-- 欢迎区域 -->
    <div class="welcome-section">
        <h1><?php echo Language::get('principal_dashboard'); ?></h1>
        <p><?php echo Language::get('welcome'); ?>, <?php echo $username; ?>! <?php echo Language::get('principal_welcome_desc'); ?></p>
    </div>

    <!-- 统计卡片 -->
    <div class="stats-grid">
        <div class="stat-card clickable" onclick="window.location.href='view_files.php'">
            <div class="stat-number"><?php echo $my_files; ?></div>
            <div class="stat-label"><?php echo Language::get('my_files'); ?></div>
        </div>
        <div class="stat-card clickable" onclick="window.location.href='all_folders.php'">
            <div class="stat-number"><?php echo $my_folders; ?></div>
            <div class="stat-label"><?php echo Language::get('my_folders'); ?></div>
        </div>
        <div class="stat-card clickable" onclick="window.location.href='all_groups.php'">
            <div class="stat-number"><?php echo $my_groups; ?></div>
            <div class="stat-label"><?php echo Language::get('my_groups'); ?></div>
        </div>
        <div class="stat-card clickable" onclick="showUploadOptions()">
            <div class="stat-number">+</div>
            <div class="stat-label"><?php echo Language::get('upload_file'); ?></div>
        </div>
    </div>

    <!-- 内容区域 -->
    <div class="content-sections">
        <!-- 我的文件 -->
        <div class="content-section" onclick="window.location.href='view_files.php'">
            <h3><?php echo Language::get('my_files'); ?></h3>
            <ul class="content-list">
                <?php while ($file = $recent_files->fetch_assoc()): ?>
                <li>
                    <div class="content-info">
                        <div class="content-name"><?php echo htmlspecialchars($file['filename']); ?></div>
                        <div class="content-meta">📁 <?php echo htmlspecialchars(dirname($file['filepath'])); ?></div>
                    </div>
                    <div class="content-date"><?php echo date('m-d H:i', strtotime($file['uploaded_at'])); ?></div>
                </li>
                <?php endwhile; ?>
                <?php if ($recent_files->num_rows === 0): ?>
                <li>
                    <div class="content-info">
                        <div class="content-name" style="color: var(--text-secondary);"><?php echo Language::get('no_files_yet'); ?></div>
                        <div class="content-meta"><?php echo Language::get('click_upload_to_start'); ?></div>
                    </div>
                </li>
                <?php endif; ?>
            </ul>
        </div>

        <!-- 我的文件夹 -->
        <div class="content-section" onclick="window.location.href='all_folders.php'">
            <h3><?php echo Language::get('my_folders'); ?></h3>
            <ul class="content-list">
                <?php while ($folder = $recent_folders->fetch_assoc()): ?>
                <li>
                    <div class="content-info">
                        <div class="content-name"><?php echo htmlspecialchars($folder['folder_name']); ?></div>
                        <div class="content-meta">📁 <?php echo Language::get('personal_folder'); ?></div>
                    </div>
                    <div class="content-date"><?php echo date('m-d H:i', strtotime($folder['created_at'])); ?></div>
                </li>
                <?php endwhile; ?>
                <?php if ($recent_folders->num_rows === 0): ?>
                <li>
                    <div class="content-info">
                        <div class="content-name" style="color: var(--text-secondary);"><?php echo Language::get('no_folders_yet_principal'); ?></div>
                        <div class="content-meta"><?php echo Language::get('click_create_folder_to_start'); ?></div>
                    </div>
                </li>
                <?php endif; ?>
            </ul>
        </div>

        <!-- 我的群组 -->
        <div class="content-section" onclick="window.location.href='all_groups.php'">
            <h3><?php echo Language::get('my_groups'); ?></h3>
            <ul class="content-list">
                <?php while ($group = $my_group_list->fetch_assoc()): ?>
                <li>
                    <div class="content-info">
                        <div class="content-name"><?php echo htmlspecialchars($group['group_name']); ?></div>
                        <div class="content-meta">👥 <?php echo Language::get('joined_groups'); ?></div>
                    </div>
                    <div class="content-date"><?php echo date('m-d H:i', strtotime($group['joined_at'])); ?></div>
                </li>
                <?php endwhile; ?>
                <?php if ($my_group_list->num_rows === 0): ?>
                <li>
                    <div class="content-info">
                        <div class="content-name" style="color: var(--text-secondary);"><?php echo Language::get('no_groups_yet'); ?></div>
                        <div class="content-meta"><?php echo Language::get('contact_admin_for_group'); ?></div>
                    </div>
                </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>

    <!-- 操作按钮 -->
    <div class="action-buttons">
        <button onclick="openCreateFolderModal()" class="action-btn secondary"><?php echo Language::get('create_folder'); ?></button>
        <button onclick="openUploadFileModal()" class="action-btn success"><?php echo Language::get('upload_file'); ?></button>
        <a href="view_files.php" class="action-btn"><?php echo Language::get('my_files'); ?></a>
        <a href="all_folders.php" class="action-btn"><?php echo Language::get('my_folders'); ?></a>
    </div>
</div>

<!-- 创建文件夹弹窗 -->
<div id="createFolderModal" class="modal-overlay">
    <div class="modal" onclick="event.stopPropagation()">
        <div class="modal-header">
            <h3 class="modal-title"><?php echo Language::get('create_folder'); ?></h3>
            <button class="close-btn" onclick="closeModal('createFolderModal')">&times;</button>
        </div>
        <form method="post" action="create_folder_ajax.php" id="createFolderForm">
            <div class="form-group">
                <label class="form-label"><?php echo Language::get('folder_name'); ?></label>
                <input type="text" name="folder_name" required 
                       placeholder="<?php echo Language::get('enter_folder_name'); ?>" 
                       class="form-input">
                <div class="form-hint">
                    <?php echo Language::get('folder_name_hint'); ?>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-primary"><?php echo Language::get('create_folder'); ?></button>
                <button type="button" class="btn-secondary" onclick="closeModal('createFolderModal')">
                    <?php echo Language::get('cancel'); ?>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 上传选项弹窗 -->
<div id="uploadOptionsModal" class="modal-overlay">
    <div class="modal" onclick="event.stopPropagation()">
        <div class="modal-header">
            <h3 class="modal-title"><?php echo Language::get('upload_file'); ?></h3>
            <button class="close-btn" onclick="closeModal('uploadOptionsModal')">&times;</button>
        </div>
        <div class="upload-options">
            <div class="option-card" onclick="openUploadFileModal(); closeModal('uploadOptionsModal');">
                <div class="option-title"><?php echo Language::get('upload_files'); ?></div>
                <div class="option-desc"><?php echo Language::get('upload_files_desc'); ?></div>
            </div>
            <div class="option-card" onclick="window.location.href='all_folders.php'; closeModal('uploadOptionsModal');">
                <div class="option-title"><?php echo Language::get('browse_folders'); ?></div>
                <div class="option-desc"><?php echo Language::get('browse_folders_desc'); ?></div>
            </div>
        </div>
        <div class="form-actions">
            <button type="button" class="btn-secondary" onclick="closeModal('uploadOptionsModal')">
                <?php echo Language::get('cancel'); ?>
            </button>
        </div>
    </div>
</div>

<!-- 上传文件弹窗 -->
<div id="uploadFileModal" class="modal-overlay">
    <div class="modal" onclick="event.stopPropagation()">
        <div class="modal-header">
            <h3 class="modal-title"><?php echo Language::get('upload_file'); ?></h3>
            <button class="close-btn" onclick="closeModal('uploadFileModal')">&times;</button>
        </div>
        <form method="post" action="upload_file_ajax.php" id="uploadFileForm" enctype="multipart/form-data">
            <div class="form-group">
                <label class="form-label"><?php echo Language::get('select_files'); ?></label>
                <input type="file" name="files[]" multiple required class="form-input" accept="*/*">
                <div class="form-hint">
                    <?php echo Language::get('upload_hint'); ?>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label"><?php echo Language::get('target_folder'); ?> (<?php echo Language::get('optional'); ?>)</label>
                <select name="target_folder" class="form-input">
                    <option value=""><?php echo Language::get('root_directory'); ?></option>
                    <?php
                    // 获取用户的文件夹列表
                    $user_folders = $conn->query("SELECT folder_name FROM folders WHERE creator_id = $user_id ORDER BY created_at DESC");
                    while ($folder = $user_folders->fetch_assoc()) {
                        echo '<option value="' . htmlspecialchars($folder['folder_name']) . '">' . htmlspecialchars($folder['folder_name']) . '</option>';
                    }
                    ?>
                </select>
                <div class="form-hint">
                    <?php echo Language::get('folder_upload_hint'); ?>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-primary"><?php echo Language::get('start_upload'); ?></button>
                <button type="button" class="btn-secondary" onclick="closeModal('uploadFileModal')">
                    <?php echo Language::get('cancel'); ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // 弹窗控制函数
    function openCreateFolderModal() {
        document.getElementById('createFolderModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
        // 聚焦到输入框
        setTimeout(() => {
            document.querySelector('#createFolderModal input[name="folder_name"]').focus();
        }, 100);
    }

    function openUploadFileModal() {
        document.getElementById('uploadFileModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function showUploadOptions() {
        document.getElementById('uploadOptionsModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function closeModal(modalId) {
        if (modalId === 'settingsModal' && typeof closeSettingsModal === 'function') {
            closeSettingsModal();
            return;
        }
        document.getElementById(modalId).style.display = 'none';
        document.body.style.overflow = 'auto';
    }

    // 点击背景关闭弹窗
    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('createFolderModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal('createFolderModal');
            }
        });

        // 上传弹窗事件监听器
        document.getElementById('uploadFileModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal('uploadFileModal');
            }
        });

        document.getElementById('uploadOptionsModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal('uploadOptionsModal');
            }
        });

        // ESC键关闭弹窗
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const modals = ['createFolderModal', 'uploadOptionsModal', 'uploadFileModal'];
                modals.forEach(modalId => {
                    if (document.getElementById(modalId).style.display === 'flex') {
                        closeModal(modalId);
                    }
                });
            }
        });

        // 表单提交处理
        document.getElementById('createFolderForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const folderName = formData.get('folder_name');
            
            if (!folderName.trim()) {
                alert('<?php echo Language::get('please_enter_folder_name'); ?>');
                return;
            }

            // 发送AJAX请求
            fetch('create_folder_ajax.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('<?php echo Language::get('folder_created_successfully'); ?>');
                    closeModal('createFolderModal');
                    // 刷新页面以更新数据
                    location.reload();
                } else {
                    alert(data.message || '<?php echo Language::get('create_folder_failed'); ?>');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('<?php echo Language::get('create_folder_failed'); ?>');
            });
        });

        // 上传文件表单处理
        document.getElementById('uploadFileForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const files = formData.get('files');
            
            if (!files || files.length === 0) {
                alert('<?php echo Language::get('please_select_files'); ?>');
                return;
            }

            // 显示上传进度
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '⏳ <?php echo Language::get('uploading'); ?>...';
            submitBtn.disabled = true;

            // 发送AJAX请求
            fetch('upload_file_ajax.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('<?php echo Language::get('upload_successful'); ?>');
                    closeModal('uploadFileModal');
                    // 刷新页面以更新数据
                    location.reload();
                } else {
                    alert(data.message || '<?php echo Language::get('upload_failed'); ?>');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('<?php echo Language::get('upload_failed'); ?>');
            })
            .finally(() => {
                // 恢复按钮状态
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        });
    });
</script>

<script src="theme_switcher.js"></script>
</body>
</html>
