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

// 检查用户是否已登录
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user']['id'];
$groups = [];

// 获取语言相关变量
$current_lang = Language::getCurrentLang();
$browser_langs = Language::getBrowserLanguages();
$available_langs = Language::getAvailableLanguages();

$stmt = $conn->prepare("SELECT g.id, g.group_name
                        FROM `groups` g
                        JOIN group_members gm ON g.id = gm.group_id
                        WHERE gm.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $groups[] = $row;
}

// 统计数据
$fileCount = 0;
$folderCount = 0;
$usedSizeMB = 0;

// 获取文件数和总大小
$stmt = $conn->prepare("SELECT COUNT(*) AS total_files FROM files WHERE uploader = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $fileCount = $row['total_files'];
    $usedSizeMB = 0; // 暂时设为0，因为file_size字段可能不存在
}

// 获取文件夹数
$stmt = $conn->prepare("SELECT COUNT(*) AS total_folders FROM folders WHERE creator_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $folderCount = $row['total_folders'];
}

// 假设每个用户最大存储 10MB（可改）
$maxSizeMB = 10;



$username = htmlspecialchars($_SESSION['user']['username']);
$email = htmlspecialchars($_SESSION['user']['email'] ?? '');
?>
<!DOCTYPE html>
<html lang="<?php echo Language::getCurrentLang(); ?>">
<head>
  <meta charset="UTF-8">
  <title><?php echo Language::get('user_dashboard'); ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <link href="theme.css" rel="stylesheet">
  <link href="dashboard_enhanced.css" rel="stylesheet">
  <style>
    :root {
      --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
      --warning-gradient: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
      --danger-gradient: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
      --info-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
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

    /* 左上角按钮容器样式 */
    .top-left-buttons-container {
        position: absolute;
        top: 20px;
        left: 20px;
        width: auto;
        margin-bottom: 0;
        z-index: 10000;
        pointer-events: auto;
    }

    .top-left-buttons-wrapper {
        display: flex;
        gap: 15px;
        align-items: center;
        justify-content: flex-start;
        pointer-events: auto;
        padding: 10px;
    }
    
    /* 左上角按钮样式优化 */
    .top-left-buttons-container .button-wrapper {
        position: static !important;
        top: auto !important;
        right: auto !important;
        float: none !important;
        margin: 0 !important;
        transform: none !important;
        display: inline-block !important;
        z-index: 10001 !important;
        pointer-events: auto !important;
    }
    
    .top-left-buttons-container .notification-btn,
    .top-left-buttons-container .profile-btn {
        position: static !important;
        top: auto !important;
        right: auto !important;
        float: none !important;
        margin: 0 !important;
        transform: none !important;
        display: inline-block !important;
        z-index: 10001 !important;
        cursor: pointer !important;
        pointer-events: auto !important;
        opacity: 1 !important;
        visibility: visible !important;
    }
    
    /* 覆盖通知按钮组件的绝对定位 */
    .top-left-buttons-container .notification-container {
        position: static !important;
        top: auto !important;
        right: auto !important;
        float: none !important;
        margin: 0 !important;
        transform: none !important;
        display: inline-block !important;
        z-index: 10001 !important;
    }
    
    /* 覆盖个人资料按钮组件的绝对定位 */
    .top-left-buttons-container .profile-container {
        position: static !important;
        top: auto !important;
        right: auto !important;
        float: none !important;
        margin: 0 !important;
        transform: none !important;
        display: inline-block !important;
        z-index: 10001 !important;
    }
    
    /* 增强左上角按钮的视觉效果 */
    .top-left-buttons-container .notification-btn:hover,
    .top-left-buttons-container .profile-btn:hover {
        transform: translateY(-2px) scale(1.05) !important;
        box-shadow: 0 6px 20px rgba(79, 70, 229, 0.4) !important;
    }
    
    /* 强制显示左上角按钮 */
    .top-left-buttons-container * {
        pointer-events: auto !important;
    }
    
    /* 确保下拉菜单正确显示 */
    .top-left-buttons-container .notification-dropdown,
    .top-left-buttons-container .profile-dropdown {
        position: absolute !important;
        top: 60px !important;
        left: 0 !important;
        z-index: 10002 !important;
    }

    /* 右上角按钮容器样式 */
    .top-buttons-container {
        position: absolute;
        top: 20px;
        right: 20px;
        width: auto;
        margin-bottom: 0;
        z-index: 10000;
    }

    .top-buttons-wrapper {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        padding: 10px;
    }
    
    /* 使用手册按钮放在最右边 */
    .button-row {
        display: flex;
        align-items: center;
        padding: 5px;
        justify-content: flex-end;
    }
    
    /* 按钮包装器样式优化 */
    .button-wrapper {
        position: static !important;
        top: auto !important;
        right: auto !important;
        float: none !important;
        margin: 0 !important;
        transform: none !important;
        display: inline-block;
    }
    
    /* 覆盖按钮组件的绝对定位 */
    .top-buttons-container .user-manual-btn,
    .top-buttons-container .notification-btn,
    .top-buttons-container .profile-btn {
        position: static !important;
        top: auto !important;
        right: auto !important;
        float: none !important;
        margin: 0 !important;
        transform: none !important;
        display: inline-block !important;
    }
    
    /* 使用更强的选择器来覆盖样式 */
    body .top-buttons-container .user-manual-btn,
    body .top-buttons-container .notification-btn,
    body .top-buttons-container .profile-btn {
        position: static !important;
        top: auto !important;
        right: auto !important;
        float: none !important;
        margin: 0 !important;
        transform: none !important;
        display: inline-block !important;
    }

    /* 设置和登出按钮样式 */
    .settings-btn, .logout-btn {
        background: var(--secondary-gradient);
        color: white;
        border: none;
        border-radius: 25px;
        padding: 12px 20px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        box-shadow: var(--shadow-soft);
        transition: var(--transition);
        text-decoration: none;
        display: inline-block;
        border: 2px solid rgba(255, 255, 255, 0.2);
        min-width: 120px;
        text-align: center;
    }

    .settings-btn:hover, .logout-btn:hover {
        transform: translateY(-3px);
        box-shadow: var(--shadow-hover);
        background: linear-gradient(135deg, #ab47bc, #ce93d8);
    }

    .logout-btn {
        background: var(--danger-gradient);
        box-shadow: 0 4px 15px rgba(255, 77, 77, 0.4);
    }

    .logout-btn:hover {
        box-shadow: 0 6px 20px rgba(255, 77, 77, 0.5);
        background: linear-gradient(135deg, #ff6b6b, #ff8a80);
    }

    /* 响应式设计 */
    @media (max-width: 768px) {
        .top-left-buttons-container {
            top: 15px;
            left: 15px;
            padding: 15px;
        }
        
        .top-buttons-container {
            top: 15px;
            right: 15px;
            padding: 15px;
        }
        
        .button-row {
            gap: 10px;
        }
        
        .top-left-buttons-wrapper {
            gap: 10px;
        }
        
        .settings-btn, .logout-btn {
            padding: 10px 16px;
            font-size: 13px;
            min-width: 100px;
        }
    }

    @media (max-width: 480px) {
        .top-left-buttons-container {
            top: 10px;
            left: 10px;
            padding: 10px;
        }
        
        .top-buttons-container {
            top: 10px;
            right: 10px;
            padding: 10px;
        }
        
        .button-row {
            gap: 8px;
        }
        
        .top-left-buttons-wrapper {
            gap: 8px;
        }
        
        .settings-btn, .logout-btn {
            padding: 8px 12px;
            font-size: 12px;
            min-width: 80px;
        }
    }

    .main-container {
      padding: 40px 30px 40px;
      max-width: 1200px;
      margin: 0 auto;
    }

    .welcome-section {
      background: var(--primary-gradient);
      padding: 50px 40px;
      border-radius: var(--border-radius);
      box-shadow: var(--shadow-soft);
      border: 1px solid rgba(255, 255, 255, 0.2);
      margin-bottom: 50px;
      text-align: center;
      backdrop-filter: blur(10px);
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

    .welcome-section h2 {
      margin: 0 0 20px;
      font-size: 2.5em;
      font-weight: 700;
      color: white;
      position: relative;
      z-index: 1;
    }

    .welcome-section p {
      color: rgba(255, 255, 255, 0.9);
      font-size: 1.2em;
      line-height: 1.6;
      margin: 0;
      position: relative;
      z-index: 1;
    }

    .stats-container {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 25px;
      margin-bottom: 50px;
    }

    .stats-card {
      background: var(--card-bg);
      padding: 35px;
      border-radius: var(--border-radius);
      box-shadow: var(--shadow-soft);
      text-align: center;
      border: 2px solid transparent;
      backdrop-filter: blur(10px);
      transition: var(--transition);
      position: relative;
      overflow: hidden;
    }

    .stats-card::before {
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

    .stats-card:hover::before {
      transform: scaleX(1);
    }

    .stats-card:hover {
      transform: translateY(-8px);
      box-shadow: var(--shadow-hover);
      border-color: var(--primary-color);
    }

    .stats-card h3 {
      margin: 0 0 20px;
      color: var(--accent-color);
      font-size: 1.6em;
      font-weight: 600;
    }

    .stats-card p {
      color: var(--text-primary);
      font-size: 1.5em;
      font-weight: 700;
      margin: 0;
    }

    .upload-section {
      background: var(--card-bg);
      padding: 45px;
      border-radius: var(--border-radius);
      box-shadow: var(--shadow-soft);
      border: 2px solid transparent;
      margin-bottom: 50px;
      text-align: center;
      backdrop-filter: blur(10px);
      transition: var(--transition);
      position: relative;
      overflow: hidden;
    }

    .upload-section::before {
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

    .upload-section:hover::before {
      transform: scaleX(1);
    }

    .upload-section:hover {
      border-color: var(--success-color);
      box-shadow: var(--shadow-hover);
    }

    .upload-section button {
      background: var(--success-gradient);
      color: var(--text-primary);
      padding: 20px 45px;
      border: none;
      border-radius: 50px;
      font-weight: 600;
      font-size: 18px;
      cursor: pointer;
      transition: var(--transition);
      box-shadow: var(--shadow-soft);
      position: relative;
      overflow: hidden;
      border: 2px solid transparent;
    }

    .upload-section button::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
      transition: left 0.6s;
    }

    .upload-section button:hover::before {
      left: 100%;
    }

    .upload-section button:hover {
      transform: translateY(-5px);
      box-shadow: var(--shadow-hover);
      border-color: var(--success-color);
    }

    .quick-actions {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 25px;
      margin-bottom: 50px;
    }

    .action-card {
      background: var(--card-bg);
      padding: 35px;
      border-radius: var(--border-radius);
      box-shadow: var(--shadow-soft);
      text-decoration: none;
      color: var(--text-primary);
      transition: var(--transition);
      border: 2px solid transparent;
      backdrop-filter: blur(10px);
      position: relative;
      overflow: hidden;
    }

    .action-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 4px;
      background: var(--primary-gradient);
      transform: scaleX(0);
      transition: transform 0.3s ease;
    }

    .action-card:hover::before {
      transform: scaleX(1);
    }

    .action-card:hover {
      transform: translateY(-10px);
      box-shadow: var(--shadow-hover);
      border-color: var(--primary-color);
    }

    .action-card h3 {
      margin: 0 0 20px;
      color: var(--text-primary);
      font-size: 1.5em;
      font-weight: 600;
    }

    .action-card p {
      color: var(--text-secondary);
      margin: 0;
      line-height: 1.6;
      font-size: 1em;
    }

    /* 图标颜色美化 */
    .action-card[href*="view_files"] h3::before { color: #ff9800; }
    .action-card[href*="all_folders"] h3::before { color: #ff9800; }
    .action-card[href*="share"] h3::before { color: #4caf50; }
    .action-card[href*="all_groups"] h3::before { color: #9c27b0; }

    /* 统计卡片图标颜色 */
    .stats-card:first-child h3::before { color: #2196f3; }
    .stats-card:last-child h3::before { color: #ff9800; }

    /* 模态框样式优化 */
    .modal {
      display: none;
      position: fixed;
      z-index: 999;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      backdrop-filter: blur(10px);
      background-color: rgba(0, 0, 0, 0.6);
    }

    .modal-content {
      background: var(--card-bg);
      border-radius: var(--border-radius);
      padding: 40px;
      max-width: 600px;
      max-height: 85vh;
      margin: 60px auto;
      box-shadow: var(--shadow-hover);
      animation: slideIn 0.4s ease-out;
      overflow-y: auto;
      overflow-x: hidden;
      border: 1px solid var(--border-color);
      backdrop-filter: blur(15px);
    }

    @keyframes slideIn {
      from { transform: translateY(-60px); opacity: 0; }
      to { transform: translateY(0); opacity: 1; }
    }

    .modal-close {
      float: right;
      font-size: 28px;
      font-weight: bold;
      cursor: pointer;
      color: var(--text-muted);
      transition: var(--transition);
      margin-top: -15px;
      margin-right: -15px;
      width: 40px;
      height: 40px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .modal-close:hover {
      color: var(--text-primary);
      background: var(--hover-bg);
    }

    /* 表单样式优化 */
    .modal-content label {
      display: block;
      margin: 25px 0 10px;
      color: var(--text-primary);
      font-weight: 600;
      font-size: 16px;
    }

    .modal-content input[type="text"],
    .modal-content input[type="password"],
    .modal-content input[type="email"],
    .modal-content select {
      width: 100%;
      padding: 15px 20px;
      border: 2px solid var(--border-light);
      border-radius: 15px;
      margin-bottom: 10px;
      font-size: 16px;
      background: var(--input-bg);
      color: var(--text-primary);
      transition: var(--transition);
      box-sizing: border-box;
    }

    .modal-content input[type="text"]:focus,
    .modal-content input[type="password"]:focus,
    .modal-content input[type="email"]:focus,
    .modal-content select:focus {
      outline: none;
      border-color: var(--accent-color);
      box-shadow: 0 0 0 4px rgba(25, 118, 210, 0.1);
    }

    .modal-content input[readonly] {
      background-color: var(--bg-secondary);
      color: var(--text-muted);
      border-color: var(--border-light);
    }

    .modal-content button {
      background: var(--primary-gradient);
      color: var(--button-text);
      padding: 15px 30px;
      border: none;
      border-radius: 15px;
      cursor: pointer;
      font-weight: 600;
      font-size: 16px;
      transition: var(--transition);
      margin: 15px 8px;
      box-shadow: var(--shadow-soft);
    }

    .modal-content button:hover {
      transform: translateY(-3px);
      box-shadow: var(--shadow-hover);
    }

    /* 上传模态框特殊样式 */
    #uploadModal .modal-content {
      background: var(--card-bg);
      border-radius: var(--border-radius);
      padding: 40px;
      max-width: 550px;
      margin: 80px auto;
      box-shadow: var(--shadow-hover);
      animation: slideIn 0.3s ease-out;
    }

    #uploadModal input[type="file"] {
      margin-top: 15px;
      padding: 12px;
      border: 2px solid var(--input-border);
      border-radius: 12px;
      background: var(--input-bg);
      width: 100%;
      font-size: 16px;
      transition: var(--transition);
    }

    #uploadModal input[type="file"]:focus {
      border-color: var(--accent-color);
      box-shadow: 0 0 0 4px rgba(25, 118, 210, 0.1);
    }

    #uploadModal select {
      margin-top: 15px;
      padding: 15px 20px;
      border: 2px solid var(--border-light);
      border-radius: 12px;
      background: var(--input-bg);
      color: var(--text-primary);
      font-size: 16px;
      transition: var(--transition);
    }

    #uploadModal select:focus {
      border-color: var(--accent-color);
      box-shadow: 0 0 0 4px rgba(25, 118, 210, 0.1);
    }

    /* 分隔线样式 */
    hr {
      border: none;
      height: 2px;
      background: var(--border-light);
      margin: 30px 0;
    }

    /* 响应式设计 */
    @media (max-width: 768px) {
      .main-container {
        padding: 40px 20px 30px;
      }

      .welcome-section {
        padding: 40px 25px;
        margin-bottom: 40px;
      }

      .welcome-section h2 {
        font-size: 2.2em;
      }

      .stats-container {
        grid-template-columns: 1fr;
        gap: 20px;
        margin-bottom: 40px;
      }

      .quick-actions {
        grid-template-columns: 1fr;
        gap: 20px;
        margin-bottom: 40px;
      }

      .modal-content {
        margin: 40px 20px;
        padding: 30px;
      }

      .upload-section {
        padding: 35px 25px;
      }

      .upload-section button {
        padding: 18px 35px;
        font-size: 16px;
      }
    }

    @media (max-width: 480px) {
      .main-container {
        padding: 30px 15px 20px;
      }

      .welcome-section {
        padding: 30px 20px;
      }

      .welcome-section h2 {
        font-size: 2em;
      }

      .stats-card,
      .action-card {
        padding: 30px 25px;
      }

      .upload-section {
        padding: 30px 20px;
      }

      .upload-section button {
        padding: 16px 30px;
        font-size: 15px;
      }
    }
  </style>
</head>
<body data-theme="<?php echo $current_theme; ?>">
    <?php include 'settings_modal.php'; ?>

    <!-- 左上角按钮容器 -->
    <div class="top-left-buttons-container">
        <div class="top-left-buttons-wrapper">
            <div class="button-wrapper">
                <?php include 'notification_button.php'; ?>
            </div>
            <div class="button-wrapper">
                <?php include 'profile_button.php'; ?>
            </div>
        </div>
    </div>

    <!-- 右上角按钮容器 -->
    <div class="top-buttons-container">
        <div class="top-buttons-wrapper">
            <!-- 使用手册按钮放在最右边 -->
            <div class="button-row">
                <div class="button-wrapper">
                    <?php include 'user_manual_button.php'; ?>
                </div>
            </div>
        </div>
    </div>


<!-- 上传文件弹窗 -->
<div id="uploadModal" class="modal" onclick="closeOnOverlayClick(event)">
  <div class="modal-content" onclick="event.stopPropagation()">
    <span class="modal-close" onclick="closeUploadModal()">&times;</span>
    <h3>📤 <?php echo Language::get('upload_file'); ?></h3>
    <form action="upload.php" method="POST" enctype="multipart/form-data" onsubmit="return validateUpload()">
      <label><?php echo Language::get('select_file'); ?>：</label>
      <input type="file" name="files[]" id="uploadFiles" multiple required>

      <label><?php echo Language::get('upload_method'); ?>：</label>
      <select name="upload_type" id="uploadType" onchange="toggleGroupSelection()" required>
        <option value="normal"><?php echo Language::get('normal_upload'); ?></option>
        <option value="group"><?php echo Language::get('upload_to_group'); ?></option>
      </select>

      <div id="groupSelectContainer" style="margin-top:10px; display:none;">
        <label><?php echo Language::get('select_groups'); ?>（<?php echo Language::get('multiple_select'); ?>）：</label>
        <select name="group_ids[]" multiple size="5" style="width:100%; padding:8px; border-radius:10px;">
          <?php foreach ($groups as $group): ?>
            <option value="<?= $group['id'] ?>"><?= htmlspecialchars($group['group_name']) ?></option>
          <?php endforeach; ?>
        </select> 
      </div>

      <button type="submit">✅ <?php echo Language::get('upload'); ?></button>
      <button type="button" onclick="closeUploadModal()">❌ <?php echo Language::get('cancel'); ?></button>
    </form>
  </div>
</div>

<!-- 主要内容容器 -->
<div class="main-container">
  <!-- 欢迎信息 -->
  <div class="welcome-section">
    <h2>👋 <?php echo Language::get('welcome'); ?>，<?= $username ?>！</h2>
    <p><?php echo Language::get('welcome_message'); ?></p>
  </div>

  <!-- 统计卡片 -->
  <div class="stats-container">
    <div class="stats-card">
      <h3>📄 <?php echo Language::get('uploaded_files'); ?></h3>
      <p><?= $fileCount ?> <?php echo Language::get('files'); ?></p>
    </div>
    <div class="stats-card">
      <h3>📂 <?php echo Language::get('created_folders'); ?></h3>
      <p><?= $folderCount ?> <?php echo Language::get('folders'); ?></p>
    </div>
  </div>

  <!-- 上传文件 -->
  <div class="upload-section">
   <button onclick="openUploadModal()">📤 <?php echo Language::get('upload_file'); ?></button>
  </div>

  <!-- 快捷卡片 -->
  <div class="quick-actions">
    <a href="view_files.php" class="action-card">
      <h3>📁 <?php echo Language::get('my_files'); ?></h3>
      <p><?php echo Language::get('view_manage_files'); ?></p>
    </a>
    <a href="all_folders.php" class="action-card">
      <h3>📂 <?php echo Language::get('folder_overview'); ?></h3>
      <p><?php echo Language::get('browse_created_folders'); ?></p>
    </a>
    <a href="share.php" class="action-card">
      <h3>🤝 <?php echo Language::get('share_requests'); ?></h3>
      <p><?php echo Language::get('send_view_share_requests'); ?></p>
    </a>
    <a href="all_groups.php" class="action-card">
      <h3>👥 <?php echo Language::get('my_groups'); ?></h3>
      <p><?php echo Language::get('view_manage_groups'); ?></p>
    </a>
  </div>
</div>

<script>


function openUploadModal() {
  document.getElementById('uploadModal').style.display = 'block';
}



function closeUploadModal() {
  document.getElementById('uploadModal').style.display = 'none';
}

function closeOnOverlayClick(event) {
  if (event.target.classList.contains('modal')) {
    closeUploadModal();
  }
}



function validateUpload() {
  const files = document.getElementById('uploadFiles').files;
  if (files.length === 0) {
    alert('<?php echo Language::get('select_at_least_one_file'); ?>');
    return false;
  }
  return true;
}
function toggleGroupSelection() {
  const type = document.getElementById('uploadType').value;
  document.getElementById('groupSelectContainer').style.display = (type === 'group') ? 'block' : 'none';
}




  
</script>

<!-- 引入主题切换器 -->
<script src="theme_switcher.js"></script>

</body>
</html>
