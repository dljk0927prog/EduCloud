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

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$user_id     = $_SESSION['user']['id'];
$search      = isset($_GET['search']) ? "%" . trim($_GET['search']) . "%" : "%";
$filter_ext  = isset($_GET['ext'])    ? strtolower(trim($_GET['ext'])) : "";
$manage_mode = isset($_GET['manage']) && $_GET['manage'] === '1';
$image_exts  = ['jpg','jpeg','png','gif','bmp','webp'];

// 删除文件 - 现在使用 delete_file.php 处理
// 删除逻辑已移至 delete_file.php 以保持一致性

// 查询自己上传的文件
$stmt = $conn->prepare("
    SELECT * FROM files 
    WHERE uploader = ? AND filename LIKE ?
    " . ($filter_ext ? " AND LOWER(filename) LIKE ? " : "") . "
    ORDER BY uploaded_at DESC
");
if ($filter_ext) {
    $ext_param = "%." . $filter_ext;
    $stmt->bind_param("iss", $user_id, $search, $ext_param);
} else {
    $stmt->bind_param("is", $user_id, $search);
}
$stmt->execute();
$my_files = $stmt->get_result();

// 查询共享文件
$share_sql = "
  SELECT f.* FROM files f
  JOIN share_requests sr
    ON (
         (sr.sender_id   = ? AND sr.receiver_id = f.uploader)
      OR (sr.receiver_id = ? AND sr.sender_id   = f.uploader)
    )
  WHERE sr.status = 'accepted'
    AND f.filename LIKE ?
  ORDER BY f.uploaded_at DESC
";
$stmt2 = $conn->prepare($share_sql);
if ($filter_ext) {
    $stmt2->bind_param("iiss", $user_id, $user_id, $search, $ext_param);
} else {
    $stmt2->bind_param("iis", $user_id, $user_id, $search);
}
$stmt2->execute();
$shared_files = $stmt2->get_result();

// 查询群组列表（供上传选择）
$groups = [];
$gstmt = $conn->prepare("
  SELECT g.id, g.group_name
  FROM `groups` g
  JOIN group_members gm ON g.id = gm.group_id
  WHERE gm.user_id = ?
");
$gstmt->bind_param("i", $user_id);
$gstmt->execute();
$gres = $gstmt->get_result();
while ($g = $gres->fetch_assoc()) {
    $groups[] = $g;
}

// 查询用户创建的文件夹
$folders = [];
$fstmt = $conn->prepare("
  SELECT id, folder_name, created_at
  FROM folders 
  WHERE creator_id = ?
  ORDER BY folder_name ASC
");
$fstmt->bind_param("i", $user_id);
$fstmt->execute();
$fres = $fstmt->get_result();
while ($f = $fres->fetch_assoc()) {
    $folders[] = $f;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8">
  <title>📁 我的文件</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <link href="theme.css" rel="stylesheet">
  <style>
    body { 
      font-family:'Poppins',sans-serif; 
      background: var(--bg-gradient-primary);
      padding: 40px; 
      position: relative; 
      color: var(--text-primary);
      transition: all 0.3s ease;
    }
    
    h1 { 
      text-align: center; 
      color: var(--text-primary); 
      margin: 60px 0 30px 0;
      font-size: 32px;
      font-weight: 700;
      text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    /* 返回仪表板按钮 - 优化样式 */
    .back-home {
      position: fixed;
      top: 20px;
      left: 20px;
      background: linear-gradient(135deg, #4facfe, #00f2fe);
      padding: 12px 20px;
      border-radius: 12px;
      color: #fff;
      font-weight: 600;
      text-decoration: none;
      box-shadow: 0 6px 20px rgba(79, 172, 254, 0.4);
      transition: all 0.3s ease;
      z-index: 1000;
      border: none;
      cursor: pointer;
      font-size: 14px;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .back-home:hover {
      transform: translateY(-3px);
      box-shadow: 0 8px 25px rgba(79, 172, 254, 0.6);
      background: linear-gradient(135deg, #3d8bfe, #00d4fe);
    }
    .back-home:active {
      transform: translateY(-1px);
    }

    /* 顶部控制栏 - 优化样式 */
    .top-bar { 
      display: flex; 
      justify-content: center; 
      gap: 20px; 
      margin: 20px 0 40px 0;
      align-items: center;
      flex-wrap: wrap;
    }
    
    .top-bar button, .top-bar a {
      background: linear-gradient(135deg, #667eea, #764ba2);
      color: #fff;
      padding: 12px 24px;
      border: none;
      border-radius: 12px;
      cursor: pointer;
      font-weight: 600;
      text-decoration: none;
      transition: all 0.3s ease;
      box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
      font-size: 14px;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    
    .top-bar .upload-btn { 
      background: linear-gradient(135deg, #00c9a7, #00a085);
      box-shadow: 0 6px 20px rgba(0, 201, 167, 0.4);
    }
    
    .top-bar button:hover, .top-bar a:hover { 
      transform: translateY(-3px);
      box-shadow: 0 8px 25px rgba(102, 126, 234, 0.6);
      opacity: 0.95;
    }
    
    .top-bar .upload-btn:hover {
      box-shadow: 0 8px 25px rgba(0, 201, 167, 0.6);
    }

    /* 搜索栏 - 统一到all_files.php样式 */
    .search-bar { 
      max-width: 600px; 
      margin: 30px auto; 
      display: flex; 
      gap: 15px; 
      flex-wrap: wrap;
      padding: 20px;
      background: var(--card-bg);
      border-radius: 16px;
      box-shadow: 0 4px 12px var(--shadow-light);
      border: 1px solid var(--border-color);
    }
    
    .search-bar input, .search-bar select { 
      padding: 12px 16px; 
      flex: 1; 
      border-radius: 8px; 
      border: 1px solid var(--input-border);
      background: var(--input-bg);
      color: var(--text-primary);
      font-size: 14px;
      transition: all 0.2s ease;
      min-width: 150px;
    }
    
    .search-bar input:focus, .search-bar select:focus {
      outline: none;
      border-color: var(--accent-color);
      box-shadow: 0 0 0 3px rgba(79, 172, 254, 0.1);
    }
    
    .search-bar button { 
      padding: 12px 20px; 
      border: none; 
      background: linear-gradient(135deg, #4facfe, #00f2fe); 
      color: #fff; 
      border-radius: 8px; 
      font-weight: 600; 
      cursor: pointer;
      transition: all 0.3s ease;
      box-shadow: 0 4px 10px var(--shadow-color);
    }
    
    .search-bar button:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 15px var(--shadow-color);
    }

    /* 区域标题 - 统一到all_files.php样式 */
    .section-title { 
      margin: 40px 0 20px; 
      font-size: 22px; 
      color: var(--text-primary); 
      display: flex; 
      justify-content: space-between; 
      align-items: center;
      padding: 15px 20px;
      background: var(--card-bg);
      border-radius: 16px;
      box-shadow: 0 4px 12px var(--shadow-light);
      border: 1px solid var(--border-color);
    }
    
    /* 文件网格 - 统一到all_files.php样式 */
    .file-grid { 
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
      gap: 20px; 
      margin-bottom: 40px;
    }
    
    /* 文件项 - 统一到all_files.php样式 */
    .file-item { 
      background: var(--card-bg); 
      padding: 20px; 
      border-radius: 16px; 
      box-shadow: 0 6px 12px var(--shadow-light); 
      text-align: center; 
      position: relative; 
      border: 1px solid var(--border-color);
      transition: all 0.3s ease;
      min-height: 200px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }
    
    .file-item:hover {
      transform: translateY(-4px);
      box-shadow: 0 8px 18px var(--shadow-color);
    }
    
    .file-item img { 
      width: 100%;
      height: 140px; 
      object-fit: cover; 
      border-radius: 12px; 
      cursor: pointer;
      margin-bottom: 10px;
    }
    
    .file-name { 
      margin-top: 10px; 
      font-size: 16px; 
      word-break: break-word; 
      color: var(--accent-color);
      font-weight: 600;
      margin-bottom: 8px;
      overflow: hidden;
      white-space: nowrap;
      text-overflow: ellipsis;
    }
    
    .upload-time { 
      font-size: 13px; 
      color: var(--text-secondary); 
      margin-top: 6px;
      margin-bottom: 4px;
    }
    
    .delete-btn { 
      position: absolute; 
      top: 10px; 
      right: 10px; 
      background: linear-gradient(135deg, #dc3545, #c82333);
      color: #fff; 
      border: none; 
      border-radius: 8px; 
      padding: 6px 10px; 
      font-size: 12px; 
      cursor: pointer;
      transition: all 0.2s ease;
    }
    
    .delete-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(220, 53, 69, 0.4);
    }
    
    .toggle-btn { 
      background: linear-gradient(135deg, #007bff, #0056b3);
      color: white; 
      padding: 8px 16px; 
      font-size: 14px; 
      border: none; 
      border-radius: 8px; 
      cursor: pointer;
      transition: all 0.2s ease;
      box-shadow: 0 4px 10px rgba(0, 123, 255, 0.3);
    }
    
    .toggle-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 15px rgba(0, 123, 255, 0.4);
    }
    
    .hidden-file { display: none; }
    
    .back-link { 
      display: block; 
      text-align: center; 
      margin-top: 20px; 
      color: var(--accent-color); 
      text-decoration: none;
      font-weight: 500;
    }
    
    /* 文件类型徽章 - 统一到all_files.php样式 */
    .file-type-badge {
        display: inline-block;
        background: var(--accent-light);
        color: var(--accent-color);
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 600;
        margin-bottom: 8px;
        border: 1px solid var(--accent-color);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    /* 图片预览弹窗 - 保持原有样式 */
    #imgModal { 
      display: none; 
      position: fixed; 
      z-index: 99; 
      top: 0; 
      left: 0; 
      width: 100vw; 
      height: 100vh; 
      background: rgba(0,0,0,0.85); 
      justify-content: center; 
      align-items: center; 
    }
    
    #imgModal img { 
      max-width: 90%; 
      max-height: 90%; 
      border: 5px solid #fff; 
      border-radius: 10px; 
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
    
    .file-item.selected {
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
        background: linear-gradient(135deg, #f39c12, #e67e22);
    }
    
    .copy-btn {
        background: linear-gradient(135deg, #9b59b6, #8e44ad);
    }
    
    .delete-btn-bulk {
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
        background: var(--bg-secondary);
        color: var(--text-primary);
    }
    
    .modal-confirm {
        background: var(--gradient-secondary);
        color: var(--text-primary);
    }
    
    .modal-confirm:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 15px var(--shadow-color);
    }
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
    
    /* 深色模式样式增强 - 统一到all_files.php样式 */
    [data-theme="dark"] body {
      background: linear-gradient(135deg, #1a1a1a, #2a2a2a);
    }
    
    [data-theme="dark"] .back-home {
      background: linear-gradient(135deg, #667eea, #764ba2);
      box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
    }
    
    [data-theme="dark"] .back-home:hover {
      background: linear-gradient(135deg, #5a6fd8, #6a4190);
      box-shadow: 0 8px 25px rgba(102, 126, 234, 0.8);
    }
    
    [data-theme="dark"] .file-item {
      background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
      border: 2px solid #404040;
      box-shadow: 0 6px 12px rgba(0, 0, 0, 0.5),
                  0 0 0 1px rgba(255, 255, 255, 0.1);
    }
    
    [data-theme="dark"] .file-item:hover {
      background: linear-gradient(135deg, #323232, #262626);
      border-color: #555;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.7),
                  0 0 0 1px rgba(255, 255, 255, 0.15);
    }
    
    [data-theme="dark"] .file-name {
      color: var(--text-primary);
    }
    
    [data-theme="dark"] .upload-time {
      color: #b0b0b0;
    }
    
    [data-theme="dark"] .section-title {
      color: var(--text-primary);
      background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
      border: 2px solid #404040;
    }
    
    [data-theme="dark"] .search-bar {
      background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
      border: 2px solid #404040;
    }
    
    [data-theme="dark"] .search-bar input,
    [data-theme="dark"] .search-bar select {
      background: #1a1a1a;
      border: 2px solid #404040;
      color: var(--text-primary);
    }
    
    [data-theme="dark"] .search-bar input:focus,
    [data-theme="dark"] .search-bar select:focus {
      border-color: #6fcbff;
      box-shadow: 0 0 0 2px rgba(111, 203, 255, 0.2);
    }
    
    [data-theme="dark"] .file-type-badge {
        background: rgba(138, 180, 248, 0.1);
        color: #8ab4f8;
        border-color: #8ab4f8;
    }
    
    [data-theme="dark"] .bulk-actions-toolbar {
        background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
        border: 2px solid #404040;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.8),
                    0 0 0 1px rgba(255, 255, 255, 0.1);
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

    /* 响应式设计 - 统一到all_files.php样式 */
    @media (max-width: 1200px) {
        .file-grid {
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
        }
    }

    @media (max-width: 768px) {
        body {
            padding: 20px;
        }
        
        .file-grid {
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 15px;
        }
        
        .file-item {
            padding: 15px;
            min-height: 180px;
        }
        
        .file-item img {
            height: 120px;
        }
        
        .file-name {
            font-size: 14px;
        }
        
        .upload-time {
            font-size: 12px;
        }
        
        .top-bar button, .top-bar a {
            padding: 8px 12px;
            font-size: 12px;
        }
        
        .search-bar {
            padding: 15px;
            gap: 10px;
        }
        
        .search-bar input, .search-bar select {
            min-width: 120px;
        }
        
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
        body {
            padding: 15px;
        }
        
        .file-grid {
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 10px;
        }
        
        .file-item {
            padding: 10px;
            min-height: 160px;
        }
        
        .file-item img {
            height: 100px;
        }
        
        .file-name {
            font-size: 12px;
        }
        
        .upload-time {
            font-size: 11px;
        }
        
        .top-bar button, .top-bar a {
            padding: 6px 10px;
            font-size: 11px;
        }
        
        .search-bar {
            padding: 10px;
            gap: 8px;
        }
        
        .search-bar input, .search-bar select {
            min-width: 100px;
        }
        
        .toolbar-btn span:last-child {
            display: none;
        }
        
        .toolbar-btn {
            padding: 8px 12px;
        }
    }

    /* 上传弹窗 */
    #uploadModal {
      display:none; position:fixed; top:50%; left:50%;
      transform:translate(-50%,-50%);
      background: var(--card-bg); 
      padding:30px; 
      border-radius:12px;
      box-shadow:0 8px 24px var(--shadow-color); 
      z-index:100;
      width:90%; 
      max-width:500px;
      border: 1px solid var(--border-color);
    }
    #uploadModal h3 { 
      margin-top:0; 
      color: var(--text-primary);
    }
    #uploadModal input[type="file"], #uploadModal select {
      width:100%; 
      padding:8px; 
      margin-top:10px;
      border:1px solid var(--input-border); 
      border-radius:8px;
      background: var(--input-bg);
      color: var(--text-primary);
    }
    #uploadModal .modal-actions {
      text-align:right; margin-top:20px;
    }
    #uploadModal .modal-actions button {
      margin-left:10px; 
      padding:8px 14px; 
      border:none;
      border-radius:8px; 
      cursor:pointer; 
      font-weight:bold;
    }
    #uploadModal .modal-close { 
      background: var(--bg-secondary); 
      color: var(--text-primary);
    }
    #uploadModal .modal-upload { 
      background: var(--gradient-primary); 
      color: var(--button-text);
    }

    /* 深色模式样式增强 */
    [data-theme="dark"] body {
      background: linear-gradient(135deg, #1a1a1a, #2a2a2a);
    }
    
    [data-theme="dark"] .file-item {
      background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
      border: 2px solid #404040;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.5),
                  0 0 0 1px rgba(255, 255, 255, 0.1);
    }
    
    [data-theme="dark"] .file-item:hover {
      background: linear-gradient(135deg, #323232, #262626);
      border-color: #555;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.7),
                  0 0 0 1px rgba(255, 255, 255, 0.15);
    }
    
    [data-theme="dark"] .file-name {
      color: var(--text-primary);
    }
    
    [data-theme="dark"] .upload-time {
      color: #b0b0b0;
    }
    
    [data-theme="dark"] .section-title {
      color: var(--text-primary);
    }
    
    [data-theme="dark"] #uploadModal {
      background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
      border: 2px solid #404040;
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.7),
                  0 0 0 1px rgba(255, 255, 255, 0.1);
    }
    
    [data-theme="dark"] #uploadModal h3 {
      color: var(--text-primary);
    }
    
    [data-theme="dark"] #uploadModal input[type="file"],
    [data-theme="dark"] #uploadModal select {
      background: #1a1a1a;
      border: 2px solid #404040;
      color: var(--text-primary);
    }
    
    [data-theme="dark"] #uploadModal input[type="file"]:focus,
    [data-theme="dark"] #uploadModal select:focus {
      border-color: #6fcbff;
      box-shadow: 0 0 0 2px rgba(111, 203, 255, 0.2);
    }
    
    [data-theme="dark"] .modal-close {
      background: #404040;
      color: var(--text-primary);
    }
    
    [data-theme="dark"] .modal-upload {
      color: var(--text-primary);
      text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
    }
    
    /* 移动文件对话框样式 */
    .modal {
      display: none;
      position: fixed;
      z-index: 1000;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0, 0, 0, 0.5);
      justify-content: center;
      align-items: center;
    }
    
    .modal-content {
      background: var(--card-bg);
      padding: 30px;
      border-radius: 12px;
      width: 320px;
      border: 1px solid var(--border-color);
      box-shadow: 0 8px 24px var(--shadow-color);
    }
    
    .modal-content h3 {
      margin-top: 0;
      color: var(--text-primary);
    }
    
    .folder-selection {
      margin: 20px 0;
    }
    
    .folder-selection label {
      display: block;
      margin-bottom: 8px;
      color: var(--text-primary);
      font-weight: 500;
    }
    
    .folder-selection select {
      width: 100%;
      padding: 10px;
      border: 1px solid var(--input-border);
      border-radius: 8px;
      background: var(--input-bg);
      color: var(--text-primary);
      font-size: 14px;
    }
    
    .modal-actions {
      text-align: right;
      margin-top: 20px;
    }
    
    .modal-actions button {
      margin-left: 10px;
      padding: 8px 16px;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-weight: bold;
      font-size: 14px;
    }
    
    .modal-close {
      background: var(--bg-secondary);
      color: var(--text-primary);
    }
    
    .modal-confirm {
      background: linear-gradient(135deg, #f39c12, #e67e22);
      color: var(--text-primary);
    }
    
    /* 深色模式下的移动对话框 */
    [data-theme="dark"] .modal-content {
      background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
      border: 2px solid #404040;
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.7),
                  0 0 0 1px rgba(255, 255, 255, 0.1);
    }
    
    [data-theme="dark"] .folder-selection select {
      background: #1a1a1a;
      border: 2px solid #404040;
      color: var(--text-primary);
    }
    
    [data-theme="dark"] .folder-selection select:focus {
      border-color: #f39c12;
      box-shadow: 0 0 0 2px rgba(243, 156, 18, 0.2);
    }
  </style>
  <link rel="stylesheet" href="bulk_move_copy.css">
</head>
<body data-theme="<?php echo $current_theme; ?>" class="<?php echo $manage_mode ? 'manage-mode' : ''; ?>">



        <a href="<?php 
            switch ($_SESSION['user']['role']) {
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
        ?>" class="back-home">⬅ 返回仪表板</a>

<h1>📂 文件管理</h1>

<div class="top-bar">
  <button class="upload-btn" onclick="openUploadModal()">📤 上传文件</button>
  <a href="view_files.php?<?= $manage_mode ? '' : 'manage=1' ?>">
    <?= $manage_mode ? '🔙 退出管理' : '🗂️ 管理文件' ?>
  </a>
</div>

<form method="get" class="search-bar">
  <input type="text" name="search" placeholder="🔍 输入文件名" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
  <select name="ext">
    <option value="">所有类型</option>
    <?php foreach (['pdf'=>'PDF','doc'=>'DOC','jpg'=>'JPG','png'=>'PNG','txt'=>'TXT'] as $val=>$lbl): ?>
      <option value="<?= $val ?>" <?= $filter_ext===$val?'selected':'' ?>><?= $lbl ?></option>
    <?php endforeach; ?>
  </select>
  <?php if ($manage_mode): ?>
    <input type="hidden" name="manage" value="1">
  <?php endif; ?>
  <button>🔍 搜索</button>
</form>

<?php
function show_files($res, $image_exts, $allow_del, $sec_id){
    echo '<div class="file-grid" id="'.$sec_id.'">';
    $c=0;
    while($r=$res->fetch_assoc()){
        $fp=htmlspecialchars($r['filepath']);
        $fn=htmlspecialchars($r['filename']);
        $id=$r['id'];
        $ut=date("Y-m-d H:i",strtotime($r['uploaded_at']));
        $ext=strtolower(pathinfo($fn,PATHINFO_EXTENSION));
    // 默认仅显示前 7 个，多余文件默认隐藏
    $cls = $c >= 7 ? 'file-item file-card hidden-file' : 'file-item file-card';
        echo "<div class='$cls' data-file-id='$id'>";
        
        // 在管理模式下添加复选框
        if($allow_del){
          echo "<input type='checkbox' class='file-checkbox' data-file-id='$id'>";
          echo "<button class='delete-btn' onclick='deleteFile($id)'>🗑</button>";
        }
        
        if(in_array($ext,$image_exts)){
          echo "<img class='file-thumbnail' src='$fp' onclick=\"showImage('$fp')\" alt='$fn'>";
        } else {
          // 根据文件类型显示不同图标
          $icon = '📄'; // 默认图标
          if (in_array($ext, ['pdf', 'doc', 'docx', 'txt', 'rtf'])) {
              $icon = '📄';
          } elseif (in_array($ext, ['mp4', 'avi', 'mov', 'wmv', 'flv'])) {
              $icon = '🎥';
          } elseif (in_array($ext, ['mp3', 'wav', 'flac', 'aac'])) {
              $icon = '🎵';
          } elseif (in_array($ext, ['zip', 'rar', '7z', 'tar', 'gz'])) {
              $icon = '📦';
          } elseif (in_array($ext, ['xls', 'xlsx', 'csv'])) {
              $icon = '📊';
          } elseif (in_array($ext, ['ppt', 'pptx'])) {
              $icon = '📽️';
          }
          echo "<div style='font-size:48px;padding-top:20px;color:var(--accent-color);'>$icon</div>";
        }
        echo "<div class='file-name'>$fn</div>";
        echo "<div class='file-type-badge'>" . strtoupper($ext) . "</div>";
        echo "<div class='upload-time'>上传时间：$ut</div>";
        echo "</div>";
        $c++;
    }
    echo '</div>';
}

echo '<div class="section-title">📁 您上传的文件 <button class="toggle-btn" onclick="toggle(\'my-files\')">收起/展开</button></div>';
if($my_files->num_rows){
    show_files($my_files,$image_exts,$manage_mode,'my-files');
} else {
    echo "<p style='text-align:center;'>暂无文件</p>";
}

echo '<div class="section-title">🔗 与您共享的文件</div>';
if($shared_files->num_rows){
    show_files($shared_files,$image_exts,false,'shared-files');
} else {
    echo "<p style='text-align:center;'>暂无共享文件</p>";
}
?>

<!-- 图片预览 -->
<div id="imgModal" onclick="this.style.display='none'"><img id="modalImg"></div>

<!-- 上传弹窗 -->
<div id="uploadModal">
  <h3>📤 上传文件</h3>
  <form id="uploadForm" enctype="multipart/form-data">
    <input type="file" name="files[]" multiple required>
    <select name="group_id">
      <option value="">普通上传</option>
      <?php foreach($groups as $g): ?>
        <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['group_name']) ?></option>
      <?php endforeach; ?>
  </select>
    <div class="modal-actions">
      <button type="button" class="modal-close" onclick="closeUploadModal()">取消</button>
      <button type="submit" class="modal-upload">上传</button>
    </div>
  </form>
</div>

<!-- 批量操作工具栏 -->
<div id="bulkActionsToolbar" class="bulk-actions-toolbar">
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
                <button class="toolbar-btn move-btn" onclick="bulkActions.showMoveDialog()">
            <span>📁</span>
            <span><?php echo Language::get('move_to'); ?></span>
          </button>
          <button class="toolbar-btn copy-btn" onclick="bulkActions.showCopyDialog()">
            <span>📋</span>
            <span><?php echo Language::get('copy_to'); ?></span>
          </button>
          <button class="toolbar-btn delete-btn-bulk" onclick="bulkActions.deleteSelected()">
            <span>🗑️</span>
            <span><?php echo Language::get('delete_selected'); ?></span>
          </button>
    </div>
  </div>
</div>

<?php
require_once __DIR__ . '/includes/bulk_move_copy_helpers.php';
$bmc_options = render_bulk_target_options($folders, $groups);
$bmc_config = [
    'move_select_id' => 'targetFolder',
    'copy_select_id' => 'targetCopyFolder',
    'target_label_key' => 'target_folder',
    'placeholder_key' => 'please_select_folder',
    'move_suffix_key' => 'files_to_move_suffix',
    'copy_suffix_key' => 'files_to_copy_suffix',
    'move_options_html' => $bmc_options,
    'copy_options_html' => $bmc_options,
];
include __DIR__ . '/includes/bulk_move_copy_modals.php';
?>

<script src="bulk_file_actions.js"></script>
<script>
// 预览图片
function showImage(src){
  let m=document.getElementById('imgModal'),
      i=document.getElementById('modalImg');
  i.src=src; m.style.display='flex';
}

// 删除单个文件
async function deleteFile(fileId) {
    try {
        if (!confirm('确认删除此文件吗？此操作不可恢复！')) {
            return;
        }

        const response = await fetch('delete_file.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'file_id=' + fileId
        });

        const data = await response.json();
        console.log('Delete response:', data); // 添加调试日志

        if (data.success) {
            // 找到并移除文件卡片
            const fileCard = document.querySelector(`[data-file-id="${fileId}"]`);
            if (fileCard) {
                fileCard.style.transition = 'all 0.5s ease';
                fileCard.style.opacity = '0';
                fileCard.style.transform = 'scale(0.8)';
                
                setTimeout(() => {
                    fileCard.remove();
                    // 检查是否还有文件显示
                    const fileGrid = fileCard.closest('.file-grid');
                    if (fileGrid && fileGrid.children.length === 0) {
                        fileGrid.innerHTML = '<p style="text-align:center; color: var(--text-secondary);">暂无文件</p>';
                    }
                }, 500);
            }
            
            // 显示成功消息
            alert('✅ 文件已成功删除');
        } else {
            alert('❌ 删除失败: ' + data.message);
        }
    } catch (error) {
        console.error('Delete error:', error);
        alert('❌ 删除失败: 网络错误或服务器问题');
    }
}

// 展开/收起
function toggle(id) {
    // 获取该区域所有文件项
    var items = document.querySelectorAll('#' + id + ' .file-item');
    // 检查当前是否有隐藏的文件
    var hidden = document.querySelectorAll('#' + id + ' .hidden-file');
    if (hidden.length > 0) {
        // 有隐藏项，移除隐藏类，展示全部
        items.forEach(item => item.classList.remove('hidden-file'));
    } else {
        // 无隐藏项，重新隐藏第8+项
        items.forEach((item, idx) => {
            if (idx >= 7) item.classList.add('hidden-file');
        });
    }
}


// 弹窗打开/关闭
function openUploadModal(){ document.getElementById('uploadModal').style.display='block'; }
function closeUploadModal(){ document.getElementById('uploadModal').style.display='none'; }

// AJAX 提交上传
document.getElementById('uploadForm').addEventListener('submit', async function(e){
  e.preventDefault();
  let form = e.target;
  let fd = new FormData(form);
  let res = await fetch('upload.php', { method:'POST', body: fd });
  if (res.ok) {
    alert('✅ 上传成功');
    closeUploadModal();
    location.reload();
  } else {
    alert('❌ 上传失败');
  }
});

// 上传文件前校验
function validateUpload(){ /* no-op, handled by HTML `required` */ }

const pleaseSelectFilesToDownloadText = '<?php echo addslashes(Language::get('please_select_files_to_download')); ?>';
const pleaseSelectFilesToMoveText = '<?php echo addslashes(Language::get('please_select_files_to_move')); ?>';
const pleaseSelectFilesToCopyText = '<?php echo addslashes(Language::get('please_select_files_to_copy')); ?>';
const pleaseSelectFilesToDeleteText = '<?php echo addslashes(Language::get('please_select_files_to_delete')); ?>';
const pleaseSelectTargetFolderText = '<?php echo addslashes(Language::get('please_select_target_folder')); ?>';
const confirmMoveFilesCountText = '<?php echo addslashes(Language::get('confirm_move_files_count')); ?>';
const confirmCopyFilesCountText = '<?php echo addslashes(Language::get('confirm_copy_files_count')); ?>';
const confirmDeleteSelectedFilesText = '<?php echo addslashes(Language::get('confirm_delete_selected_files')); ?>';
const moveSuccessText = '<?php echo addslashes(Language::get('move_success')); ?>';
const copySuccessToTargetText = '<?php echo addslashes(Language::get('copy_success_to_target')); ?>';
const moveFailedText = '<?php echo addslashes(Language::get('move_failed')); ?>';
const copyFailedText = '<?php echo addslashes(Language::get('copy_failed')); ?>';
const downloadStartedText = '<?php echo addslashes(Language::get('download_started')); ?>';
const downloadMultipleFilesConfirmText = '<?php echo addslashes(Language::get('download_multiple_files_confirm')); ?>';
const downloadMultipleFilesText = '<?php echo addslashes(Language::get('download_multiple_files')); ?>';
const downloadFailedText = '<?php echo addslashes(Language::get('download_failed')); ?>';
const deleteSuccessText = '<?php echo addslashes(Language::get('delete_success')); ?>';
const deleteFailedText = '<?php echo addslashes(Language::get('delete_failed')); ?>';
const folderTypeText = '<?php echo addslashes(Language::get('folder')); ?>';
const groupTypeText = '<?php echo addslashes(Language::get('groups')); ?>';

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
        if (<?php echo $manage_mode ? 'true' : 'false' ?>) {
            document.addEventListener('click', (e) => {
                const fileItem = e.target.closest('.file-item');
                if (fileItem && !e.target.matches('a, button, input, .action-btn, .delete-btn')) {
                    const checkbox = fileItem.querySelector('.file-checkbox');
                    if (checkbox) {
                        checkbox.checked = !checkbox.checked;
                        this.handleCheckboxChange(checkbox);
                    }
                }
            });
        }
    },
    
    handleCheckboxChange(checkbox) {
        const fileId = checkbox.dataset.fileId;
        const fileItem = checkbox.closest('.file-item');
        
        if (checkbox.checked) {
            this.selectedFiles.add(fileId);
            fileItem?.classList.add('selected');
        } else {
            this.selectedFiles.delete(fileId);
            fileItem?.classList.remove('selected');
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
    },
    
    updateToolbarVisibility() {
        const toolbar = document.getElementById('bulkActionsToolbar');
        if (toolbar) {
            toolbar.classList.toggle('visible', this.selectedFiles.size > 0);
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
    
    showMoveDialog() {
        if (this.selectedFiles.size === 0) {
            alert(pleaseSelectFilesToMoveText);
            return;
        }
        BulkFileActions.prepareMoveCopyDialog(this.selectedFiles.size, {
            moveCountId: 'moveFileCount',
            selectedFiles: this.selectedFiles,
            moveSelectId: 'targetFolder',
            listIds: ['selectedFilesList', 'selectedCopyFilesList']
        });
        BulkFileActions.openModal('moveFilesModal');
    },
    
    closeMoveDialog() {
        BulkFileActions.closeModal('moveFilesModal');
    },
    
    showCopyDialog() {
        if (this.selectedFiles.size === 0) {
            alert(pleaseSelectFilesToCopyText);
            return;
        }
        BulkFileActions.prepareMoveCopyDialog(this.selectedFiles.size, {
            copyCountId: 'copyFileCount',
            selectedFiles: this.selectedFiles,
            copySelectId: 'targetCopyFolder',
            listIds: ['selectedFilesList', 'selectedCopyFilesList']
        });
        BulkFileActions.openModal('copyFilesModal');
    },
    
    closeCopyDialog() {
        BulkFileActions.closeModal('copyFilesModal');
    },
    
    async moveSelectedFiles() {
        const targetFolder = document.getElementById('targetFolder').value;
        
        if (!targetFolder) {
            alert(pleaseSelectTargetFolderText);
            return;
        }
        
        if (!confirm(confirmMoveFilesCountText.replace('{count}', this.selectedFiles.size))) {
            return;
        }
        
        try {
            // 准备移动数据，所有文件都来自 files 表
            const moveData = [];
            this.selectedFiles.forEach(fileId => {
                moveData.push({ 
                    fileId: fileId, 
                    source: 'files'
                });
            });
            
            const response = await fetch('move_files.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    files: moveData,
                    target_folder_id: targetFolder
                })
            });
            
            const data = await response.json();
            
                         if (data.success) {
                     alert(moveSuccessText.replace('{count}', data.moved_count));
                     
                     // 关闭对话框
                     this.closeMoveDialog();
                     
                     // 清除选择
                     this.clearSelection();
                     
                     // 从页面中移除已移动的文件项
                     this.removeMovedFiles();
                     
                 } else {
                throw new Error(data.error || moveFailedText);
            }
            
        } catch (error) {
            console.error('Move error:', error);
            alert(moveFailedText + ': ' + error.message);
        }
    },
    
    async copySelectedFiles() {
        const targetFolder = document.getElementById('targetCopyFolder').value;
        
        if (!targetFolder) {
            alert(pleaseSelectTargetFolderText);
            return;
        }
        
        if (!confirm(confirmCopyFilesCountText.replace('{count}', this.selectedFiles.size))) {
            return;
        }
        
        try {
            const response = await fetch('copy_files.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    file_ids: Array.from(this.selectedFiles),
                    target_folder_id: targetFolder
                })
            });
            
            const data = await response.json();
            
                         if (data.success) {
                 const targetType = data.target_type === 'folder' ? folderTypeText : groupTypeText;
                 alert(copySuccessToTargetText
                     .replace('{count}', data.copied_count)
                     .replace('{type}', targetType)
                     .replace('{name}', data.target_name));
                 
                 // 关闭对话框
                 this.closeCopyDialog();
                 
                 // 清除选择（复制后文件保留在当前页面）
                 this.clearSelection();
                 
                 // 显示成功提示（可选：添加视觉反馈）
                 this.showCopySuccessFeedback();
                 
             } else {
                throw new Error(data.error || copyFailedText);
            }
            
        } catch (error) {
            console.error('Copy error:', error);
            alert(copyFailedText + ': ' + error.message);
        }
    },
    
    async downloadSelected() {
        if (this.selectedFiles.size === 0) {
            alert(pleaseSelectFilesToDownloadText);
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
                    
                    alert(downloadStartedText);
                } else {
                    // 多个文件逐个下载
                    if (confirm(downloadMultipleFilesConfirmText.replace('{count}', data.files.length))) {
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
                        
                        alert(downloadMultipleFilesText.replace('{count}', data.files.length));
                    }
                }
                
                // 清除选择
                setTimeout(() => {
                    this.clearSelection();
                }, 1000);
                
            } else {
                throw new Error(data.error || downloadFailedText);
            }
            
        } catch (error) {
            console.error('Download error:', error);
            alert(downloadFailedText + ': ' + error.message);
        }
    },
    
         async deleteSelected() {
         if (this.selectedFiles.size === 0) {
             alert(pleaseSelectFilesToDeleteText);
             return;
         }
         
         if (!confirm(confirmDeleteSelectedFilesText.replace('{count}', this.selectedFiles.size))) {
             return;
         }
         
         try {
             const response = await fetch('bulk_delete_user_files.php', {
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
                 alert(deleteSuccessText.replace('{count}', data.deleted_count));
                 
                 // 清除选择并刷新页面
                 this.clearSelection();
                 location.reload();
                 
             } else {
                 throw new Error(data.error || deleteFailedText);
             }
             
         } catch (error) {
             console.error('Delete error:', error);
             alert(deleteFailedText + ': ' + error.message);
         }
     },
     
     // 从页面中移除已移动的文件
     removeMovedFiles() {
         // 获取所有已选择的文件ID
         const selectedFileIds = Array.from(this.selectedFiles);
         
         // 遍历所有文件项，移除已移动的文件
         selectedFileIds.forEach(fileId => {
             const fileItem = document.querySelector(`[data-file-id="${fileId}"]`);
             if (fileItem) {
                 // 添加淡出动画
                 fileItem.style.transition = 'all 0.5s ease';
                 fileItem.style.opacity = '0';
                 fileItem.style.transform = 'scale(0.8)';
                 
                 // 动画完成后移除元素
                 setTimeout(() => {
                     fileItem.remove();
                     
                     // 检查是否还有文件显示
                     this.checkEmptyState();
                 }, 500);
             }
         });
         
         // 清空选择集合
         this.selectedFiles.clear();
         
         // 更新工具栏
         this.updateToolbar();
     },
     
     // 检查空状态
     checkEmptyState() {
         const myFilesSection = document.getElementById('my-files');
         const sharedFilesSection = document.getElementById('shared-files');
         
         // 检查"我的文件"部分
         if (myFilesSection && myFilesSection.children.length === 0) {
             myFilesSection.innerHTML = '<p style="text-align:center; color: var(--text-secondary);">暂无文件</p>';
         }
         
         // 检查"共享文件"部分
         if (sharedFilesSection && sharedFilesSection.children.length === 0) {
             sharedFilesSection.innerHTML = '<p style="text-align:center; color: var(--text-secondary);">暂无共享文件</p>';
         }
     },
     
     // 显示复制成功反馈
     showCopySuccessFeedback() {
         // 为所有文件项添加短暂的绿色边框效果
         const selectedFileIds = Array.from(this.selectedFiles);
         
         selectedFileIds.forEach(fileId => {
             const fileItem = document.querySelector(`[data-file-id="${fileId}"]`);
             if (fileItem) {
                 // 添加成功状态的样式
                 fileItem.style.transition = 'all 0.3s ease';
                 fileItem.style.border = '2px solid #00c9a7';
                 fileItem.style.boxShadow = '0 0 15px rgba(0, 201, 167, 0.3)';
                 
                 // 3秒后恢复原样
                 setTimeout(() => {
                     fileItem.style.border = '';
                     fileItem.style.boxShadow = '';
                 }, 3000);
             }
         });
     },
     
     updateSelectedFilesList() {
         BulkFileActions.fillSelectedFilesLists(this.selectedFiles, ['selectedFilesList', 'selectedCopyFilesList']);
     }
};

// 页面加载完成后初始化批量操作功能
document.addEventListener('DOMContentLoaded', function() {
    // 仅在管理模式下初始化批量操作功能
    if (<?php echo $manage_mode ? 'true' : 'false' ?>) {
        bulkActions.init();
    }
});
</script>
<script src="theme_switcher.js"></script>

</body>
</html>
