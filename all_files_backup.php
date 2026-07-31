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

$dashboardLink = 'admin_dashboard.php';

$sql = "
    SELECT f.id, f.filename, f.filepath, f.uploaded_at, f.uploader,
           u.username AS uploader_name
    FROM files AS f 
    LEFT JOIN users AS u ON f.uploader = u.id 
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
  SELECT g.id, g.group_name
  FROM `groups` g
  JOIN group_members gm ON g.id = gm.group_id
  WHERE gm.user_id = ?
");
$gstmt->bind_param("i", $_SESSION['user']['id']);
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
        }

        .help-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 15px rgba(155, 89, 182, 0.4);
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
        }

        .btn:hover {
            opacity: 0.9;
        }

        .search-input {
            border: 1px solid var(--input-border);
            width: 240px;
            background: var(--input-bg);
            color: var(--text-primary);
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

        .file-thumbnail.expanded {
            position: fixed !important;
            top: 50% !important;
            left: 50% !important;
            transform: translate(-50%, -50%) !important;
            width: 80vw !important;
            height: 80vh !important;
            z-index: 1000 !important;
            border: 3px solid #4facfe !important;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3) !important;
            object-fit: contain !important;
            background: #000 !important;
            border-radius: 15px !important;
            cursor: pointer !important;
            /* 确保所有样式都被覆盖 */
            margin: 0 !important;
            padding: 0 !important;
            max-width: none !important;
            max-height: none !important;
            min-width: auto !important;
            min-height: auto !important;
            /* 移除过渡效果，避免闪烁 */
            /* transition: all 0.3s ease !important; */
        }

        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 998;
            display: none;
            backdrop-filter: blur(5px);
            /* 确保覆盖层完全覆盖 */
            opacity: 1;
            visibility: visible;
        }

        .close-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.9);
            border: none;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            font-size: 24px;
            cursor: pointer;
            z-index: 1002;
            display: none;
            transition: all 0.3s ease;
            color: #333;
            font-weight: bold;
        }

        .close-btn:hover {
            background: rgba(255, 255, 255, 1);
            transform: scale(1.1);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }



        .image-info {
            position: fixed;
            top: 20px;
            left: 20px;
            background: rgba(0, 0, 0, 0.7);
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            z-index: 1002;
            display: none;
            font-size: 14px;
            backdrop-filter: blur(10px);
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
            color: var(--text-primary); /* 强制使用白色文字 */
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
</head>
<body data-theme="<?php echo $current_theme; ?>">
    <div class="overlay" id="overlay"></div>
    <button class="close-btn" id="closeBtn" onclick="closeImage()">✕</button>
    <div class="image-info" id="imageInfo"></div>
    
    <div class="top-bar">
        <a href="admin_dashboard.php" class="btn">← <?php echo Language::get('back_to_dashboard'); ?></a>
        <div class="top-controls">
            <input type="text" id="searchInput" class="search-input" placeholder="<?php echo Language::get('search_files_by_uploader'); ?>..." onkeyup="filterFiles()">
            <button class="btn" onclick="toggleManage()">🛠 <?php echo Language::get('manage_files'); ?></button>
            <button class="btn help-btn" onclick="showHelp()" title="显示帮助信息">❓</button>
        </div>
    </div>

    <h2>📄 <?php echo Language::get('all_files'); ?></h2>
    
    <!-- 文件统计和筛选栏 -->
    <div class="stats-filter-bar">
        <div class="file-stats">
            <span class="stat-item">
                <span class="stat-icon">📊</span>
                <span class="stat-label">总文件数：</span>
                <span class="stat-value"><?= $total_files ?></span>
            </span>
            <span class="stat-item">
                <span class="stat-icon">🖼️</span>
                <span class="stat-label">图片文件：</span>
                <span class="stat-value" id="imageCount">计算中...</span>
            </span>
            <span class="stat-item">
                <span class="stat-icon">📄</span>
                <span class="stat-label">文档文件：</span>
                <span class="stat-value" id="docCount">计算中...</span>
            </span>
        </div>
        
        <div class="filter-controls">
            <select id="fileTypeFilter" class="filter-select" onchange="filterByType()">
                <option value="">所有类型</option>
                <option value="image">🖼️ 图片文件</option>
                <option value="document">📄 文档文件</option>
                <option value="video">🎥 视频文件</option>
                <option value="audio">🎵 音频文件</option>
                <option value="archive">📦 压缩文件</option>
                <option value="other">📋 其他文件</option>
            </select>
            
            <select id="sortOrder" class="filter-select" onchange="sortFiles()">
                <option value="newest">🕒 最新上传</option>
                <option value="oldest">🕐 最早上传</option>
                <option value="name">📝 按名称</option>
                <option value="size">📏 按大小</option>
                <option value="type">🏷️ 按类型</option>
            </select>
        </div>
    </div>
    
    <!-- 加载状态指示器 -->
    <div id="loadingIndicator" class="loading-indicator" style="display: none;">
        <div class="loading-spinner"></div>
        <p>正在加载文件...</p>
    </div>

    <?php if ($result->num_rows > 0): ?>
        <div id="filesGrid" class="files-grid">
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="file-card" data-file-id="<?= $row['id'] ?>">
                    <?php
                    $ext = strtolower(pathinfo($row['filename'], PATHINFO_EXTENSION));
                    $isImage = in_array($ext, $imageExtensions);
                    ?>
                    
                    <!-- 复选框 -->
                    <input type="checkbox" class="file-checkbox" data-file-id="<?= $row['id'] ?>">
                    
                    <?php if ($isImage): ?>
                        <img src="<?= htmlspecialchars($row['filepath']) ?>" 
                             alt="<?= htmlspecialchars($row['filename']) ?>" 
                             class="file-thumbnail" 
                             onclick="expandImage(this)"
                             title="点击查看大图">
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
                        <button onclick="deleteFile(<?= $row['id'] ?>)" class="btn btn-danger delete-btn">
                            🗑 <?php echo Language::get('delete'); ?>
                        </button>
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

    <!-- 批量操作工具栏 -->
    <div id="bulkActionsToolbar" class="bulk-actions-toolbar">
        <div class="toolbar-content">
            <div class="selection-info">
                <span class="selection-count">0</span> 个文件已选择
            </div>
            <div class="toolbar-actions">
                <button class="toolbar-btn select-all-btn" onclick="bulkActions.selectAll()">
                    <span>☑️</span>
                    <span>全选</span>
                </button>
                <button class="toolbar-btn clear-selection-btn" onclick="bulkActions.clearSelection()">
                    <span>❌</span>
                    <span>清除选择</span>
                </button>
                <button class="toolbar-btn download-btn" onclick="bulkActions.downloadSelected()">
                    <span>📥</span>
                    <span>下载选中</span>
                </button>
                <button class="toolbar-btn move-btn" onclick="bulkActions.showMoveDialog()">
                    <span>📁</span>
                    <span>移动到</span>
                </button>
                <button class="toolbar-btn copy-btn" onclick="bulkActions.showCopyDialog()">
                    <span>📋</span>
                    <span>复制到</span>
                </button>
                <button class="toolbar-btn delete-btn-bulk" onclick="bulkActions.deleteSelected()">
                    <span>🗑️</span>
                    <span>删除选中</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 移动文件对话框 -->
    <div id="moveFilesModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>📁 移动文件到文件夹</h3>
                <button class="modal-close" onclick="bulkActions.closeMoveDialog()">×</button>
            </div>
            
            <div class="modal-body">
                <p>选择要将 <span id="moveFileCount">0</span> 个文件移动到的文件夹：</p>
                
                <div class="folder-selection">
                    <label for="targetFolder">目标文件夹：</label>
                    <select id="targetFolder" class="form-select" required>
                        <option value="">请选择文件夹</option>
                        <?php if (!empty($folders)): ?>
                            <optgroup label="📁 我的文件夹">
                                <?php foreach($folders as $f): ?>
                                    <option value="folder_<?= $f['id'] ?>">📁 <?= htmlspecialchars($f['folder_name']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                        <?php if (!empty($groups)): ?>
                            <optgroup label="👥 群组">
                                <?php foreach($groups as $g): ?>
                                    <option value="group_<?= $g['id'] ?>">👥 <?= htmlspecialchars($g['group_name']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                    </select>
                </div>
                
                <div class="file-list-preview">
                    <h4>选中的文件：</h4>
                    <div class="selected-files-list" id="selectedFilesList">
                        <!-- 动态填充选中的文件 -->
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button class="modal-cancel" onclick="bulkActions.closeMoveDialog()">取消</button>
                <button class="modal-confirm" onclick="bulkActions.moveSelectedFiles()">确认移动</button>
            </div>
        </div>
    </div>

    <!-- 复制文件对话框 -->
    <div id="copyFilesModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>📋 复制文件到文件夹</h3>
                <button class="modal-close" onclick="bulkActions.closeCopyDialog()">×</button>
            </div>
            
            <div class="modal-body">
                <p>选择要将 <span id="copyFileCount">0</span> 个文件复制到的文件夹：</p>
                
                <div class="folder-selection">
                    <label for="targetCopyFolder">目标文件夹：</label>
                                            <select id="targetCopyFolder" class="form-select" required>
                            <option value="">请选择文件夹</option>
                            <?php if (!empty($folders)): ?>
                                <optgroup label="📁 我的文件夹">
                                    <?php foreach($folders as $f): ?>
                                        <option value="folder_<?= $f['id'] ?>">📁 <?= htmlspecialchars($f['folder_name']) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                            <?php if (!empty($groups)): ?>
                                <optgroup label="👥 群组">
                                    <?php foreach($groups as $g): ?>
                                        <option value="group_<?= $g['id'] ?>">👥 <?= htmlspecialchars($g['group_name']) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endif; ?>
                        </select>
                </div>
                
                <div class="file-list-preview">
                    <h4>选中的文件：</h4>
                    <div class="selected-files-list" id="selectedCopyFilesList">
                        <!-- 动态填充选中的文件 -->
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button class="modal-cancel" onclick="bulkActions.closeCopyDialog()">取消</button>
                <button class="modal-confirm" onclick="bulkActions.copySelectedFiles()">确认复制</button>
            </div>
        </div>
    </div>

    <script>
        // 弹窗预览功能 - 简化版本
        let currentExpandedImage = null;

        function expandImage(img) {
            // 防止重复点击
            if (currentExpandedImage === img) return;
            
            // 关闭之前的图片
            if (currentExpandedImage) {
                closeImage();
            }
            
            // 确保图片已加载完成
            if (!img.complete) {
                // 如果图片未加载完成，等待加载完成后再展开
                img.onload = () => expandImage(img);
                return;
            }
            
            // 先隐藏所有弹窗元素，避免闪烁
            document.getElementById('overlay').style.display = 'none';
            document.getElementById('closeBtn').style.display = 'none';
            document.getElementById('imageInfo').style.display = 'none';
            
            // 设置当前图片
            currentExpandedImage = img;
            
            // 强制重绘，确保样式应用
            img.offsetHeight;
            
            // 应用展开样式
            img.classList.add('expanded');
            
            // 再次强制重绘
            img.offsetHeight;
            
            // 现在显示所有弹窗元素
            document.getElementById('overlay').style.display = 'block';
            document.getElementById('closeBtn').style.display = 'block';
            document.getElementById('imageInfo').style.display = 'block';
            
            // 更新图片信息
            const fileName = img.alt || '未知文件';
            const filePath = img.src || '';
            document.getElementById('imageInfo').innerHTML = `
                <strong>文件名:</strong> ${fileName}<br>
                <strong>路径:</strong> ${filePath.split('/').pop() || '未知路径'}
            `;
            
            // 阻止页面滚动
            document.body.style.overflow = 'hidden';
        }

        function closeImage() {
            if (currentExpandedImage) {
                // 先隐藏所有弹窗元素
                document.getElementById('overlay').style.display = 'none';
                document.getElementById('closeBtn').style.display = 'none';
                document.getElementById('imageInfo').style.display = 'none';
                
                // 恢复页面滚动
                document.body.style.overflow = 'auto';
                
                // 强制重绘，确保样式移除
                currentExpandedImage.offsetHeight;
                
                // 移除展开样式
                currentExpandedImage.classList.remove('expanded');
                
                // 再次强制重绘
                currentExpandedImage.offsetHeight;
                
                currentExpandedImage = null;
            }
        }



        // 事件监听器
        document.addEventListener('DOMContentLoaded', function() {
            // 点击覆盖层关闭
            document.getElementById('overlay').addEventListener('click', closeImage);
            
            // ESC键关闭
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && currentExpandedImage) {
                    closeImage();
                }
            });
        });

        function toggleManage() {
            const filesGrid = document.getElementById('filesGrid');
            const body = document.body;
            
            if (body.classList.contains('manage-mode')) {
                // 退出管理模式
                body.classList.remove('manage-mode');
                filesGrid.classList.remove('manage-mode');
                // 清除所有选择
                bulkActions.clearSelection();
                // 隐藏工具栏
                const toolbar = document.getElementById('bulkActionsToolbar');
                if (toolbar) toolbar.classList.remove('visible');
            } else {
                // 进入管理模式
                body.classList.add('manage-mode');
                filesGrid.classList.add('manage-mode');
                // 初始化批量操作功能
                bulkActions.init();
            }
        }

        function deleteFile(fileId) {
            if (confirm('<?php echo Language::get('confirm_delete_file'); ?>')) {
                fetch('delete_file.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'file_id=' + fileId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('<?php echo Language::get('delete_failed'); ?>: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('<?php echo Language::get('delete_failed'); ?>');
                });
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
                
                // 监听文件项点击（在管理模式下）
                document.addEventListener('click', (e) => {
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
                    alert('请先选择要移动的文件');
                    return;
                }
                
                // 更新文件数量显示
                document.getElementById('moveFileCount').textContent = this.selectedFiles.size;
                
                // 更新选中的文件列表
                this.updateSelectedFilesList();
                
                // 重置选择框
                document.getElementById('targetFolder').value = '';
                
                // 显示对话框
                document.getElementById('moveFilesModal').style.display = 'flex';
            },
            
            closeMoveDialog() {
                document.getElementById('moveFilesModal').style.display = 'none';
            },
            
            showCopyDialog() {
                if (this.selectedFiles.size === 0) {
                    alert('请先选择要复制的文件');
                    return;
                }
                
                // 更新文件数量显示
                document.getElementById('copyFileCount').textContent = this.selectedFiles.size;
                
                // 更新选中的文件列表
                this.updateSelectedFilesList();
                
                // 重置选择框
                document.getElementById('targetCopyFolder').value = '';
                
                // 显示对话框
                document.getElementById('copyFilesModal').style.display = 'flex';
            },
            
            closeCopyDialog() {
                document.getElementById('copyFilesModal').style.display = 'none';
            },
            
            async moveSelectedFiles() {
                const targetFolder = document.getElementById('targetFolder').value;
                
                if (!targetFolder) {
                    alert('请选择目标文件夹');
                    return;
                }
                
                if (!confirm(`确认将选中的 ${this.selectedFiles.size} 个文件移动到选定的文件夹吗？`)) {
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
                        alert(`成功移动 ${data.moved_count} 个文件到文件夹`);
                        
                        // 关闭对话框
                        this.closeMoveDialog();
                        
                        // 清除选择
                        this.clearSelection();
                        
                        // 从页面中移除已移动的文件项
                        this.removeMovedFiles();
                        
                    } else {
                        throw new Error(data.error || '移动失败');
                    }
                    
                } catch (error) {
                    console.error('Move error:', error);
                    alert('移动失败: ' + error.message);
                }
            },
            
            async copySelectedFiles() {
                const targetFolder = document.getElementById('targetCopyFolder').value;
                
                if (!targetFolder) {
                    alert('请选择目标文件夹');
                    return;
                }
                
                if (!confirm(`确认将选中的 ${this.selectedFiles.size} 个文件复制到选定的文件夹吗？`)) {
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
                        alert(`成功复制 ${data.copied_count} 个文件到${data.target_type === 'folder' ? '文件夹' : '群组'} '${data.target_name}'`);
                        
                        // 关闭对话框
                        this.closeCopyDialog();
                        
                        // 清除选择（复制后文件保留在当前页面）
                        this.clearSelection();
                        
                        // 显示成功提示（可选：添加视觉反馈）
                        this.showCopySuccessFeedback();
                        
                    } else {
                        throw new Error(data.error || '复制失败');
                    }
                    
                } catch (error) {
                    console.error('Copy error:', error);
                    alert('复制失败: ' + error.message);
                }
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
            
            async deleteSelected() {
                if (this.selectedFiles.size === 0) {
                    alert('请先选择要删除的文件');
                    return;
                }
                
                if (!confirm(`确认删除选中的 ${this.selectedFiles.size} 个文件吗？此操作不可恢复！`)) {
                    return;
                }
                
                try {
                    const response = await fetch('bulk_delete_files.php', {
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
                        alert(`成功删除 ${data.deleted_count} 个文件`);
                        
                        // 清除选择并刷新页面
                        this.clearSelection();
                        location.reload();
                        
                    } else {
                        throw new Error(data.error || '删除失败');
                    }
                    
                } catch (error) {
                    console.error('Delete error:', error);
                    alert('删除失败: ' + error.message);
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
                    filesGrid.innerHTML = '<div class="no-files"><h3>暂无文件</h3><p>所有文件已被移动</p></div>';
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
            
            // 更新选中的文件列表显示
            updateSelectedFilesList() {
                const selectedFilesList = document.getElementById('selectedFilesList');
                const selectedCopyFilesList = document.getElementById('selectedCopyFilesList');
                
                if (selectedFilesList) {
                    selectedFilesList.innerHTML = '';
                    this.selectedFiles.forEach(fileId => {
                        const fileItem = document.querySelector(`[data-file-id="${fileId}"]`);
                        if (fileItem) {
                            const fileName = fileItem.querySelector('.file-name')?.textContent || fileId;
                            const fileDiv = document.createElement('div');
                            fileDiv.className = 'file-item';
                            fileDiv.innerHTML = `
                                <span class="file-icon">📄</span>
                                <span class="file-name">${fileName}</span>
                            `;
                            selectedFilesList.appendChild(fileDiv);
                        }
                    });
                }
                
                if (selectedCopyFilesList) {
                    selectedCopyFilesList.innerHTML = '';
                    this.selectedFiles.forEach(fileId => {
                        const fileItem = document.querySelector(`[data-file-id="${fileId}"]`);
                        if (fileItem) {
                            const fileName = fileItem.querySelector('.file-name')?.textContent || fileId;
                            const fileDiv = document.createElement('div');
                            fileDiv.className = 'file-item';
                            fileDiv.innerHTML = `
                                <span class="file-icon">📄</span>
                                <span class="file-name">${fileName}</span>
                            `;
                            selectedCopyFilesList.appendChild(fileDiv);
                        }
                    });
                }
            }
        };

        // 页面加载完成后初始化基本功能
        document.addEventListener('DOMContentLoaded', function() {
            calculateFileStats();
            setupKeyboardShortcuts();
        });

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
