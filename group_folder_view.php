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

$user     = $_SESSION['user'];
$user_id  = $user['id'];

$group_id    = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
$folder_name = isset($_GET['folder_name']) ? trim($_GET['folder_name']) : '';

if ($group_id <= 0 || $folder_name === '') {
    die("非法访问");
}

// 检测是否为访客模式
$isGuest = isset($_GET['guest']) && $_GET['guest'] == '1';

// 校验成员身份（包括群主）
$isMember = false;
$isGroupOwner = false;
$isGroupAdmin = false;

// 检查是否为群组成员
$check = $conn->prepare("SELECT 1 FROM group_members WHERE group_id=? AND user_id=?");
$check->bind_param("ii",$group_id,$user_id);
$check->execute();
if ($check->get_result()->fetch_assoc()) {
    $isMember = true;
}

// 检查是否为群主
$ownerCheck = $conn->prepare("SELECT creator_id FROM `groups` WHERE id = ?");
$ownerCheck->bind_param("i", $group_id);
$ownerCheck->execute();
$ownerResult = $ownerCheck->get_result()->fetch_assoc();
if ($ownerResult && $ownerResult['creator_id'] == $user_id) {
    $isGroupOwner = true;
}

// 检查是否为群组管理员
if (!$isGroupOwner) {
    $adminCheck = $conn->prepare("SELECT is_admin FROM group_members WHERE group_id = ? AND user_id = ?");
    $adminCheck->bind_param("ii", $group_id, $user_id);
    $adminCheck->execute();
    $adminResult = $adminCheck->get_result()->fetch_assoc();
    if ($adminResult && $adminResult['is_admin'] == 1) {
        $isGroupAdmin = true;
    }
}

// 如果既不是成员也不是群主，检查访客权限
if (!$isMember && !$isGroupOwner) {
    if ($isGuest) {
        // 访客模式：检查文件夹是否允许访客查看
        $guestCheck = $conn->prepare("SELECT guest_visible FROM group_folders WHERE group_id = ? AND name = ?");
        $guestCheck->bind_param("is", $group_id, $folder_name);
        $guestCheck->execute();
        $guestResult = $guestCheck->get_result()->fetch_assoc();
        

        
        if (!$guestResult || $guestResult['guest_visible'] != 1) {
            die("此文件夹不允许访客查看，请申请加入群组");
        }
        // 访客有权限查看，继续执行
    } else {
        die("你不属于此群组");
    }
}

// 取文件夹 ID 和群组信息
$fs = $conn->prepare("SELECT gf.id, gf.guest_visible, g.join_code FROM group_folders gf JOIN `groups` g ON gf.group_id = g.id WHERE gf.group_id=? AND gf.name=?");
$fs->bind_param("is",$group_id,$folder_name);
$fs->execute();
$folder = $fs->get_result()->fetch_assoc();
if (!$folder) die("文件夹不存在");
$folder_id = $folder['id'];
$group_join_code = $folder['join_code'];

// 处理文件上传（访客模式下禁用）
if (!$isGuest && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_file_btn']) && isset($_FILES['file_upload'])) {
    $upload_dir = "uploads/group_files/";
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
    
    $upload_success = 0;
    $upload_errors = [];
    
    // 开始数据库事务
    $conn->begin_transaction();
    
    try {

    foreach ($_FILES['file_upload']['name'] as $index => $filename) {
        if ($_FILES['file_upload']['error'][$index] === UPLOAD_ERR_OK) {
            $tmp_path = $_FILES['file_upload']['tmp_name'][$index];
            $filename_clean = basename($filename);
            
            // 检查文件大小（50MB限制）
            $file_size = $_FILES['file_upload']['size'][$index];
            if ($file_size > 50 * 1024 * 1024) {
                $upload_errors[] = "文件过大：" . $filename_clean . "（最大50MB）";
                continue;
            }
            
            $save_name = uniqid('file_') . '_' . $filename_clean;
            $filepath = $upload_dir . $save_name;

            if (move_uploaded_file($tmp_path, $filepath)) {
                // 插入到 files 表，现在 $folder_id 已经定义
                $insert = $conn->prepare("INSERT INTO files (filename, filepath, group_id, folder_id, uploader) VALUES (?, ?, ?, ?, ?)");
                $insert->bind_param("ssiii", $filename_clean, $filepath, $group_id, $folder_id, $user_id);
                
                if ($insert->execute()) {
                    $upload_success++;
                } else {
                    $upload_errors[] = "数据库插入失败：" . $filename_clean . " - " . $conn->error;
                    // 如果数据库插入失败，删除已上传的文件
                    if (file_exists($filepath)) {
                        unlink($filepath);
                    }
                }
            } else {
                $upload_errors[] = "文件移动失败：" . $filename_clean;
            }
        } else {
            $upload_errors[] = "文件上传错误：" . $filename_clean;
        }
    }

        // 提交事务
        $conn->commit();
        
        // 重定向并显示结果
        if ($upload_success > 0 && empty($upload_errors)) {
            // 上传成功，直接重定向到文件夹页面，不显示成功提示
            header("Location: group_folder_view.php?group_id={$group_id}&folder_name=" . urlencode($folder_name));
        } elseif (!empty($upload_errors)) {
            $error_msg = urlencode(implode("; ", $upload_errors));
            header("Location: group_folder_view.php?group_id={$group_id}&folder_name=" . urlencode($folder_name) . "&upload_error=" . $error_msg);
        } else {
            header("Location: group_folder_view.php?group_id={$group_id}&folder_name=" . urlencode($folder_name) . "&upload_error=" . urlencode("没有文件成功上传"));
        }
        exit();
        
    } catch (Exception $e) {
        // 回滚事务
        $conn->rollback();
        $upload_errors[] = "系统错误：" . $e->getMessage();
        
        // 删除已上传的文件
        foreach ($_FILES['file_upload']['name'] as $index => $filename) {
            if ($_FILES['file_upload']['error'][$index] === UPLOAD_ERR_OK) {
                $save_name = uniqid('file_') . '_' . basename($filename);
                $filepath = $upload_dir . $save_name;
                if (file_exists($filepath)) {
                    unlink($filepath);
                }
            }
        }
        
        $error_msg = urlencode(implode("; ", $upload_errors));
        header("Location: group_folder_view.php?group_id={$group_id}&folder_name=" . urlencode($folder_name) . "&upload_error=" . $error_msg);
        exit();
    }
}

// 查询 files 表中的群组文件
$fstmt = $conn->prepare("
  SELECT f.id, f.filename, f.filepath, f.uploaded_at, f.uploader, 
         CASE 
           WHEN f.uploader IS NULL THEN '未知用户'
           WHEN u.username IS NULL THEN CONCAT('用户ID:', f.uploader)
           ELSE u.username
         END as uploader_name
  FROM files f
  LEFT JOIN users u ON f.uploader = u.id
  WHERE f.group_id=? AND f.folder_id=? 
  ORDER BY f.uploaded_at DESC
");
$fstmt->bind_param("ii",$group_id,$folder_id);
$fstmt->execute();
$files_result = $fstmt->get_result();

$files = [];
while ($file = $files_result->fetch_assoc()) {
    // 确保 uploader_name 有值
    if (empty($file['uploader_name'])) {
        if ($file['uploader'] === null) {
            $file['uploader_name'] = '未知用户';
        } else {
            $file['uploader_name'] = '用户ID:' . $file['uploader'];
        }
    }
    $files[] = $file;
}


?>
<!DOCTYPE html>
<html lang="<?php echo Language::getCurrentLang(); ?>" data-theme="<?php echo $current_theme; ?>">
<head>
  <meta charset="UTF-8">
  <title>📁 群组文件夹 - <?= htmlspecialchars($folder_name) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <link href="theme.css" rel="stylesheet">
  <style>
    body { 
      font-family:'Poppins',sans-serif; 
      background:var(--bg-primary); 
      color:var(--text-primary);
      padding:20px;
      transition: all 0.3s ease;
    }
    .top-bar { 
      display:flex; 
      justify-content:space-between; 
      margin-bottom:20px 
    }
    .btn {
      background:var(--button-bg); 
      color:var(--button-text); 
      padding:8px 16px; 
      border:none; 
      border-radius:6px;
      font-weight:600; 
      cursor:pointer; 
      transition:all 0.3s ease; 
      text-decoration:none;
    }
    .btn:hover { 
      background:var(--button-hover);
      transform: translateY(-1px);
    }
    h2 { 
      margin:20px 0;
      color:var(--text-primary);
    }
    .file-list { 
      display:flex; 
      flex-wrap:wrap; 
      gap:20px 
    }
    .file-card {
      position:relative;
      background:var(--card-bg); 
      padding:16px; 
      border-radius:8px;
      box-shadow:0 4px 12px var(--shadow-color);
      border: 1px solid var(--border-color);
      width:160px; 
      text-align:center;
      transition:transform .2s, box-shadow .2s;
    }
    .file-card:hover {
      transform:translateY(-4px);
      box-shadow:0 8px 20px var(--shadow-color);
    }
    .file-card img { 
      max-height:100px; 
      margin-bottom:8px; 
      cursor:pointer; 
      border-radius:4px 
    }
    .name { 
      font-size:14px; 
      margin-bottom:8px; 
      word-break:break-all;
      color:var(--text-primary);
    }
    .delete-btn {
      display:none;
      position:absolute; 
      top:8px; 
      right:8px;
      background:var(--danger-color); 
      padding:4px 6px; 
      border:none; 
      border-radius:4px;
      color:var(--button-text); 
      font-size:12px; 
      cursor:pointer;
    }
    /* 上传弹窗 */
    .modal {
      display: none; 
      position: fixed; 
      inset: 0;
      background: rgba(0, 0, 0, 0.6);
      backdrop-filter: blur(10px);
      justify-content: center; 
      align-items: center; 
      z-index: 1000;
      animation: fadeIn 0.3s ease;
    }
    
    .modal-content {
      background: var(--card-bg); 
      padding: 30px; 
      border-radius: 20px; 
      width: 90%;
      max-width: 500px;
      border: 1px solid var(--border-color);
      box-shadow: var(--shadow-large);
      color: var(--text-primary);
      animation: scaleIn 0.3s ease;
      position: relative;
    }
    
    .modal-content h3 { 
      margin: 0 0 25px 0;
      padding-bottom: 15px;
      border-bottom: 2px solid var(--border-color);
      font-size: 20px;
      font-weight: 600;
      color: var(--text-primary);
    }
    
    .form-group {
      margin-bottom: 20px;
    }
    
    .form-label {
      display: block;
      margin-bottom: 8px;
      font-weight: 500;
      color: var(--text-primary);
    }
    
    .form-input {
      width: 100%;
      padding: 12px 16px;
      border: 2px solid var(--border-color);
      border-radius: 12px;
      background: var(--input-bg);
      color: var(--text-primary);
      font-size: 14px;
      transition: all 0.3s ease;
    }
    
    .form-input:focus {
      outline: none;
      border-color: var(--accent-color);
      box-shadow: 0 0 0 3px rgba(var(--accent-rgb), 0.1);
    }
    
    .hint-text {
      font-size: 12px;
      color: var(--text-secondary);
      margin-top: 8px;
      line-height: 1.4;
    }
    
    .btn-submit {
      background: var(--gradient-primary);
      color: var(--button-text);
      padding: 12px 24px;
      border: none;
      border-radius: 12px;
      font-weight: 500;
      cursor: pointer;
      transition: all 0.3s ease;
      width: 100%;
      margin-top: 10px;
    }
    
    .btn-submit:hover {
      transform: translateY(-2px);
      box-shadow: var(--shadow-large);
    }
    
    .modal-close { 
      background: var(--bg-tertiary);
      color: var(--text-primary);
      border: 1px solid var(--border-color);
      padding: 10px 20px;
      border-radius: 12px;
      font-size: 14px;
      cursor: pointer;
      transition: all 0.3s ease;
    }
    
    .modal-close:hover { 
      background: var(--bg-secondary);
      transform: translateY(-1px);
    }
    
    @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
    }
    
    @keyframes scaleIn {
      from {
        opacity: 0;
        transform: scale(0.9);
      }
      to {
        opacity: 1;
        transform: scale(1);
      }
    }
    
    /* 图片预览弹窗样式 */
    .image-preview-content {
      width: 90%;
      max-width: 800px;
      max-height: 90vh;
      padding: 0;
      overflow: hidden;
    }
    
    .image-preview-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 20px 20px 0 20px;
      border-bottom: 1px solid var(--border-color);
    }
    
    .image-preview-header h3 {
      margin: 0;
      color: var(--text-primary);
    }
    
    .image-preview-container {
      padding: 20px;
      text-align: center;
      max-height: 60vh;
      overflow: auto;
    }
    
    .image-preview-container img {
      max-width: 100%;
      max-height: 100%;
      object-fit: contain;
      border-radius: 8px;
      box-shadow: 0 4px 12px var(--shadow-color);
    }
    
    .image-preview-actions {
      display: flex;
      justify-content: center;
      gap: 15px;
      padding: 20px;
      border-top: 1px solid var(--border-color);
    }
    
    .download-btn {
      background: var(--gradient-primary);
      color: var(--button-text);
    }
    
    /* 移动文件模态框样式 */
    .modal-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 20px 20px 0 20px;
      border-bottom: 1px solid var(--border-color);
    }
    
    .modal-header h3 {
      margin: 0;
      color: var(--text-primary);
      font-size: 18px;
      font-weight: 600;
    }
    
    .modal-close {
      background: none;
      border: none;
      font-size: 24px;
      cursor: pointer;
      color: var(--text-secondary);
      padding: 0;
      width: 30px;
      height: 30px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      transition: all 0.3s ease;
    }
    
    .modal-close:hover {
      background: var(--bg-tertiary);
      color: var(--text-primary);
    }
    
    .modal-body {
      padding: 25px;
    }
    
    .modal-body p {
      margin: 0 0 20px 0;
      color: var(--text-primary);
      font-size: 16px;
    }
    
    .folder-selection {
      margin-bottom: 25px;
    }
    
    .folder-selection label {
      display: block;
      margin-bottom: 8px;
      color: var(--text-primary);
      font-weight: 500;
    }
    
    .form-select {
      width: 100%;
      padding: 12px 16px;
      border: 2px solid var(--border-color);
      border-radius: 10px;
      background: var(--input-bg);
      color: var(--text-primary);
      font-size: 14px;
      transition: all 0.3s ease;
    }
    
    .form-select:focus {
      outline: none;
      border-color: var(--accent-color);
      box-shadow: 0 0 0 3px rgba(79, 172, 254, 0.1);
    }
    
    .file-list-preview h4 {
      margin: 0 0 15px 0;
      color: var(--text-primary);
      font-size: 16px;
      font-weight: 500;
    }
    
    .selected-files-list {
      max-height: 200px;
      overflow-y: auto;
      border: 1px solid var(--border-color);
      border-radius: 8px;
      padding: 15px;
      background: var(--bg-secondary);
    }
    
    .selected-files-list .file-item {
      display: flex;
      align-items: center;
      padding: 8px 0;
      border-bottom: 1px solid var(--border-color);
    }
    
    .selected-files-list .file-item:last-child {
      border-bottom: none;
    }
    
    .selected-files-list .file-icon {
      margin-right: 10px;
      font-size: 16px;
    }
    
    .selected-files-list .file-name {
      color: var(--text-primary);
      font-size: 14px;
      flex: 1;
    }
    
    .modal-footer {
      padding: 20px 25px;
      border-top: 1px solid var(--border-color);
      display: flex;
      justify-content: flex-end;
      gap: 15px;
    }
    
    .modal-cancel, .modal-confirm {
      padding: 10px 20px;
      border: none;
      border-radius: 8px;
      font-size: 14px;
      font-weight: 500;
      cursor: pointer;
      transition: all 0.3s ease;
      font-family: inherit;
    }
    
    .modal-cancel {
      background: var(--bg-tertiary);
      color: var(--text-primary);
    }
    
    .modal-cancel:hover {
      background: var(--bg-secondary);
    }
    
    .modal-confirm {
      background: var(--gradient-secondary);
      color: var(--text-primary);
    }
    
    .modal-confirm:hover {
      transform: translateY(-1px);
      box-shadow: 0 4px 15px var(--shadow-color);
    }
    
    /* 文件信息样式 */
    .file-info {
      margin-top: 8px;
      font-size: 12px;
      color: var(--text-secondary);
    }
    
    .uploader, .upload-time {
      margin: 2px 0;
      opacity: 0.8;
    }
    
    /* 批量操作相关样式 */
    .file-checkbox {
        position: absolute;
        top: 5px;
        left: 5px;
        width: 16px;
        height: 16px;
        cursor: pointer;
        accent-color: var(--accent-color);
        z-index: 10;
        display: none; /* 默认隐藏 */
    }
    
    /* 管理模式下显示复选框 */
    .manage-mode .file-checkbox {
        display: block;
    }
    
    .file-card.selected {
        background: rgba(79, 172, 254, 0.1) !important;
        border: 2px solid #4facfe !important;
        transform: scale(1.02);
    }
    
    .bulk-actions-toolbar {
        position: fixed;
        bottom: 20px;
        left: 50%;
        transform: translateX(-50%);
        background: var(--card-bg);
        border-radius: 16px;
        box-shadow: 0 8px 25px var(--shadow-color);
        border: 1px solid var(--border-color);
        padding: 15px 25px;
        z-index: 9995;
        display: none;
        animation: slideUpFade 0.3s ease;
        backdrop-filter: blur(20px);
        max-width: 90vw;
    }
    
    .bulk-actions-toolbar.visible {
        display: block;
    }
    
    .toolbar-content {
        display: flex;
        align-items: center;
        gap: 20px;
        flex-wrap: wrap;
    }
    
    .selection-info {
        font-size: 14px;
        font-weight: 500;
        color: var(--text-primary);
    }
    
    .selection-count {
        color: #4facfe;
        font-weight: 600;
    }
    
    .toolbar-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    
    .toolbar-btn {
        background: var(--gradient-secondary);
        color: var(--button-text);
        border: none;
        border-radius: 10px;
        padding: 8px 16px;
        font-size: 13px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 6px;
        font-family: inherit;
    }
    
    .toolbar-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 15px var(--shadow-color);
    }
    
    .download-btn {
        background: linear-gradient(135deg, #4facfe, #00f2fe);
    }
    
    .move-btn {
        background: linear-gradient(135deg, #4facfe, #00f2fe);
    }
    
    .remove-btn {
        background: linear-gradient(135deg, #ff6b6b, #ee5a24);
    }
    
    .clear-selection-btn {
        background: linear-gradient(135deg, #95a5a6, #7f8c8d);
    }
    
    @keyframes slideUpFade {
        from {
            opacity: 0;
            transform: translateX(-50%) translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
        }
    }
    
    /* 权限警告样式 */
    .permission-warning {
        background: linear-gradient(135deg, #ff6b6b, #ee5a52);
        color: white;
        padding: 8px 15px;
        border-radius: 8px;
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
        font-weight: 500;
        animation: slideInDown 0.3s ease;
    }
    
    .warning-icon {
        font-size: 16px;
    }
    
    .warning-text {
        flex: 1;
    }
    
    /* 禁用按钮样式 */
    .toolbar-btn.disabled {
        opacity: 0.5;
        cursor: not-allowed;
        background: var(--gradient-secondary) !important;
    }
    
    .toolbar-btn.disabled:hover {
        transform: none !important;
        box-shadow: 0 4px 15px var(--shadow-color) !important;
    }
    
    @keyframes slideInDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    /* 深色模式样式 */
    [data-theme="dark"] .bulk-actions-toolbar {
        background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
        border: 2px solid #404040;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.8),
                    0 0 0 1px rgba(255, 255, 255, 0.1);
    }
    
    /* 访客权限开关样式 */
    .guest-permission-toggle {
        display: flex;
        align-items: center;
        gap: 10px;
        background: var(--card-bg);
        padding: 8px 12px;
        border-radius: 8px;
        border: 1px solid var(--border-color);
    }
    
    .toggle-label {
        font-size: 12px;
        font-weight: 500;
        color: var(--text-primary);
        white-space: nowrap;
    }
    
    .toggle-switch {
        position: relative;
        display: inline-block;
        width: 44px;
        height: 24px;
    }
    
    .toggle-switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }
    
    .toggle-slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #ccc;
        transition: .4s;
        border-radius: 24px;
    }
    
    .toggle-slider:before {
        position: absolute;
        content: "";
        height: 18px;
        width: 18px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        transition: .4s;
        border-radius: 50%;
    }
    
    input:checked + .toggle-slider {
        background-color: #4CAF50;
    }
    
    input:checked + .toggle-slider:before {
        transform: translateX(20px);
    }
    
    /* 响应式设计 */
    @media (max-width: 768px) {
        .bulk-actions-toolbar {
            bottom: 15px;
            left: 15px;
            right: 15px;
            transform: none;
            padding: 12px 15px;
        }
        
        .toolbar-content {
            flex-direction: column;
            gap: 12px;
            text-align: center;
        }
        
        .toolbar-actions {
            justify-content: center;
        }
        
        .toolbar-btn {
            padding: 10px 16px;
            font-size: 14px;
        }
    }
    
    @media (max-width: 480px) {
        .toolbar-btn span:last-child {
            display: none;
        }
        
        .toolbar-btn {
            padding: 8px 12px;
        }
    }
  </style>
</head>
<body data-theme="<?php echo $current_theme; ?>" class="<?php echo isset($_GET['manage']) && $_GET['manage'] === '1' ? 'manage-mode' : ''; ?>">

<!-- 错误提示 -->

<?php if (isset($_GET['upload_error'])): ?>
  <div class="error-message" style="background: linear-gradient(135deg, #f44336, #da190b); color: white; padding: 15px 20px; border-radius: 12px; margin-bottom: 20px; text-align: center; box-shadow: 0 4px 15px rgba(244, 67, 54, 0.3);">
    ❌ 文件上传失败：<?= htmlspecialchars($_GET['upload_error']) ?>
  </div>
<?php endif; ?>

<div class="top-bar">
  <a href="group_view.php?group_id=<?= $group_id ?><?= $isGuest ? '&guest=1' : '' ?>" class="btn">← <?php echo Language::get('group_homepage'); ?></a>
  <div style="display: flex; align-items: center; gap: 15px;">
    <?php if (!$isGuest): ?>
      <button class="btn" onclick="openUpload()">📤 <?php echo Language::get('upload_files'); ?></button>
      <button class="btn" onclick="toggleManage()">🛠 <?php echo Language::get('manage_files'); ?></button>
    <?php else: ?>
      <button class="btn" onclick="requestJoinGroup()" style="background: linear-gradient(135deg, #4CAF50, #45a049);">🤝 申请加入群组</button>
    <?php endif; ?>
    
    <?php if (!$isGuest && ($isGroupOwner || $isGroupAdmin)): ?>
      <div class="guest-permission-toggle">
        <label class="toggle-label">访客浏览</label>
        <label class="toggle-switch">
          <input type="checkbox" id="guestVisibleToggle" <?= ($folder['guest_visible'] ?? 0) == 1 ? 'checked' : '' ?> onchange="toggleGuestPermission(this)">
          <span class="toggle-slider"></span>
        </label>
      </div>
    <?php endif; ?>
  </div>
</div>

<h2>📁 <?php echo Language::get('folder'); ?>：<?= htmlspecialchars($folder_name) ?></h2>

<?php if ($isGuest): ?>
  <div style="background: #ff9800; color: white; padding: 12px 20px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-size: 14px; font-weight: 500;">
    👁️ 访客模式 - 仅可浏览，不可操作文件
  </div>
<?php endif; ?>



<div class="file-list" id="fileList">
  <?php foreach($files as $f):
    $isImg = preg_match('/\.(jpe?g|png|gif|webp)$/i',$f['filename']);
  ?>
          <div class="file-card" id="card-<?= $f['id'] ?>" data-file-id="<?= $f['id'] ?>" data-uploader="<?= $f['uploader'] ?>" data-can-delete="<?= ($isGuest ? '0' : ($isGroupOwner || $isGroupAdmin || $f['uploader'] == $user_id)) ? '1' : '0' ?>">
        <?php if (!$isGuest): ?>
          <input type="checkbox" class="file-checkbox" data-file-id="<?= $f['id'] ?>" data-can-delete="<?= ($isGroupOwner || $isGroupAdmin || $f['uploader'] == $user_id) ? '1' : '0' ?>">
          <?php if ($isGroupOwner || $isGroupAdmin || $f['uploader'] == $user_id): ?>
            <button class="delete-btn" onclick="deleteFile(<?= $f['id'] ?>,'<?= addslashes($f['filepath']) ?>')"><?php echo Language::get('delete'); ?></button>
          <?php endif; ?>
        <?php endif; ?>
      <?php if($isImg): ?>
        <img src="<?= htmlspecialchars($f['filepath']) ?>" onclick="showImagePreview('<?= htmlspecialchars($f['filepath']) ?>', '<?= htmlspecialchars($f['filename']) ?>')">
      <?php else: ?>
        <div style="font-size:36px;margin-bottom:8px">📄</div>
      <?php endif; ?>
      <div class="name"><?= htmlspecialchars($f['filename']) ?></div>
      <div class="file-info">
        <div class="uploader">👤 <?= htmlspecialchars($f['uploader_name'] ?? '未知') ?></div>
        <div class="upload-time">📅 <?= date('Y-m-d H:i', strtotime($f['uploaded_at'])) ?></div>

      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- 上传弹窗 -->
<div id="uploadModal" class="modal">
  <div class="modal-content">
    <h3>📤 <?php echo Language::get('upload_files_to_folder'); ?></h3>
    <form method="post" enctype="multipart/form-data">
      <div class="form-group">
        <label class="form-label"><?php echo Language::get('select_files_multiple'); ?></label>
        <input type="file" name="file_upload[]" multiple required class="form-input">
        <div class="hint-text">
          <?php echo Language::get('file_upload_hint'); ?>
        </div>
      </div>
      <button type="submit" name="upload_file_btn" class="btn-submit">🚀 <?php echo Language::get('start_upload'); ?></button>
    </form>
  </div>
</div>

<!-- 图片预览弹窗 -->
<div id="imagePreviewModal" class="modal">
  <div class="modal-content image-preview-content">
    <div class="image-preview-header">
      <h3 id="imagePreviewTitle"><?php echo Language::get('image_preview'); ?></h3>
      <button class="modal-close" onclick="closeImagePreview()">✕</button>
    </div>
    <div class="image-preview-container">
      <img id="imagePreviewImg" src="" alt="图片预览">
    </div>
    <div class="image-preview-actions">
      <a id="imageDownloadLink" href="" download class="btn download-btn">📥 <?php echo Language::get('download'); ?></a>
      <button class="btn modal-close" onclick="closeImagePreview()"><?php echo Language::get('close'); ?></button>
    </div>
  </div>
</div>

<!-- 移动文件模态框 -->
<div id="moveFilesModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3>📁 <?php echo Language::get('move_files_to_folder'); ?></h3>
      <button class="modal-close" onclick="bulkActions.closeMoveModal()">✕</button>
    </div>
    <div class="modal-body">
      <p><?php echo Language::get('select_target_folder_for_files'); ?> <span id="moveFileCount">0</span> <?php echo Language::get('files'); ?>：</p>
      <div class="folder-selection">
        <label for="targetFolder"><?php echo Language::get('target_folder'); ?>：</label>
        <select id="targetFolder" class="form-select">
          <option value=""><?php echo Language::get('please_select_folder'); ?></option>
          <?php
          // 获取群组文件夹列表（排除当前文件夹）
          $folderStmt = $conn->prepare("SELECT id, name FROM group_folders WHERE group_id = ? AND id != ? ORDER BY name");
          $folderStmt->bind_param("ii", $group_id, $folder_id);
          $folderStmt->execute();
          $folders = $folderStmt->get_result();
          
          while ($folder = $folders->fetch_assoc()) {
              echo "<option value='{$folder['id']}'>{$folder['name']}</option>";
          }
          ?>
        </select>
      </div>
      <div class="file-list-preview">
        <h4><?php echo Language::get('selected_files'); ?>：</h4>
        <div id="selectedFilesList" class="selected-files-list">
          <!-- 动态填充选中的文件列表 -->
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="modal-cancel" onclick="bulkActions.closeMoveModal()"><?php echo Language::get('cancel'); ?></button>
      <button type="button" class="modal-confirm" onclick="bulkActions.moveSelectedFiles()"><?php echo Language::get('confirm_move'); ?></button>
    </div>
  </div>
</div>

<!-- 批量操作工具栏 -->
<div id="bulkActionsToolbar" class="bulk-actions-toolbar">
  <!-- 权限提示信息 -->
  <div id="permissionWarning" class="permission-warning" style="display: none;">
    <span class="warning-icon">⚠️</span>
    <span class="warning-text"><?php echo Language::get('selected_others_files_cannot_delete'); ?></span>
  </div>
  <div class="toolbar-content">
    <div class="selection-info">
      <span class="selection-count">0</span> <?php echo Language::get('files_selected'); ?>
    </div>
    <div class="toolbar-actions">
      <button class="toolbar-btn select-all-btn" onclick="bulkActions.selectAll()">
        <span>☑️</span>
        <span><?php echo Language::get('select_all'); ?></span>
      </button>
      <button class="toolbar-btn clear-selection-btn" onclick="bulkActions.clearSelection()">
        <span>❌</span>
        <span><?php echo Language::get('clear_selection'); ?></span>
      </button>
      <button class="toolbar-btn download-btn" onclick="bulkActions.downloadSelected()">
        <span>📥</span>
        <span><?php echo Language::get('download_selected'); ?></span>
      </button>
      <button class="toolbar-btn move-btn" onclick="bulkActions.showMoveModal()">
        <span>📁</span>
        <span><?php echo Language::get('move_to_folder'); ?></span>
      </button>
      <button class="toolbar-btn remove-btn" onclick="bulkActions.removeFromFolder()">
        <span>📤</span>
        <span><?php echo Language::get('remove_from_folder'); ?></span>
      </button>
    </div>
  </div>
</div>

<script>
// 管理模式：显示/隐藏删除按钮和复选框
function toggleManage() {
  const isManaging = document.body.classList.toggle('manage-mode');
  document.querySelectorAll('.delete-btn').forEach(b=>{
    b.style.display = isManaging ? 'inline-block' : 'none';
  });
  
  // 更新按钮文本
  const manageBtn = document.querySelector('button[onclick="toggleManage()"]');
  if (manageBtn) {
    manageBtn.textContent = isManaging ? '❌ <?php echo Language::get('exit_management'); ?>' : '🛠 <?php echo Language::get('manage_files'); ?>';
  }
  
  // 如果退出管理模式，清除选择
  if (!isManaging) {
    bulkActions.clearSelection();
  }
}

// 删除文件 AJAX
function deleteFile(id,path){
  if(!confirm('确认删除此文件？')) return;
  fetch('delete_file.php',{
    method:'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:new URLSearchParams({file_id:id,file_path:path})
  })
  .then(r=>r.json())
  .then(j=>{
    alert(j.message);
    if(j.success) document.getElementById('card-'+id).remove();
  })
  .catch(_=>alert('网络错误'));
}

// 弹窗
function openUpload(){ 
  document.getElementById('uploadModal').style.display = 'flex';
}

function closeUpload(){ 
  document.getElementById('uploadModal').style.display = 'none';
}

// 图片预览弹窗
function showImagePreview(imageSrc, filename) {
  const modal = document.getElementById('imagePreviewModal');
  const img = document.getElementById('imagePreviewImg');
  const title = document.getElementById('imagePreviewTitle');
  const downloadLink = document.getElementById('imageDownloadLink');
  
  // 设置图片源和标题
  img.src = imageSrc;
  title.textContent = filename;
  downloadLink.href = imageSrc;
  downloadLink.download = filename;
  
  // 显示弹窗
  modal.style.display = 'flex';
}

function closeImagePreview() {
  document.getElementById('imagePreviewModal').style.display = 'none';
}

// 上传文件处理（使用传统表单提交）
function uploadFiles() {
  // 这个函数现在不需要了，因为使用表单提交
  // 文件上传会通过 POST 请求处理
}

// 批量操作功能
const bulkActions = {
    selectedFiles: new Set(),
    
    init() {
        this.attachEventListeners();
        this.updateToolbarVisibility();
    },
    
    attachEventListeners() {
        // 监听复选框变化
        document.addEventListener('change', (e) => {
            if (e.target.classList.contains('file-checkbox')) {
                this.handleCheckboxChange(e.target);
            }
        });
        
        // 监听文件项点击（仅在管理模式下）
        document.addEventListener('click', (e) => {
            if (document.body.classList.contains('manage-mode')) {
                const fileCard = e.target.closest('.file-card');
                if (fileCard && !e.target.matches('a, button, input, .delete-btn')) {
                    const checkbox = fileCard.querySelector('.file-checkbox');
                    if (checkbox) {
                        checkbox.checked = !checkbox.checked;
                        this.handleCheckboxChange(checkbox);
                    }
                }
            }
        });
    },
    
    handleCheckboxChange(checkbox) {
        const fileId = checkbox.dataset.fileId;
        const fileCard = checkbox.closest('.file-card');
        
        if (checkbox.checked) {
            this.selectedFiles.add(fileId);
            fileCard?.classList.add('selected');
        } else {
            this.selectedFiles.delete(fileId);
            fileCard?.classList.remove('selected');
        }
        
        this.updateToolbar();
    },
    
    updateToolbar() {
        const count = this.selectedFiles.size;
        const countElement = document.querySelector('.selection-count');
        
        if (countElement) {
            countElement.textContent = count;
        }
        
        this.updateToolbarVisibility();
        this.updatePermissionStatus();
    },
    
    updateToolbarVisibility() {
        const toolbar = document.getElementById('bulkActionsToolbar');
        if (toolbar) {
            toolbar.classList.toggle('visible', this.selectedFiles.size > 0);
        }
    },
    
    // 检查选中文件的权限状态
    updatePermissionStatus() {
        const permissionWarning = document.getElementById('permissionWarning');
        const removeBtn = document.querySelector('.remove-btn');
        
        if (!permissionWarning || !removeBtn) return;
        
        let hasUnauthorizedFiles = false;
        let canDeleteAll = true;
        
        // 检查选中的文件权限
        this.selectedFiles.forEach(fileId => {
            const fileCard = document.querySelector(`[data-file-id="${fileId}"]`);
            if (fileCard) {
                const canDelete = fileCard.dataset.canDelete === '1';
                if (!canDelete) {
                    hasUnauthorizedFiles = true;
                    canDeleteAll = false;
                }
            }
        });
        
        // 显示/隐藏权限警告
        if (hasUnauthorizedFiles) {
            permissionWarning.style.display = 'block';
            removeBtn.disabled = true;
            removeBtn.classList.add('disabled');
            removeBtn.title = '选中的文件包含无权限删除的文件';
        } else {
            permissionWarning.style.display = 'none';
            removeBtn.disabled = false;
            removeBtn.classList.remove('disabled');
            removeBtn.title = '';
        }
    },
    
    selectAll() {
        const checkboxes = document.querySelectorAll('.file-checkbox');
        checkboxes.forEach(checkbox => {
            if (!checkbox.checked) {
                checkbox.checked = true;
                this.handleCheckboxChange(checkbox);
            }
        });
        
        // 选择完成后更新权限状态
        this.updatePermissionStatus();
    },
    
    clearSelection() {
        const checkboxes = document.querySelectorAll('.file-checkbox');
        checkboxes.forEach(checkbox => {
            if (checkbox.checked) {
                checkbox.checked = false;
                this.handleCheckboxChange(checkbox);
            }
        });
    },
    
    async downloadSelected() {
        if (this.selectedFiles.size === 0) {
            alert('请先选择要下载的文件');
            return;
        }
        
        try {
            const response = await fetch('bulk_download_simple.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    file_ids: Array.from(this.selectedFiles)
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                if (data.files.length === 1) {
                    // 单个文件直接下载
                    const file = data.files[0];
                    const link = document.createElement('a');
                    link.href = `bulk_download_simple.php?file_id=${file.id}`;
                    link.download = file.filename;
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    
                    alert('文件下载已开始');
                } else {
                    // 多个文件逐个下载
                    if (confirm(`将逐个下载 ${data.files.length} 个文件，确认继续？`)) {
                        for (let i = 0; i < data.files.length; i++) {
                            const file = data.files[i];
                            setTimeout(() => {
                                const link = document.createElement('a');
                                link.href = `bulk_download_simple.php?file_id=${file.id}`;
                                link.download = file.filename;
                                document.body.appendChild(link);
                                link.click();
                                document.body.removeChild(link);
                            }, i * 1000); // 每秒下载一个文件
                        }
                        
                        alert(`将开始下载 ${data.files.length} 个文件，请查看浏览器下载列表`);
                    }
                }
                
                // 清除选择
                setTimeout(() => {
                    this.clearSelection();
                }, 1000);
                
            } else {
                throw new Error(data.error || '下载失败');
            }
            
        } catch (error) {
            console.error('Download error:', error);
            alert('下载失败: ' + error.message);
        }
    },
    
    // 显示移动文件模态框
    showMoveModal() {
        if (this.selectedFiles.size === 0) {
            alert('请先选择要移动的文件');
            return;
        }
        
        // 更新文件数量显示
        document.getElementById('moveFileCount').textContent = this.selectedFiles.size;
        
        // 更新选中的文件列表
        this.updateSelectedFilesList();
        
        // 显示模态框
        document.getElementById('moveFilesModal').style.display = 'flex';
    },
    
    // 关闭移动文件模态框
    closeMoveModal() {
        document.getElementById('moveFilesModal').style.display = 'none';
        
        // 重置文件夹选择
        document.getElementById('targetFolder').value = '';
    },
    
    // 更新选中的文件列表显示
    updateSelectedFilesList() {
        const container = document.getElementById('selectedFilesList');
        container.innerHTML = '';
        
        this.selectedFiles.forEach(fileId => {
            const fileCard = document.querySelector(`[data-file-id="${fileId}"]`);
            if (fileCard) {
                const fileName = fileCard.querySelector('.name').textContent;
                const fileIcon = fileCard.querySelector('img') ? '🖼️' : '📄';
                
                const fileItem = document.createElement('div');
                fileItem.className = 'file-item';
                fileItem.innerHTML = `
                    <span class="file-icon">${fileIcon}</span>
                    <span class="file-name">${fileName}</span>
                `;
                
                container.appendChild(fileItem);
            }
        });
    },
    
    // 移动选中的文件
    async moveSelectedFiles() {
        const targetFolderId = document.getElementById('targetFolder').value;
        
        if (!targetFolderId) {
            alert('请选择目标文件夹');
            return;
        }
        
        if (this.selectedFiles.size === 0) {
            alert('请先选择要移动的文件');
            return;
        }
        
        try {
            const response = await fetch('move_files_to_group_folder.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    file_data: Array.from(this.selectedFiles).map(id => ({
                        id: parseInt(id),
                        source: 'files'
                    })),
                    target_folder_id: targetFolderId,
                    group_id: <?= $group_id ?>
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                alert(`成功移动 ${data.moved_count} 个文件到文件夹`);
                
                // 关闭模态框
                this.closeMoveModal();
                
                // 清除选择并刷新页面
                this.clearSelection();
                location.reload();
                
            } else {
                throw new Error(data.error || '移动失败');
            }
            
        } catch (error) {
            console.error('Move error:', error);
            alert('移动失败: ' + error.message);
        }
    },
    
    // 移出文件夹（不删除文件，仅移出当前文件夹）
    async removeFromFolder() {
        if (this.selectedFiles.size === 0) {
            alert('请先选择要移出的文件');
            return;
        }
        
        // 检查权限：只能移出自己有权限删除的文件
        let unauthorizedFiles = [];
        this.selectedFiles.forEach(fileId => {
            const fileCard = document.querySelector(`[data-file-id="${fileId}"]`);
            if (fileCard && fileCard.dataset.canDelete !== '1') {
                const fileName = fileCard.querySelector('.name')?.textContent || `文件ID: ${fileId}`;
                unauthorizedFiles.push(fileName);
            }
        });
        
        if (unauthorizedFiles.length > 0) {
            alert(`权限不足！以下文件无法移出：\n${unauthorizedFiles.join('\n')}\n\n只有文件上传者、群主或管理员可以移出文件。`);
            return;
        }
        
        if (!confirm(`确认将选中的 ${this.selectedFiles.size} 个文件移出当前文件夹吗？文件不会被删除，只是移出文件夹。`)) {
            return;
        }
        
        try {
            const response = await fetch('remove_files_from_folder.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    file_ids: Array.from(this.selectedFiles),
                    group_id: <?= $group_id ?>,
                    current_folder_id: <?= $folder_id ?>
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                alert(`成功移出 ${data.removed_count} 个文件`);
                
                // 清除选择并刷新页面
                this.clearSelection();
                location.reload();
                
            } else {
                throw new Error(data.error || '移出失败');
            }
            
        } catch (error) {
            console.error('Remove error:', error);
            alert('移出失败: ' + error.message);
        }
    }
};

  // 切换访客权限
  async function toggleGuestPermission(checkbox) {
    const isEnabled = checkbox.checked;
    const action = isEnabled ? '启用' : '禁用';
    
    if (!confirm(`确定要${action}访客浏览此文件夹的权限吗？`)) {
      // 如果用户取消，恢复开关状态
      checkbox.checked = !isEnabled;
      return;
    }
    
    try {
      const response = await fetch('toggle_folder_guest_permission.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          group_id: <?= $group_id ?>,
          folder_name: '<?= addslashes($folder_name) ?>',
          guest_visible: isEnabled ? 1 : 0
        })
      });
      
      const data = await response.json();
      
      if (data.success) {
        const status = isEnabled ? '✅ 已启用' : '❌ 已禁用';
        alert(`${status}访客浏览权限！`);
      } else {
        throw new Error(data.error || '权限设置失败');
      }
      
    } catch (error) {
      console.error('Toggle permission error:', error);
      alert('权限设置失败: ' + error.message);
      // 恢复开关状态
      checkbox.checked = !isEnabled;
    }
  }

  // 申请加入群组（访客模式）
  async function requestJoinGroup() {
    if (!confirm('确定要申请加入这个群组吗？')) {
        return;
    }
    
    try {
        const response = await fetch('join_group.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                group_id: <?= $group_id ?>,
                join_code: '<?= $group_join_code ?? '' ?>'
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('✅ 申请成功！您已加入群组，现在可以正常使用所有功能了。');
            // 刷新页面，移除访客模式
            location.href = 'group_folder_view.php?group_id=<?= $group_id ?>&folder_name=<?= urlencode($folder_name) ?>';
        } else {
            throw new Error(data.error || '申请加入群组失败');
        }
        
    } catch (error) {
        console.error('Request join group error:', error);
        alert('申请失败: ' + error.message);
    }
  }

  // 页面加载完成后初始化批量操作功能
  document.addEventListener('DOMContentLoaded', function() {
      bulkActions.init();
      
      // 点击弹窗外部关闭弹窗
      window.addEventListener('click', function(e) {
          const uploadModal = document.getElementById('uploadModal');
          const imagePreviewModal = document.getElementById('imagePreviewModal');
          const moveFilesModal = document.getElementById('moveFilesModal');
          
          if (e.target === uploadModal) {
              closeUpload();
          }
          if (e.target === imagePreviewModal) {
              closeImagePreview();
          }
          if (e.target === moveFilesModal) {
              bulkActions.closeMoveModal();
          }
      });
      
      // 自动隐藏成功/错误提示消息
      const successMessage = document.querySelector('.success-message');
      const errorMessage = document.querySelector('.error-message');
      
      if (successMessage) {
          setTimeout(() => {
              successMessage.style.transition = 'opacity 0.5s ease';
              successMessage.style.opacity = '0';
              setTimeout(() => successMessage.remove(), 500);
          }, 3000);
      }
      
      if (errorMessage) {
          setTimeout(() => {
              errorMessage.style.transition = 'opacity 0.5s ease';
              errorMessage.style.opacity = '0';
              setTimeout(() => errorMessage.remove(), 500);
          }, 5000);
      }
  });
</script>

  <!-- 引入主题切换器 -->
  <script src="theme_switcher.js"></script>
</body>
</html>
