<?php
session_start();
include 'db.php';
include_once 'languages.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// 获取当前主题设置
$current_theme = "light"; // 默认主题
$res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'theme_mode'");
if ($res && $row = $res->fetch_assoc()) {
    $current_theme = $row['setting_value'];
}

// 根据角色设置正确的仪表板链接
$user_role = $_SESSION['user']['role'];
switch ($user_role) {
    case 'admin':
        $dashboardLink = 'admin_dashboard.php';
        break;
    case 'teacher':
        $dashboardLink = 'teacher_dashboard.php';
        break;
    case 'principal':
        $dashboardLink = 'principal_dashboard.php';
        break;
    default:
        $dashboardLink = 'dashboard.php';
        break;
}

$sql = "
    SELECT f.id, f.filename, f.filepath, f.uploaded_at, f.uploader,
           u.username AS uploader_name
    FROM files AS f 
    LEFT JOIN users AS u ON f.uploader = u.id 
    WHERE f.folder_id IS NULL AND f.group_id IS NULL  -- 只显示未被移动到文件夹或群组的文件
    ORDER BY f.uploaded_at DESC
";

$result = $conn->query($sql);

if (!$result) {
    die("查询失败: " . $conn->error);
}

// 添加调试信息
$total_files = $result->num_rows;
error_log("找到文件总数: " . $total_files);

$imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];

// 查询群组列表（供移动/复制选择）
$groups = [];
$gstmt = $conn->prepare("
  SELECT DISTINCT g.id, g.group_name
  FROM `groups` g
  WHERE g.creator_id = ? 
     OR EXISTS (
         SELECT 1 FROM group_members gm 
         WHERE gm.group_id = g.id AND gm.user_id = ?
     )
  ORDER BY g.group_name ASC
");
$gstmt->bind_param("ii", $_SESSION['user']['id'], $_SESSION['user']['id']);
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
$fstmt->bind_param("i", $_SESSION['user']['id']);
$fstmt->execute();
$fres = $fstmt->get_result();
while ($f = $fres->fetch_assoc()) {
    $folders[] = $f;
}

// PHP 版本的格式化文件大小函数
function formatFileSizePHP($bytes) {
    if ($bytes === 0 || $bytes === null) return '0 Bytes';
    if ($bytes < 0) return '未知大小';
    
    $k = 1024;
    $sizes = ['Bytes', 'KB', 'MB', 'GB'];
    $i = floor(log($bytes) / log($k));
    
    if ($i >= count($sizes)) {
        $i = count($sizes) - 1;
    }
    
    return round($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
}
?>
<!DOCTYPE html>
<html lang="<?php echo Language::getCurrentLang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📄 <?php echo Language::get('all_files'); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet">
    <link href="theme.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: var(--bg-gradient-primary);
            padding: 40px;
            color: var(--text-primary);
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .top-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .help-btn {
            background: linear-gradient(135deg, #9b59b6, #8e44ad);
            color: white;
            padding: 10px 12px;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 4px 15px rgba(155, 89, 182, 0.4);
        }

        .help-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 8px 20px rgba(155, 89, 182, 0.6);
            border-color: rgba(255, 255, 255, 0.5);
        }

        /* 浅色模式下帮助按钮增强 */
        [data-theme="light"] .help-btn {
            border: 2px solid rgba(155, 89, 182, 0.3);
            box-shadow: 0 4px 15px rgba(155, 89, 182, 0.4), 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        [data-theme="light"] .help-btn:hover {
            box-shadow: 0 8px 20px rgba(155, 89, 182, 0.6), 0 4px 12px rgba(0, 0, 0, 0.15);
            border-color: rgba(155, 89, 182, 0.5);
        }

        .btn, .search-input {
            font-size: 14px;
            padding: 10px 16px;
            border-radius: 8px;
            transition: 0.2s;
        }

        .btn {
            background: var(--bg-gradient-secondary);
            color: var(--button-text);
            border: none;
            cursor: pointer;
            text-decoration: none;
            box-shadow: 0 4px 10px var(--shadow-color);
            margin-left: 8px;
            font-weight: 500;
            position: relative;
            overflow: hidden;
        }

        /* 管理文件和返回仪表板按钮使用淡蓝色背景 */
        .btn-manage, .btn-dashboard {
            background: linear-gradient(135deg, #87CEEB, #5F9EA0) !important;
            color: #2c3e50 !important;
            border: 1px solid rgba(135, 206, 235, 0.3);
        }

        .btn-manage:hover, .btn-dashboard:hover {
            background: linear-gradient(135deg, #5F9EA0, #4682B4) !important;
            color: #ffffff !important;
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(135, 206, 235, 0.4);
        }

        /* 上传按钮使用绿色背景 */
        .btn-upload {
            background: linear-gradient(135deg, #4CAF50, #45a049) !important;
            color: #ffffff !important;
            border: 1px solid rgba(76, 175, 80, 0.3);
        }

        .btn-upload:hover {
            background: linear-gradient(135deg, #45a049, #3d8b40) !important;
            color: #ffffff !important;
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(76, 175, 80, 0.4);
        }

        /* 浅色模式下淡蓝色按钮增强 */
        [data-theme="light"] .btn-manage, [data-theme="light"] .btn-dashboard {
            background: linear-gradient(135deg, #87CEEB, #5F9EA0) !important;
            color: #2c3e50 !important;
            border: 2px solid rgba(135, 206, 235, 0.4);
            box-shadow: 0 4px 15px rgba(135, 206, 235, 0.3);
            text-shadow: 0 1px 2px rgba(255, 255, 255, 0.8);
        }

        [data-theme="light"] .btn-manage:hover, [data-theme="light"] .btn-dashboard:hover {
            background: linear-gradient(135deg, #5F9EA0, #4682B4) !important;
            color: #ffffff !important;
            border-color: rgba(135, 206, 235, 0.6);
            box-shadow: 0 6px 20px rgba(135, 206, 235, 0.5);
        }

        /* 浅色模式下上传按钮增强 */
        [data-theme="light"] .btn-upload {
            background: linear-gradient(135deg, #4CAF50, #45a049) !important;
            color: #ffffff !important;
            border: 2px solid rgba(76, 175, 80, 0.4);
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
        }

        [data-theme="light"] .btn-upload:hover {
            background: linear-gradient(135deg, #45a049, #3d8b40) !important;
            color: #ffffff !important;
            border-color: rgba(76, 175, 80, 0.6);
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.5);
        }

        .btn:hover {
            opacity: 0.9;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px var(--shadow-color);
        }

        .btn:active {
            transform: translateY(0);
        }

        /* 为浅色模式添加按钮边框和阴影增强 */
        [data-theme="light"] .btn {
            border: 1px solid rgba(0, 0, 0, 0.1);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            text-shadow: 0 1px 2px rgba(255, 255, 255, 0.8);
        }

        [data-theme="light"] .btn:hover {
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.2);
            border-color: rgba(0, 0, 0, 0.2);
        }

        .search-input {
            border: 1px solid var(--input-border);
            width: 240px;
            background: var(--input-bg);
            color: var(--text-primary);
        }

        /* 浅色模式下搜索框增强 */
        [data-theme="light"] .search-input {
            border: 2px solid rgba(0, 0, 0, 0.1);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        [data-theme="light"] .search-input:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(79, 172, 254, 0.2);
        }

        h2 {
            text-align: center;
            margin-bottom: 20px;
            color: var(--text-primary);
        }

        /* 文件统计和筛选栏样式 */
        .stats-filter-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 20px;
            background: var(--card-bg);
            border-radius: 16px;
            box-shadow: 0 4px 12px var(--shadow-light);
            border: 1px solid var(--border-color);
            flex-wrap: wrap;
            gap: 20px;
        }

        /* 浅色模式下统计筛选栏增强 */
        [data-theme="light"] .stats-filter-bar {
            background: linear-gradient(135deg, #ffffff, #f8f9fa);
            border: 2px solid rgba(0, 0, 0, 0.08);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .file-stats {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            background: var(--bg-secondary);
            border-radius: 8px;
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .stat-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px var(--shadow-color);
        }

        /* 浅色模式下统计卡片增强 */
        [data-theme="light"] .stat-item {
            border: 2px solid rgba(0, 0, 0, 0.08);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            background: linear-gradient(135deg, #ffffff, #f8f9fa);
        }

        [data-theme="light"] .stat-item:hover {
            border-color: rgba(0, 0, 0, 0.15);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
            background: linear-gradient(135deg, #ffffff, #e9ecef);
        }

        .stat-icon {
            font-size: 18px;
        }

        .stat-label {
            font-size: 14px;
            color: var(--text-secondary);
            font-weight: 500;
        }

        .stat-value {
            font-size: 16px;
            color: var(--accent-color);
            font-weight: 600;
        }

        .filter-controls {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .filter-select {
            padding: 10px 16px;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            background: var(--input-bg);
            color: var(--text-primary);
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            min-width: 150px;
        }

        .filter-select:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(79, 172, 254, 0.1);
        }

        .filter-select:hover {
            border-color: var(--accent-color);
            transform: translateY(-1px);
        }

        /* 浅色模式下筛选器增强 */
        [data-theme="light"] .filter-select {
            border: 2px solid rgba(0, 0, 0, 0.1);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            background: linear-gradient(135deg, #ffffff, #f8f9fa);
        }

        [data-theme="light"] .filter-select:hover {
            border-color: var(--accent-color);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
            background: linear-gradient(135deg, #ffffff, #e9ecef);
        }

        [data-theme="light"] .filter-select:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(79, 172, 254, 0.2), 0 4px 12px rgba(0, 0, 0, 0.12);
        }

        /* 加载状态指示器样式 */
        .loading-indicator {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-secondary);
        }

        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 4px solid var(--border-color);
            border-top: 4px solid var(--accent-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .loading-indicator p {
            font-size: 16px;
            color: var(--text-secondary);
            margin: 0;
        }

        .files-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 20px;
        }

        .file-card {
            background: var(--card-bg);
            padding: 20px;
            border-radius: 16px;
            box-shadow: 0 6px 12px var(--shadow-light);
            cursor: pointer;
            transition: 0.3s;
            position: relative;
            text-align: center;
            min-height: 200px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            border: 1px solid var(--border-color);
        }

        .file-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 18px var(--shadow-color);
        }

        /* 浅色模式下文件卡片增强 */
        [data-theme="light"] .file-card {
            background: linear-gradient(135deg, #ffffff, #f8f9fa);
            border: 2px solid rgba(0, 0, 0, 0.08);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
        }

        [data-theme="light"] .file-card:hover {
            border-color: rgba(0, 0, 0, 0.15);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
            background: linear-gradient(135deg, #ffffff, #e9ecef);
        }

        .file-thumbnail {
            width: 100%;
            height: 140px;
            object-fit: cover;
            border-radius: 12px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: transform 0.2s ease;
        }

        .file-icon {
            background: var(--bg-gradient-tertiary);
            width: 100%;
            height: 140px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            color: var(--accent-color);
            margin-bottom: 10px;
        }

        .file-name {
            font-size: 18px;
            font-weight: bold;
            color: var(--accent-color);
            margin-bottom: 8px;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
        }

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

        .file-details {
            font-size: 13px;
            color: #555;
            margin-bottom: 4px;
        }

        .file-actions {
            display: flex;
            gap: 8px;
            justify-content: center;
            margin-top: auto;
        }

        .btn-download {
            background: linear-gradient(135deg, #28a745, #1e7e34);
            color: white;
        }

        .btn-download:hover {
            background: linear-gradient(135deg, #1e7e34, #155724);
            transform: translateY(-2px);
        }

        .btn-danger {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
        }

        .btn-danger:hover {
            background: linear-gradient(135deg, #c82333, #a71e2a);
            transform: translateY(-2px);
        }
        
        /* 深色模式样式增强 */
        [data-theme="dark"] body {
            background: linear-gradient(135deg, #1a1a1a, #2a2a2a);
        }
        
        [data-theme="dark"] .file-card {
            background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
            border: 2px solid #404040;
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.5),
                        0 0 0 1px rgba(255, 255, 255, 0.1);
        }
        
        [data-theme="dark"] .file-card:hover {
            background: linear-gradient(135deg, #323232, #262626);
            border-color: #555;
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.7),
                        0 0 0 1px rgba(255, 255, 255, 0.15);
        }
        
        [data-theme="dark"] .file-name {
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .file-details {
            color: #cccccc;
        }
        
        [data-theme="dark"] .search-input {
            background: #1a1a1a;
            border: 2px solid #404040;
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .search-input:focus {
            border-color: #6fcbff;
            box-shadow: 0 0 0 2px rgba(111, 203, 255, 0.2);
        }
        
        [data-theme="dark"] .btn {
            color: var(--text-primary);
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
        }
        
        [data-theme="dark"] .btn:hover {
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.7);
        }
        
        [data-theme="dark"] .no-files {
            color: #cccccc;
        }
        
        [data-theme="dark"] .no-files h3 {
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .close-btn {
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        [data-theme="dark"] .close-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: rgba(255, 255, 255, 0.3);
        }

        .delete-btn {
            display: none;
            position: absolute;
            top: 10px;
            right: 10px;
            background: #ff4d4f;
            color: white;
            border: none;
            padding: 6px 10px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
        }

        .files-grid.manage-mode .delete-btn {
            display: inline-block;
        }

        .no-files {
            text-align: center;
            padding: 60px 20px;
            color: #666;
            font-style: italic;
        }

        .no-files h3 {
            font-size: 1.5em;
            margin-bottom: 10px;
            color: #999;
        }

        /* 图片预览弹窗样式 - 与view_files.php保持一致 */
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

        /* 响应式设计 */
        @media (max-width: 768px) {
            .modal-content {
                max-width: 95vw;
                max-height: 95vh;
            }
            
            .modal-header {
                padding: 15px 20px;
            }
            
            .modal-body {
                padding: 20px;
            }
            
            .modal-image {
                max-height: 60vh;
            }
        }

        /* 响应式设计 */
        @media (max-width: 1200px) {
            .files-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
                gap: 15px;
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 20px;
            }
            
            .files-grid {
                grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
                gap: 15px;
            }
            
            .file-card {
                padding: 15px;
                min-height: 180px;
            }
            
            .file-thumbnail {
                height: 120px;
            }
            
            .file-icon {
                height: 120px;
                font-size: 36px;
            }
            
            .file-name {
                font-size: 16px;
            }
            
            .file-details {
                font-size: 12px;
            }
            
            .btn {
                padding: 8px 12px;
                font-size: 11px;
            }
            
            .search-input {
                width: 200px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 15px;
            }
            
            .files-grid {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
                gap: 10px;
            }
            
            .file-card {
                padding: 10px;
                min-height: 160px;
            }
            
            .file-thumbnail {
                height: 100px;
            }
            
            .file-icon {
                height: 100px;
                font-size: 32px;
            }
            
            .file-name {
                font-size: 14px;
            }
            
            .file-details {
                font-size: 11px;
            }
            
            .btn {
                padding: 6px 10px;
                font-size: 10px;
            }
            
            .search-input {
                width: 160px;
            }
        }

        /* 批量操作相关样式 */
        .file-checkbox {
            position: absolute;
            top: 10px;
            left: 10px;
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
            flex-shrink: 0;
        }

        .selected-files-list .file-thumb-preview {
            width: 48px;
            height: 48px;
            object-fit: cover;
            border-radius: 6px;
            margin-right: 10px;
            flex-shrink: 0;
            border: 1px solid var(--border-color);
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

        /* 上传弹窗样式 */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--text-primary);
            font-weight: 500;
        }

        .form-group input[type="file"] {
            width: 100%;
            padding: 10px;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            background: var(--input-bg);
            color: var(--text-primary);
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-group input[type="file"]:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(79, 172, 254, 0.1);
        }

        .form-group select {
            width: 100%;
            padding: 10px;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            background: var(--input-bg);
            color: var(--text-primary);
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-group select:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(79, 172, 254, 0.1);
        }
        
        .modal-content {
            background: var(--card-bg);
            padding: 30px;
            border-radius: 12px;
            width: 320px;
            border: 1px solid var(--border-color);
            box-shadow: 0 8px 24px var(--shadow-color);
        }

        .help-modal {
            width: 600px;
            max-width: 90vw;
        }

        .help-section {
            margin-bottom: 25px;
        }

        .help-section h4 {
            color: var(--accent-color);
            margin-bottom: 12px;
            font-size: 16px;
            font-weight: 600;
        }

        .help-section ul {
            list-style: none;
            padding: 0;
        }

        .help-section li {
            padding: 8px 0;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-primary);
        }

        .help-section li:last-child {
            border-bottom: none;
        }

        .help-section strong {
            color: var(--accent-color);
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

        /* 深色模式下的上传弹窗样式 */
        [data-theme="dark"] .form-group input[type="file"] {
            background: #1a1a1a;
            border-color: #555;
            color: var(--text-primary);
        }

        [data-theme="dark"] .form-group input[type="file"]:focus {
            border-color: #6fcbff;
            box-shadow: 0 0 0 3px rgba(111, 203, 255, 0.2);
        }

        [data-theme="dark"] .form-group select {
            background: #1a1a1a;
            border-color: #555;
            color: var(--text-primary);
        }

        [data-theme="dark"] .form-group select:focus {
            border-color: #6fcbff;
            box-shadow: 0 0 0 3px rgba(111, 203, 255, 0.2);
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
        
        /* 深色模式样式增强 */
        [data-theme="dark"] .bulk-actions-toolbar {
            background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
            border: 2px solid #404040;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.8),
                        0 0 0 1px rgba(255, 255, 255, 0.1);
        }

        [data-theme="dark"] .stats-filter-bar {
            background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
            border: 2px solid #404040;
        }

        [data-theme="dark"] .stat-item {
            background: #1a1a1a;
            border-color: #555;
        }

        [data-theme="dark"] .filter-select {
            background: #1a1a1a;
            border-color: #555;
            color: var(--text-primary);
        }

        [data-theme="dark"] .filter-select:focus {
            border-color: #6fcbff;
            box-shadow: 0 0 0 3px rgba(111, 203, 255, 0.2);
        }

        [data-theme="dark"] .file-type-badge {
            background: rgba(138, 180, 248, 0.1);
            color: #8ab4f8;
            border-color: #8ab4f8;
        }

        /* 深色模式下的弹窗样式 */
        [data-theme="dark"] .file-thumbnail.expanded {
            border-color: #6fcbff;
            box-shadow: 0 20px 60px rgba(111, 203, 255, 0.3);
        }



        [data-theme="dark"] .help-section li {
            border-bottom-color: #555;
        }

        [data-theme="dark"] .help-section strong {
            color: #8ab4f8;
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

            .stats-filter-bar {
                flex-direction: column;
                align-items: stretch;
                gap: 15px;
            }

            .file-stats {
                justify-content: center;
            }

            .filter-controls {
                justify-content: center;
            }

            .filter-select {
                min-width: 120px;
            }
        }
        
        @media (max-width: 480px) {
            .toolbar-btn span:last-child {
                display: none;
            }
            
            .toolbar-btn {
                padding: 8px 12px;
            }

            /* 移动端弹窗优化 */
            .file-thumbnail.expanded {
                width: 95vw !important;
                height: 70vh !important;
            }



            .image-info {
                top: 15px;
                left: 15px;
                right: 15px;
                max-width: none;
            }

            .close-btn {
                top: 15px;
                right: 15px;
                width: 45px;
                height: 45px;
                font-size: 20px;
            }
        }
    </style>
    <link rel="stylesheet" href="bulk_move_copy.css">
</head>
<body data-theme="<?php echo $current_theme; ?>">
    <!-- 图片预览弹窗 - 与view_files.php保持一致 -->
    <div id="imgModal" onclick="this.style.display='none'">
        <img id="modalImg">
    </div>

    <!-- 上传文件弹窗 -->
    <div id="uploadModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>📤 <?php echo Language::get('upload_file'); ?></h3>
                <button class="modal-close" onclick="closeUploadModal()">×</button>
            </div>
            
            <div class="modal-body">
                <form action="upload.php" method="POST" enctype="multipart/form-data" onsubmit="return validateUpload()">
                    <div class="form-group">
                        <label for="uploadFiles"><?php echo Language::get('select_files'); ?>：</label>
                        <input type="file" name="files[]" id="uploadFiles" multiple required style="margin-top: 8px; padding: 6px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--input-bg); width: 100%;">
                    </div>

                    <div class="form-group">
                        <label for="uploadType"><?php echo Language::get('upload_method'); ?>：</label>
                        <select name="upload_type" id="uploadType" onchange="toggleGroupSelection()" required style="width: 100%; padding: 10px; border-radius: 10px; border: 1px solid var(--border-color);">
                            <option value="normal"><?php echo Language::get('normal_upload'); ?></option>
                            <option value="group"><?php echo Language::get('upload_to_group'); ?></option>
                        </select>
                    </div>

                    <div id="groupSelectContainer" style="margin-top: 10px; display: none;">
                        <label for="groupSelect"><?php echo Language::get('select_groups_multi'); ?>：</label>
                        <select name="group_ids[]" id="groupSelect" multiple size="5" style="width: 100%; padding: 8px; border-radius: 10px; border: 1px solid var(--border-color);">
                            <?php if (!empty($groups)): ?>
                                <?php foreach($groups as $g): ?>
                                    <option value="<?= $g['id'] ?>">👥 <?= htmlspecialchars($g['group_name']) ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="submit" class="modal-confirm">
                            ✅ <?php echo Language::get('upload'); ?>
                        </button>
                        <button type="button" class="modal-cancel" onclick="closeUploadModal()">
                            ❌ <?php echo Language::get('cancel'); ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="top-bar">
        <a href="<?= $dashboardLink ?>" class="btn btn-dashboard">← <?php echo Language::get('back_to_dashboard'); ?></a>
        <div class="top-controls">
            <input type="text" id="searchInput" class="search-input" placeholder="<?php echo Language::get('search_files_by_uploader'); ?>..." onkeyup="filterFiles()">
            <button class="btn btn-upload" onclick="openUploadModal()">📤 <?php echo Language::get('upload_file'); ?></button>
            <button class="btn btn-manage" onclick="toggleManage()">🛠 <?php echo Language::get('manage_files'); ?></button>
            <button class="btn" onclick="refreshGroups()" title="<?php echo Language::get('refresh_groups_list'); ?>">🔄</button>
            <button class="btn help-btn" onclick="showHelp()" title="<?php echo Language::get('show_help'); ?>">❓</button>
        </div>
    </div>

    <h2>📄 <?php echo Language::get('all_files'); ?></h2>
    
    <!-- 文件统计和筛选栏 -->
    <div class="stats-filter-bar">
        <div class="file-stats">
            <span class="stat-item">
                <span class="stat-icon">📊</span>
                <span class="stat-label"><?php echo Language::get('total_files'); ?>：</span>
                <span class="stat-value"><?= $total_files ?></span>
            </span>
            <span class="stat-item">
                <span class="stat-icon">🖼️</span>
                <span class="stat-label"><?php echo Language::get('image_files_label'); ?>：</span>
                <span class="stat-value" id="imageCount"><?php echo Language::get('calculating'); ?></span>
            </span>
            <span class="stat-item">
                <span class="stat-icon">📄</span>
                <span class="stat-label"><?php echo Language::get('document_files_label'); ?>：</span>
                <span class="stat-value" id="docCount"><?php echo Language::get('calculating'); ?></span>
            </span>
            <span class="stat-item">
                <span class="stat-icon">👥</span>
                <span class="stat-label"><?php echo Language::get('available_groups'); ?>：</span>
                <span class="stat-value"><?= count($groups) ?></span>
            </span>
        </div>
        
        <div class="filter-controls">
            <select id="fileTypeFilter" class="filter-select" onchange="filterByType()">
                <option value=""><?php echo Language::get('all_types'); ?></option>
                <option value="image">🖼️ <?php echo Language::get('file_type_image'); ?></option>
                <option value="document">📄 <?php echo Language::get('file_type_document'); ?></option>
                <option value="video">🎥 <?php echo Language::get('file_type_video'); ?></option>
                <option value="audio">🎵 <?php echo Language::get('file_type_audio'); ?></option>
                <option value="archive">📦 <?php echo Language::get('file_type_archive'); ?></option>
                <option value="other">📋 <?php echo Language::get('file_type_other'); ?></option>
            </select>
            
            <select id="sortOrder" class="filter-select" onchange="sortFiles()">
                <option value="newest">🕒 <?php echo Language::get('sort_newest_upload'); ?></option>
                <option value="oldest">🕐 <?php echo Language::get('sort_oldest_upload'); ?></option>
                <option value="name">📝 <?php echo Language::get('sort_by_name'); ?></option>
                <option value="size">📏 <?php echo Language::get('sort_by_size'); ?></option>
                <option value="type">🏷️ <?php echo Language::get('sort_by_type'); ?></option>
            </select>
        </div>
    </div>
    
    <!-- 加载状态指示器 -->
    <div id="loadingIndicator" class="loading-indicator" style="display: none;">
        <div class="loading-spinner"></div>
        <p><?php echo Language::get('loading_files'); ?></p>
    </div>

    <?php if ($result->num_rows > 0): ?>
        <div id="filesGrid" class="files-grid">
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="file-card" data-file-id="<?= $row['id'] ?>">
                    <?php
                    $ext = strtolower(pathinfo($row['filename'], PATHINFO_EXTENSION));
                    $isImage = in_array($ext, $imageExtensions);
                    ?>
                    
                    <!-- 复选框 - 仅在管理模式下显示 -->
                    <input type="checkbox" class="file-checkbox" data-file-id="<?= $row['id'] ?>" style="display: none;">
                    
                    <?php if ($isImage): ?>
                        <img src="<?= htmlspecialchars($row['filepath']) ?>" 
                             alt="<?= htmlspecialchars($row['filename']) ?>" 
                             class="file-thumbnail" 
                             onclick="expandImage(this)"
                             title="<?php echo Language::get('click_to_view_large'); ?>">
                    <?php else: ?>
                        <div class="file-icon" data-file-type="<?= $ext ?>">
                            <?php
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
                            echo $icon;
                            ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="file-name"><?= htmlspecialchars($row['filename']) ?></div>
                    <div class="file-type-badge"><?= strtoupper($ext) ?></div>
                    <div class="file-details"><?php echo Language::get('uploader'); ?>：<?= htmlspecialchars($row['uploader_name'] ?? Language::get('unknown')) ?></div>
                    <div class="file-details"><?php echo Language::get('time'); ?>：<?= htmlspecialchars($row['uploaded_at']) ?></div>
                    <div class="file-details"><?php echo Language::get('file_size'); ?>：
                        <?php 
                        // 从文件路径获取文件大小
                        $filepath = $row['filepath'] ?? '';
                        if ($filepath && file_exists($filepath)) {
                            $size = filesize($filepath);
                            echo formatFileSizePHP($size);
                        } else {
                            echo Language::get('unknown');
                        }
                        ?>
                    </div>
                    <div class="file-actions">
                        <a href="<?= htmlspecialchars($row['filepath']) ?>" target="_blank" class="btn btn-download">
                            <?php echo Language::get('download'); ?>
                        </a>
                        <?php if ($_SESSION['user']['role'] === 'admin'): ?>
                        <button onclick="deleteFile(<?= $row['id'] ?>)" class="btn btn-danger delete-btn">
                            🗑 <?php echo Language::get('delete'); ?>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="no-files">
            <h3><?php echo Language::get('no_files'); ?></h3>
            <p><?php echo Language::get('no_files_description'); ?></p>
        </div>
    <?php endif; ?>

    <?php if ($_SESSION['user']['role'] === 'admin'): ?>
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
    <?php endif; ?>

    <?php if ($_SESSION['user']['role'] === 'admin'): ?>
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
    <?php endif; ?>

    <script src="bulk_file_actions.js"></script>
    <script>
        const pleaseSelectFilesToDownloadText = '<?php echo addslashes(Language::get('please_select_files_to_download')); ?>';
        const pleaseSelectFilesToMoveText = '<?php echo addslashes(Language::get('please_select_files_to_move')); ?>';
        const pleaseSelectFilesToCopyText = '<?php echo addslashes(Language::get('please_select_files_to_copy')); ?>';
        const pleaseSelectFilesToDeleteText = '<?php echo addslashes(Language::get('please_select_files_to_delete')); ?>';
        const pleaseSelectTargetFolderText = '<?php echo addslashes(Language::get('please_select_target_folder')); ?>';
        const confirmMoveFilesCountText = '<?php echo addslashes(Language::get('confirm_move_files_count')); ?>';
        const confirmCopyFilesCountText = '<?php echo addslashes(Language::get('confirm_copy_files_count')); ?>';
        const confirmDeleteSelectedFilesText = '<?php echo addslashes(Language::get('confirm_delete_selected_files')); ?>';
        const moveSuccessToTargetText = '<?php echo addslashes(Language::get('move_success_to_target')); ?>';
        const copySuccessToTargetText = '<?php echo addslashes(Language::get('copy_success_to_target')); ?>';
        const moveFailedText = '<?php echo addslashes(Language::get('move_failed')); ?>';
        const copyFailedText = '<?php echo addslashes(Language::get('copy_failed')); ?>';
        const downloadStartedText = '<?php echo addslashes(Language::get('download_started')); ?>';
        const downloadMultipleFilesConfirmText = '<?php echo addslashes(Language::get('download_multiple_files_confirm')); ?>';
        const downloadMultipleFilesText = '<?php echo addslashes(Language::get('download_multiple_files')); ?>';
        const downloadFailedText = '<?php echo addslashes(Language::get('download_failed')); ?>';
        const deleteSuccessText = '<?php echo addslashes(Language::get('delete_success')); ?>';
        const deleteFailedText = '<?php echo addslashes(Language::get('delete_failed')); ?>';
        const invalidJsonResponseText = '<?php echo addslashes(Language::get('invalid_json_response')); ?>';
        const folderTypeText = '<?php echo addslashes(Language::get('folder')); ?>';
        const groupTypeText = '<?php echo addslashes(Language::get('groups')); ?>';
        const noFilesAllMovedText = '<?php echo addslashes(Language::get('no_files_all_moved')); ?>';
        const noFilesText = '<?php echo addslashes(Language::get('no_files')); ?>';
        const groupsRefreshedText = '<?php echo addslashes(Language::get('groups_refreshed')); ?>';
        const refreshFailedText = '<?php echo addslashes(Language::get('refresh_failed')); ?>';
        const refreshFailedNetworkText = '<?php echo addslashes(Language::get('refresh_failed_network')); ?>';
        const unknownErrorText = '<?php echo addslashes(Language::get('unknown_error')); ?>';
        const groupsOptgroupLabel = '👥 <?php echo addslashes(Language::get('groups')); ?>';

        // 图片预览功能 - 与view_files.php保持一致
        function expandImage(img) {
            let modal = document.getElementById('imgModal'),
                modalImg = document.getElementById('modalImg');
            modalImg.src = img.src; 
            modal.style.display = 'flex';
        }

        // 上传弹窗控制函数
        function openUploadModal() {
            document.getElementById('uploadModal').style.display = 'flex';
        }

        function closeUploadModal() {
            document.getElementById('uploadModal').style.display = 'none';
            // 重置表单
            document.getElementById('uploadFiles').value = '';
            document.getElementById('uploadType').value = 'normal';
            document.getElementById('groupSelectContainer').style.display = 'none';
        }

        function toggleGroupSelection() {
            const type = document.getElementById('uploadType').value;
            const container = document.getElementById('groupSelectContainer');
            if (type === 'group') {
                container.style.display = 'block';
            } else {
                container.style.display = 'none';
            }
        }

        function validateUpload() {
            const files = document.getElementById('uploadFiles').files;
            if (files.length === 0) {
                alert('请选择至少一个文件');
                return false;
            }
            
            const uploadType = document.getElementById('uploadType').value;
            if (uploadType === 'group') {
                const groupSelect = document.getElementById('groupSelect');
                const selectedGroups = Array.from(groupSelect.selectedOptions);
                if (selectedGroups.length === 0) {
                    alert('请选择至少一个群组');
                    return false;
                }
            }
            
            return true;
        }

        function toggleManage() {
            const filesGrid = document.getElementById('filesGrid');
            const body = document.body;
            const checkboxes = document.querySelectorAll('.file-checkbox');
            
            if (body.classList.contains('manage-mode')) {
                // 退出管理模式
                body.classList.remove('manage-mode');
                filesGrid.classList.remove('manage-mode');
                // 清除所有选择
                bulkActions.clearSelection();
                // 隐藏工具栏
                const toolbar = document.getElementById('bulkActionsToolbar');
                if (toolbar) toolbar.classList.remove('visible');
                // 隐藏所有复选框
                checkboxes.forEach(checkbox => {
                    checkbox.style.display = 'none';
                });
            } else {
                // 进入管理模式
                body.classList.add('manage-mode');
                filesGrid.classList.add('manage-mode');
                // 显示所有复选框
                checkboxes.forEach(checkbox => {
                    checkbox.style.display = 'block';
                });
                // 初始化批量操作功能
                bulkActions.init();
            }
        }

        async function deleteFile(fileId) {
            try {
                if (!confirm('<?php echo Language::get('confirm_delete_file'); ?>')) {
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
                            const filesGrid = document.getElementById('filesGrid');
                            if (filesGrid && filesGrid.children.length === 0) {
                                filesGrid.innerHTML = '<div class="no-files"><h3>暂无文件</h3><p>所有文件已被删除</p></div>';
                            }
                        }, 500);
                    }
                } else {
                    alert('<?php echo Language::get('delete_failed'); ?>: ' + data.message);
                }
            } catch (error) {
                console.error('Delete error:', error);
                alert('<?php echo Language::get('delete_failed'); ?>');
            }
        }

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        function filterFiles() {
            const searchInput = document.getElementById('searchInput');
            const searchTerm = searchInput.value.toLowerCase();
            const fileCards = document.querySelectorAll('.file-card');
            
            fileCards.forEach(card => {
                const uploaderName = card.querySelector('.file-details').textContent.toLowerCase();
                const fileName = card.querySelector('.file-name').textContent.toLowerCase();
                
                if (uploaderName.includes(searchTerm) || fileName.includes(searchTerm)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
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
                    // 检查是否在管理模式下
                    if (!document.body.classList.contains('manage-mode')) {
                        return;
                    }
                    
                    const fileItem = e.target.closest('.file-card');
                    if (fileItem && !e.target.matches('a, button, input, .action-btn, .delete-btn')) {
                        const checkbox = fileItem.querySelector('.file-checkbox');
                        if (checkbox) {
                            checkbox.checked = !checkbox.checked;
                            this.handleCheckboxChange(checkbox);
                        }
                    }
                });
            },
            
            handleCheckboxChange(checkbox) {
                const fileId = checkbox.dataset.fileId;
                const fileItem = checkbox.closest('.file-card');
                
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
                    
                    console.log('Moving files:', moveData);
                    console.log('Target folder:', targetFolder);
                    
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
                    
                    // 先获取原始响应文本进行调试
                    const responseText = await response.text();
                    console.log('Raw response:', responseText);
                    
                    let data;
                    try {
                        data = JSON.parse(responseText);
                    } catch (jsonError) {
                        console.error('JSON parse error:', jsonError);
                        console.error('Response text:', responseText);
                        throw new Error(invalidJsonResponseText + responseText.substring(0, 100));
                    }
                    
                    if (data.success) {
                        const targetType = data.target_type === 'folder' ? folderTypeText : groupTypeText;
                        alert(moveSuccessToTargetText
                            .replace('{count}', data.moved_count)
                            .replace('{type}', targetType)
                            .replace('{name}', data.target_name));
                        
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
                    const response = await fetch('bulk_delete_all_files.php', {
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
                const filesGrid = document.getElementById('filesGrid');
                
                // 检查文件网格是否为空
                if (filesGrid && filesGrid.children.length === 0) {
                    filesGrid.innerHTML = '<div class="no-files"><h3>' + noFilesText + '</h3><p>' + noFilesAllMovedText + '</p></div>';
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

        // 页面加载完成后初始化基本功能
        document.addEventListener('DOMContentLoaded', function() {
            calculateFileStats();
            setupKeyboardShortcuts();
            
            // 点击弹窗外部关闭上传弹窗
            document.getElementById('uploadModal').addEventListener('click', function(e) {
                if (e.target === this) {
                    closeUploadModal();
                }
            });
        });

        // 刷新群组列表
        function refreshGroups() {
            // 显示加载状态
            const refreshBtn = event.target;
            const originalText = refreshBtn.innerHTML;
            refreshBtn.innerHTML = '⏳';
            refreshBtn.disabled = true;
            
            // 发送AJAX请求刷新群组
            fetch('refresh_groups.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // 更新群组数量显示
                    const groupCountElement = document.querySelector('.stat-item:last-child .stat-value');
                    if (groupCountElement) {
                        groupCountElement.textContent = data.groups.length;
                    }
                    
                    // 更新移动和复制对话框中的群组选项
                    updateGroupOptions(data.groups);
                    
                    alert(groupsRefreshedText);
                } else {
                    alert(refreshFailedText + ': ' + (data.message || unknownErrorText));
                }
            })
            .catch(error => {
                console.error('Refresh error:', error);
                alert(refreshFailedNetworkText);
            })
            .finally(() => {
                // 恢复按钮状态
                refreshBtn.innerHTML = originalText;
                refreshBtn.disabled = false;
            });
        }

        // 更新群组选项
        function updateGroupOptions(groups) {
            // 更新移动文件对话框
            const moveSelect = document.getElementById('targetFolder');
            if (moveSelect) {
                // 保留现有的文件夹选项
                const folderOptions = Array.from(moveSelect.querySelectorAll('option[value^="folder_"]'));
                const optgroup = moveSelect.querySelector('optgroup[data-group-optgroup="1"]');
                
                if (optgroup) {
                    // 清空现有群组选项
                    optgroup.innerHTML = '';
                    
                    // 添加新的群组选项
                    groups.forEach(group => {
                        const option = document.createElement('option');
                        option.value = 'group_' + group.id;
                        option.textContent = '👥 ' + group.group_name;
                        optgroup.appendChild(option);
                    });
                }
            }
            
            // 更新复制文件对话框
            const copySelect = document.getElementById('targetCopyFolder');
            if (copySelect) {
                // 保留现有的文件夹选项
                const folderOptions = Array.from(copySelect.querySelectorAll('option[value^="folder_"]'));
                const optgroup = copySelect.querySelector('optgroup[data-group-optgroup="1"]');
                
                if (optgroup) {
                    // 清空现有群组选项
                    optgroup.innerHTML = '';
                    
                    // 添加新的群组选项
                    groups.forEach(group => {
                        const option = document.createElement('option');
                        option.value = 'group_' + group.id;
                        option.textContent = '👥 ' + group.group_name;
                        optgroup.appendChild(option);
                    });
                }
            }
        }

        // 计算文件统计信息
        function calculateFileStats() {
            const fileCards = document.querySelectorAll('.file-card');
            let imageCount = 0;
            let docCount = 0;
            
            fileCards.forEach(card => {
                const fileIcon = card.querySelector('.file-icon');
                if (fileIcon && fileIcon.dataset.fileType) {
                    const fileType = fileIcon.dataset.fileType.toLowerCase();
                    if (['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'].includes(fileType)) {
                        imageCount++;
                    } else {
                        docCount++;
                    }
                }
            });
            
            document.getElementById('imageCount').textContent = imageCount;
            document.getElementById('docCount').textContent = docCount;
        }

        // 按文件类型筛选
        function filterByType() {
            const filterValue = document.getElementById('fileTypeFilter').value;
            const fileCards = document.querySelectorAll('.file-card');
            
            fileCards.forEach(card => {
                const fileIcon = card.querySelector('.file-icon');
                if (fileIcon && fileIcon.dataset.fileType) {
                    const fileType = fileIcon.dataset.fileType.toLowerCase();
                    let shouldShow = true;
                    
                    if (filterValue === 'image') {
                        shouldShow = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'].includes(fileType);
                    } else if (filterValue === 'document') {
                        shouldShow = ['pdf', 'doc', 'docx', 'txt', 'rtf'].includes(fileType);
                    } else if (filterValue === 'video') {
                        shouldShow = ['mp4', 'avi', 'mov', 'wmv', 'flv'].includes(fileType);
                    } else if (filterValue === 'audio') {
                        shouldShow = ['mp3', 'wav', 'flac', 'aac'].includes(fileType);
                    } else if (filterValue === 'archive') {
                        shouldShow = ['zip', 'rar', '7z', 'tar', 'gz'].includes(fileType);
                    }
                    
                    card.style.display = shouldShow ? 'block' : 'none';
                }
            });
        }

        // 排序文件
        function sortFiles() {
            const sortValue = document.getElementById('sortOrder').value;
            const filesGrid = document.getElementById('filesGrid');
            const fileCards = Array.from(filesGrid.querySelectorAll('.file-card'));
            
            fileCards.sort((a, b) => {
                if (sortValue === 'newest') {
                    const timeA = new Date(a.querySelector('.file-details').textContent.split('：')[1]);
                    const timeB = new Date(b.querySelector('.file-details').textContent.split('：')[1]);
                    return timeB - timeA;
                } else if (sortValue === 'oldest') {
                    const timeA = new Date(a.querySelector('.file-details').textContent.split('：')[1]);
                    const timeB = new Date(b.querySelector('.file-details').textContent.split('：')[1]);
                    return timeA - timeB;
                } else if (sortValue === 'name') {
                    const nameA = a.querySelector('.file-name').textContent.toLowerCase();
                    const nameB = b.querySelector('.file-name').textContent.toLowerCase();
                    return nameA.localeCompare(nameB);
                } else if (sortValue === 'size') {
                    // 这里可以添加按大小排序的逻辑
                    return 0;
                } else if (sortValue === 'type') {
                    const typeA = a.querySelector('.file-type-badge').textContent.toLowerCase();
                    const typeB = b.querySelector('.file-type-badge').textContent.toLowerCase();
                    return typeA.localeCompare(typeB);
                }
                return 0;
            });
            
            // 重新排列文件
            fileCards.forEach(card => filesGrid.appendChild(card));
        }

        // 设置键盘快捷键
        function setupKeyboardShortcuts() {
            document.addEventListener('keydown', function(e) {
                // Ctrl+A: 全选
                if (e.ctrlKey && e.key === 'a') {
                    e.preventDefault();
                    if (document.body.classList.contains('manage-mode')) {
                        bulkActions.selectAll();
                    }
                }
                
                // Ctrl+D: 清除选择
                if (e.ctrlKey && e.key === 'd') {
                    e.preventDefault();
                    if (document.body.classList.contains('manage-mode')) {
                        bulkActions.clearSelection();
                    }
                }
                
                // Delete: 删除选中文件
                if (e.key === 'Delete' && document.body.classList.contains('manage-mode')) {
                    e.preventDefault();
                    if (bulkActions.selectedFiles.size > 0) {
                        bulkActions.deleteSelected();
                    }
                }
                
                // ESC: 退出管理模式
                if (e.key === 'Escape') {
                    if (document.body.classList.contains('manage-mode')) {
                        toggleManage();
                    }
                }
            });
        }

        // 显示帮助对话框
        function showHelp() {
            document.getElementById('helpModal').style.display = 'flex';
        }

        // 关闭帮助对话框
        function closeHelp() {
            document.getElementById('helpModal').style.display = 'none';
        }
    </script>

    <!-- 帮助对话框 -->
    <div id="helpModal" class="modal">
        <div class="modal-content help-modal">
            <div class="modal-header">
                <h3>❓ 使用帮助</h3>
                <button class="modal-close" onclick="closeHelp()">×</button>
            </div>
            
            <div class="modal-body">
                <div class="help-section">
                    <h4>🖱️ 基本操作</h4>
                    <ul>
                        <li><strong>查看文件：</strong>点击图片可放大查看</li>
                        <li><strong>搜索文件：</strong>在搜索框中输入文件名或上传者</li>
                        <li><strong>筛选文件：</strong>使用类型筛选器按文件类型筛选</li>
                        <li><strong>排序文件：</strong>使用排序器按不同条件排序</li>
                    </ul>
                </div>
                
                <div class="help-section">
                    <h4>🛠️ 管理模式</h4>
                    <ul>
                        <li><strong>进入管理：</strong>点击"🛠 管理文件"按钮</li>
                        <li><strong>选择文件：</strong>勾选复选框或点击文件卡片</li>
                        <li><strong>批量操作：</strong>使用底部工具栏进行批量操作</li>
                        <li><strong>刷新群组：</strong>点击"🔄"按钮刷新群组列表</li>
                    </ul>
                </div>
                
                <div class="help-section">
                    <h4>⌨️ 键盘快捷键</h4>
                    <ul>
                        <li><strong>Ctrl+A：</strong>全选文件</li>
                        <li><strong>Ctrl+D：</strong>清除选择</li>
                        <li><strong>Delete：</strong>删除选中文件</li>
                        <li><strong>ESC：</strong>退出管理模式</li>
                    </ul>
                </div>
                
                <div class="help-section">
                    <h4>📊 文件统计</h4>
                    <ul>
                        <li><strong>总文件数：</strong>显示系统中的文件总数</li>
                        <li><strong>图片文件：</strong>显示图片类型文件数量</li>
                        <li><strong>文档文件：</strong>显示文档类型文件数量</li>
                    </ul>
                </div>
            </div>
            
            <div class="modal-footer">
                <button class="modal-cancel" onclick="closeHelp()">关闭</button>
            </div>
        </div>
    </div>

    <!-- 引入主题切换器 -->
    <script src="theme_switcher.js"></script>
</body>
</html>
