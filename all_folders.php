<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
include "db.php";
include_once "languages.php";

// 获取当前主题设置
$current_theme = "light"; // 默认主题
$res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'theme_mode'");
if ($res && $row = $res->fetch_assoc()) {
    $current_theme = $row['setting_value'];
}

if (!isset($_SESSION['user']['id'])) {
    // 如果是AJAX请求，返回JSON错误信息
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_create_folder'])) {
        echo json_encode(['status' => 'not_logged_in']);
        exit();
    }
    // 否则重定向到登录页面
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user']['id'];
$user_role = $_SESSION['user']['role'] ?? '';

// 创建文件夹（AJAX）
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_create_folder'])) {
    file_put_contents("debug_log.txt", "收到 all_folders.php 的 ajax_create_folder 请求\n", FILE_APPEND);

    $folder_name = trim($_POST['ajax_create_folder']);
    if ($folder_name === '') {
        echo json_encode(['status' => 'empty_name']);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO folders (folder_name, creator_id, created_at) VALUES (?, ?, NOW())");
    $stmt->bind_param("si", $folder_name, $user_id);

    if ($stmt->execute()) {
        file_put_contents("debug_log.txt", "文件夹创建成功（来自 all_folders.php）\n", FILE_APPEND);
        echo json_encode(['status' => 'success']);
    } else {
        $error_msg = $stmt->error;
        file_put_contents("debug_log.txt", "文件夹创建失败：" . $error_msg . "\n", FILE_APPEND);
        
        // 检查是否是重复键错误
        if (strpos($error_msg, 'Duplicate entry') !== false) {
            echo json_encode(['status' => 'duplicate_name']);
        } else {
            echo json_encode(['status' => 'db_error', 'message' => $error_msg]);
        }
    }
    exit;
}

// 查询文件夹（包含创建者用户名）
// 角色检查
$is_admin = false;
if ($user_role === 'admin' || $user_role === 'Admin' || strtolower($user_role) === 'admin') {
    $is_admin = true;
}

if ($is_admin) {
    // 管理员可以看到所有文件夹 - 使用 LEFT JOIN 避免因为无效的 creator_id 导致查询失败
    $stmt = $conn->prepare("
        SELECT 
            folders.*, 
            COALESCE(users.username, '" . Language::get('unknown_user') . "') as username,
            COALESCE(users.role, 'unknown') as creator_role,
            (SELECT COUNT(*) FROM folder_files WHERE folder_id = folders.id) AS file_count 
        FROM folders 
        LEFT JOIN users ON folders.creator_id = users.id
        ORDER BY folders.created_at DESC
    ");
    
    // 执行查询
    if (!$stmt->execute()) {
        die("查询执行失败: " . $stmt->error);
    }
    
    $result = $stmt->get_result();
    $folders = $result;
    
} else {
    // 普通用户只能看到自己的文件夹或共享的文件夹
    $stmt = $conn->prepare("
        SELECT 
            folders.*, 
            COALESCE(users.username, '" . Language::get('unknown_user') . "') as username,
            COALESCE(users.role, 'unknown') as creator_role,
            (SELECT COUNT(*) FROM folder_files WHERE folder_id = folders.id) AS file_count 
        FROM folders 
        LEFT JOIN users ON folders.creator_id = users.id
        WHERE folders.creator_id = ? OR folders.is_shared = 1
        ORDER BY folders.created_at DESC
    ");
    
    $stmt->bind_param("i", $user_id);
    
    // 执行查询
    if (!$stmt->execute()) {
        die("查询执行失败: " . $stmt->error);
    }
    
    $result = $stmt->get_result();
    $folders = $result;
}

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
<html lang="<?php echo Language::getCurrentLang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📁 <?php echo Language::get('all_folders'); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet">
    <link href="theme.css" rel="stylesheet">
    <style>
        * { 
            box-sizing: border-box; 
            margin: 0; 
            padding: 0; 
            font-family: 'Poppins', sans-serif; 
        }
        
        body { 
            background: linear-gradient(to right, #e0f0ff, #ffffff); 
            padding: 40px; 
        }
        
        .top-bar { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 30px; 
        }
        
        .btn, .search-input {
            font-size: 14px; 
            padding: 10px 16px; 
            border-radius: 8px; 
            transition: 0.2s;
        }
        
        .btn {
            background: linear-gradient(to right, #4e9af1, #6fcbff);
            color: white; 
            border: none; 
            cursor: pointer; 
            text-decoration: none;
            box-shadow: 0 4px 10px rgba(0, 123, 255, 0.3); 
            margin-left: 8px;
        }
        
        .btn:hover { 
            opacity: 0.9; 
        }
        
        .search-input { 
            border: 1px solid #ccc; 
            width: 240px; 
        }
        
        h2 { 
            text-align: center; 
            margin-bottom: 30px; 
            color: #2c3e50; 
            font-size: 2.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #4e9af1, #6fcbff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            padding: 20px;
        }
        
        /* 响应式设计 */
        @media (max-width: 768px) {
            h2 {
                font-size: 2rem;
                padding: 15px;
                margin-bottom: 25px;
            }
        }
        
        .folder-grid {
            display: grid; 
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 20px;
        }
        
        .folder-card {
            background: white; 
            padding: 20px; 
            border-radius: 16px;
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1); 
            cursor: pointer; 
            transition: 0.3s;
            position: relative;
        }
        
        .folder-card:hover {
            transform: translateY(-4px); 
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.15);
        }
        
        .folder-icon {
            background: linear-gradient(135deg, #dbeeff, #ffffff);
            width: 100%; 
            height: 140px; 
            border-radius: 12px;
            display: flex; 
            align-items: center; 
            justify-content: center;
            font-size: 40px; 
            color: #7aaaff; 
            margin-bottom: 10px;
        }
        
        .folder-name {
            font-size: 18px; 
            font-weight: bold; 
            color: #007bff; 
            margin-bottom: 8px;
            overflow: hidden; 
            white-space: nowrap; 
            text-overflow: ellipsis;
        }
        
        .folder-info { 
            font-size: 13px; 
            color: #555; 
            margin-bottom: 4px; 
        }
        
        .file-count-tag { 
            font-size: 12px; 
            background: #f0f0f0; 
            color: #333; 
            padding: 3px 6px;
            border-radius: 6px; 
            display: inline-block; 
            margin-top: 6px;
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
            transition: all 0.3s ease;
            z-index: 10;
        }
        
        .delete-btn:hover {
            background: #ff7875;
            transform: scale(1.1);
        }
        
        .delete-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }
        
        .folder-grid.manage-mode .delete-btn {
            display: inline-block;
            animation: fadeIn 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.8); }
            to { opacity: 1; transform: scale(1); }
        }
        
        /* 管理模式提示 */
        .manage-mode-indicator {
            display: none;
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
            background: linear-gradient(135deg, #ff4d4f, #ff7875);
            color: white;
            border-radius: 8px;
            font-weight: 600;
        }
        
        .folder-grid.manage-mode + .manage-mode-indicator {
            display: block;
        }
        
        /* 文件夹复选框样式 */
        .folder-checkbox {
            position: absolute;
            top: 10px;
            left: 10px;
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #4facfe;
            z-index: 10;
            display: none; /* 默认隐藏 */
        }
        
        /* 管理模式下显示复选框 */
        .manage-mode .folder-checkbox {
            display: block;
        }
        
        .folder-card.selected {
            background: rgba(79, 172, 254, 0.1) !important;
            border: 2px solid #4facfe !important;
            transform: scale(1.02);
        }
        
        /* 管理模式下的文件夹卡片样式 */
        .manage-mode .folder-card {
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .manage-mode .folder-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.15);
        }
        
        .manage-mode .folder-card:active {
            transform: scale(0.98);
        }
        
        /* 深色模式下的管理模式样式 */
        [data-theme="dark"] .manage-mode .folder-card:hover {
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.7),
                        0 0 0 1px rgba(255, 255, 255, 0.15);
        }
        
        /* 批量操作工具栏样式 */
        .bulk-actions-toolbar {
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--card-bg);
            border-radius: 16px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            border: 1px solid #e0e0e0;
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
        
        /* 深色模式下的提示文字样式 */
        [data-theme="dark"] .selection-hint {
            color: #b0b0b0 !important;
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
            color: #2c3e50;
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
            background: linear-gradient(135deg, #4e9af1, #6fcbff);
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
            box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
        }
        
        .select-all-btn {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
        }
        
        .clear-selection-btn {
            background: linear-gradient(135deg, #95a5a6, #7f8c8d);
        }
        
        .download-btn-bulk {
            background: linear-gradient(135deg, #28a745, #20c997);
        }
        
        .delete-btn-bulk {
            background: linear-gradient(135deg, #ff6b6b, #ee5a24);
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
        
        /* 深色模式下的工具栏样式 */
        [data-theme="dark"] .bulk-actions-toolbar {
            background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
            border: 2px solid #404040;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.8),
                        0 0 0 1px rgba(255, 255, 255, 0.1);
        }
        
        [data-theme="dark"] .selection-info {
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .toolbar-btn {
            color: var(--text-primary);
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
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

        .modal-overlay {
            position: fixed; 
            top: 0; 
            left: 0;
            width: 100%; 
            height: 100%;
            background: rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(4px);
            display: none; 
            justify-content: center; 
            align-items: center;
            z-index: 1000;
        }
        
        .modal {
            background: white; 
            padding: 30px; 
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            width: 360px; 
            max-width: 90%;
        }
        
        .modal h3 { 
            margin-bottom: 20px; 
            text-align: center; 
        }
        
        .modal input[type="text"] {
            width: 100%; 
            padding: 10px; 
            margin-bottom: 16px;
            border: 1px solid #ccc; 
            border-radius: 8px;
        }
        
        .modal button {
            background: #4a90e2; 
            color: white;
            border: none; 
            padding: 10px 18px; 
            border-radius: 8px;
            cursor: pointer; 
            font-weight: 600;
            width: 100%;
        }
        
        .modal button:hover { 
            opacity: 0.9; 
        }
        
        /* 深色模式样式增强 */
        [data-theme="dark"] body {
            background: linear-gradient(135deg, #1a1a1a, #2a2a2a);
        }
        
        [data-theme="dark"] .folder-card {
            background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
            border: 2px solid #404040;
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.5),
                        0 0 0 1px rgba(255, 255, 255, 0.1);
        }
        
        [data-theme="dark"] .folder-card:hover {
            background: linear-gradient(135deg, #323232, #262626);
            border-color: #555;
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.7),
                        0 0 0 1px rgba(255, 255, 255, 0.15);
        }
        
        [data-theme="dark"] .folder-name {
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .folder-info {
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
        
        [data-theme="dark"] .modal {
            background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
            border: 2px solid #404040;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.7),
                        0 0 0 1px rgba(255, 255, 255, 0.1);
        }
        
        [data-theme="dark"] .modal h3 {
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .modal input[type="text"] {
            background: #1a1a1a;
            border: 2px solid #404040;
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .modal input[type="text"]:focus {
            border-color: #6fcbff;
            box-shadow: 0 0 0 2px rgba(111, 203, 255, 0.2);
        }
        
        [data-theme="dark"] .modal button {
            color: var(--text-primary);
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
        }
        
        /* 深色模式下的删除按钮样式 */
        [data-theme="dark"] .delete-btn {
            background: #ff4d4f;
            color: var(--text-primary);
            border: 1px solid #ff7875;
        }
        
        [data-theme="dark"] .delete-btn:hover {
            background: #ff7875;
            border-color: #ff9c9c;
        }
        
        [data-theme="dark"] .delete-btn:disabled {
            background: #666;
            border-color: #888;
            color: #aaa;
        }
        
        /* 深色模式下的管理模式提示 */
        [data-theme="dark"] .manage-mode-indicator {
            background: linear-gradient(135deg, #ff4d4f, #ff7875);
            border: 1px solid #ff7875;
        }
        
        /* 深色模式下的标题样式增强 */
        [data-theme="dark"] h2 {
            background: linear-gradient(135deg, #6fcbff, #4e9af1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }
        

    </style>
</head>
<body data-theme="<?php echo $current_theme; ?>">

<div class="top-bar">
    <a href="<?= $back_link ?>" class="btn">← <?php echo Language::get('back_to_dashboard'); ?></a>
    <div>
        <input type="text" id="searchInput" class="search-input" placeholder="<?php echo Language::get('search_folders_by_creator'); ?>..." onkeyup="filterFolders()">
        <?php if ($is_admin): ?>
        <select id="roleFilter" class="search-input" style="margin-left: 10px;" onchange="filterByRole()">
            <option value=""><?php echo Language::get('all_roles'); ?></option>
            <option value="admin"><?php echo Language::get('admin'); ?></option>
            <option value="teacher"><?php echo Language::get('teacher'); ?></option>
            <option value="principal"><?php echo Language::get('principal'); ?></option>
            <option value="user"><?php echo Language::get('user'); ?></option>
        </select>
        <?php endif; ?>
        <?php if ($_SESSION['user']['role'] !== 'principal'): ?>
        <button class="btn" onclick="openCreateModal()">➕ <?php echo Language::get('create_folder'); ?></button>
        <button class="btn" onclick="toggleManage()" id="manageBtn">🛠 <?php echo Language::get('manage_folders'); ?></button>
        <?php endif; ?>
    </div>
</div>

<h2>📁 <?php echo Language::get('all_folders'); ?></h2>

<?php if ($is_admin): ?>
<!-- 管理员统计信息 -->
<div class="admin-stats" style="
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 20px;
    border-radius: 16px;
    margin-bottom: 30px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
">

    <h3 style="margin: 0 0 15px 0; text-align: center; font-size: 18px;">📊 <?php echo Language::get('admin_view_folder_stats'); ?></h3>
    
    <?php
    // 获取统计信息
    $stats_sql = "
        SELECT 
            COUNT(*) as total_folders,
            COUNT(CASE WHEN u.role = 'admin' THEN 1 END) as admin_folders,
            COUNT(CASE WHEN u.role = 'teacher' THEN 1 END) as teacher_folders,
            COUNT(CASE WHEN u.role = 'principal' THEN 1 END) as principal_folders,
            COUNT(CASE WHEN u.role = 'user' THEN 1 END) as user_folders,
            COUNT(CASE WHEN u.role IS NULL THEN 1 END) as unknown_role_folders
        FROM folders f
        LEFT JOIN users u ON f.creator_id = u.id
    ";
    $stats_result = $conn->query($stats_sql);
    $stats = $stats_result->fetch_assoc();
    ?>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; text-align: center;">
        <div style="background: rgba(255, 255, 255, 0.1); padding: 15px; border-radius: 10px;">
            <div style="font-size: 24px; font-weight: bold;"><?= $stats['total_folders'] ?></div>
            <div style="font-size: 12px;"><?php echo Language::get('total_folder_count'); ?></div>
        </div>
        <div style="background: rgba(255, 107, 107, 0.2); padding: 15px; border-radius: 10px;">
            <div style="font-size: 24px; font-weight: bold;"><?= $stats['admin_folders'] ?></div>
            <div style="font-size: 12px;"><?php echo Language::get('created_by_admin'); ?></div>
        </div>
        <div style="background: rgba(78, 205, 196, 0.2); padding: 15px; border-radius: 10px;">
            <div style="font-size: 24px; font-weight: bold;"><?= $stats['teacher_folders'] ?></div>
            <div style="font-size: 12px;"><?php echo Language::get('created_by_teacher'); ?></div>
        </div>
        <div style="background: rgba(69, 183, 209, 0.2); padding: 15px; border-radius: 10px;">
            <div style="font-size: 24px; font-weight: bold;"><?= $stats['principal_folders'] ?></div>
            <div style="font-size: 12px;"><?php echo Language::get('created_by_principal'); ?></div>
        </div>
        <div style="background: rgba(255, 255, 255, 0.1); padding: 15px; border-radius: 10px;">
            <div style="font-size: 24px; font-weight: bold;"><?= $stats['user_folders'] ?></div>
            <div style="font-size: 12px;"><?php echo Language::get('created_by_user'); ?></div>
        </div>
        <div style="background: rgba(255, 193, 7, 0.2); padding: 15px; border-radius: 10px;">
            <div style="font-size: 24px; font-weight: bold;"><?= $stats['unknown_role_folders'] ?></div>
            <div style="font-size: 12px;"><?php echo Language::get('created_by_unknown'); ?></div>
        </div>
    </div>
</div>
<?php endif; ?>

<div id="folderGrid" class="folder-grid">
    <?php while ($row = $folders->fetch_assoc()): ?>
        <div class="folder-card" data-folder-id="<?= $row['id'] ?>">
            <!-- 复选框 -->
            <input type="checkbox" class="folder-checkbox" data-folder-id="<?= $row['id'] ?>">
            
            <div class="folder-icon">📁</div>
            <div class="folder-name"><?= htmlspecialchars($row['folder_name']) ?></div>
            <div class="folder-info">
                <?php echo Language::get('creator'); ?>：<?= htmlspecialchars($row['username']) ?>
                            <?php if ($is_admin): ?>
                <span class="creator-role-badge" style="
                        background: <?= $row['creator_role'] === 'admin' ? '#ff6b6b' : ($row['creator_role'] === 'teacher' ? '#4ecdc4' : '#45b7d1') ?>;
                        color: white;
                        padding: 2px 6px;
                        border-radius: 4px;
                        font-size: 10px;
                        margin-left: 8px;
                        font-weight: bold;
                    "><?= strtoupper($row['creator_role']) ?></span>
                <?php endif; ?>
            </div>
            <div class="folder-info"><?php echo Language::get('time'); ?>：<?= htmlspecialchars($row['created_at']) ?></div>
            <div class="file-count-tag"><?php echo Language::get('file_count'); ?>：<?= $row['file_count'] ?></div>
            <?php if ($_SESSION['user']['role'] !== 'principal'): ?>
            <button class="delete-btn" onclick="event.stopPropagation(); deleteFolder(<?= $row['id'] ?>)">🗑 <?php echo Language::get('delete'); ?></button>
            <?php endif; ?>
        </div>
    <?php endwhile; ?>
</div>

<?php if ($_SESSION['user']['role'] !== 'principal'): ?>
<!-- 管理模式提示 -->
<div class="manage-mode-indicator" id="manageModeIndicator">
    🚨 <?php echo Language::get('manage_mode_active_hint'); ?>
</div>
<?php endif; ?>

<?php if ($_SESSION['user']['role'] !== 'principal'): ?>
<!-- 批量操作工具栏 -->
<div id="bulkActionsToolbar" class="bulk-actions-toolbar">
    <div class="toolbar-content">
        <div class="selection-info">
            <span class="selection-count">0</span> <?php echo Language::get('folders_selected_label'); ?>
            <span class="selection-hint" style="margin-left: 10px; font-size: 12px; color: #666;">
                💡 <?php echo Language::get('click_select_double_open_hint'); ?>
            </span>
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
            <button class="toolbar-btn download-btn-bulk" onclick="bulkActions.downloadSelected()">
                <span>📥</span>
                <span><?php echo Language::get('download_selected'); ?></span>
            </button>
            <button class="toolbar-btn delete-btn-bulk" onclick="bulkActions.deleteSelected()">
                <span>🗑️</span>
                <span><?php echo Language::get('delete_selected'); ?></span>
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($_SESSION['user']['role'] !== 'principal'): ?>
<!-- 弹窗 -->
<div class="modal-overlay" id="createModal">
    <div class="modal" onclick="event.stopPropagation()">
        <h3>➕ <?php echo Language::get('create_new_folder'); ?></h3>
        <form method="post" onsubmit="return createFolder(event)">
            <input type="text" id="newFolderName" name="new_folder_name" placeholder="<?php echo Language::get('enter_folder_name'); ?>..." required>
            <button type="submit"><?php echo Language::get('create_folder'); ?></button>
        </form>
    </div>
</div>
<?php endif; ?>

<script>


    function filterFolders() {
        const q = document.getElementById('searchInput').value.toLowerCase();
        const roleFilter = document.getElementById('roleFilter') ? document.getElementById('roleFilter').value : '';
        
        document.querySelectorAll('#folderGrid .folder-card').forEach(card => {
            const creator = card.querySelector('.folder-info').innerText.toLowerCase();
            const creatorRole = card.querySelector('.creator-role-badge') ? card.querySelector('.creator-role-badge').textContent.toLowerCase() : '';
            
            let shouldShow = creator.includes(q);
            
            // 如果设置了角色筛选，还需要检查角色
            if (roleFilter && roleFilter !== '') {
                shouldShow = shouldShow && creatorRole === roleFilter.toLowerCase();
            }
            
            card.style.display = shouldShow ? '' : 'none';
        });
    }
    
    function filterByRole() {
        filterFolders(); // 重新应用所有筛选条件
    }

    function toggleManage() {
        const folderGrid = document.getElementById('folderGrid');
        const manageBtn = document.getElementById('manageBtn');
        const isManageMode = folderGrid.classList.contains('manage-mode');
        
        if (isManageMode) {
            // 退出管理模式
            folderGrid.classList.remove('manage-mode');
            manageBtn.innerHTML = '🛠 <?php echo Language::get('manage_folders'); ?>';
            manageBtn.style.background = 'linear-gradient(to right, #4e9af1, #6fcbff)';
            // 清除选择并隐藏工具栏
            bulkActions.clearSelection();
            bulkActions.updateToolbarVisibility();
        } else {
            // 进入管理模式
            folderGrid.classList.add('manage-mode');
            manageBtn.innerHTML = '❌ <?php echo Language::get('exit_manage'); ?>';
            manageBtn.style.background = 'linear-gradient(to right, #ff4d4f, #ff7875)';
            // 立即显示工具栏
            bulkActions.updateToolbarVisibility();
        }
    }

    function openCreateModal() {
        document.getElementById("createModal").style.display = "flex";
    }

    function createFolder(event) {
        event.preventDefault();
        const folderName = document.getElementById('newFolderName').value.trim();
        
        if (folderName === '') {
            alert('<?php echo Language::get('please_enter_folder_name'); ?>');
            return false;
        }

        fetch('all_folders.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'ajax_create_folder=' + encodeURIComponent(folderName)
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                alert('✅ <?php echo Language::get('folder_created_successfully'); ?>');
                document.getElementById('newFolderName').value = '';
                document.getElementById('createModal').style.display = 'none';
                location.reload();
            } else if (data.status === 'empty_name') {
                alert('❌ <?php echo Language::get('please_enter_folder_name'); ?>');
            } else if (data.status === 'not_logged_in') {
                alert('❌ <?php echo addslashes(Language::get('user_not_logged_in')); ?>');
                window.location.href = 'login.php';
            } else if (data.status === 'duplicate_name') {
                alert('❌ <?php echo addslashes(Language::get('folder_name_exists')); ?>');
            } else if (data.status === 'db_error') {
                alert('❌ <?php echo addslashes(Language::get('error')); ?>: ' + (data.message || '<?php echo addslashes(Language::get('unknown_error')); ?>'));
            } else {
                alert('❌ <?php echo Language::get('create_folder_failed'); ?>');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('❌ <?php echo Language::get('create_folder_failed'); ?>');
        });
        
        return false;
    }

    function deleteFolder(folderId) {
        if (confirm("<?php echo Language::get('confirm_delete_folder'); ?>")) {
            // 显示加载状态
            const deleteBtn = event.target;
            const originalText = deleteBtn.innerHTML;
            deleteBtn.innerHTML = '⏳ <?php echo Language::get('deleting'); ?>';
            deleteBtn.disabled = true;
            
            fetch('delete_folder.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'folder_id=' + folderId
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // 删除成功，显示成功消息
                    alert('✅ <?php echo Language::get('folder_deleted'); ?>');
                    
                    // 删除成功后，移除对应的文件夹卡片，而不是刷新整个页面
                    const folderCard = deleteBtn.closest('.folder-card');
                    if (folderCard) {
                        // 添加淡出动画
                        folderCard.style.transition = 'all 0.5s ease';
                        folderCard.style.opacity = '0';
                        folderCard.style.transform = 'scale(0.8)';
                        
                        // 动画完成后移除元素
                        setTimeout(() => {
                            folderCard.remove();
                            
                            // 检查是否还有文件夹，如果没有则显示空状态
                            const remainingCards = document.querySelectorAll('.folder-card');
                            if (remainingCards.length === 0) {
                                const folderGrid = document.getElementById('folderGrid');
                                folderGrid.innerHTML = '<div style="text-align: center; padding: 40px; color: #666; font-size: 18px;">📁 <?php echo addslashes(Language::get('no_folders_yet')); ?></div>';
                            }
                        }, 500);
                    }
                } else {
                    // 删除失败，显示错误消息
                    alert('❌ <?php echo Language::get('delete_failed'); ?>: ' + data.message);
                    // 恢复按钮状态
                    deleteBtn.innerHTML = originalText;
                    deleteBtn.disabled = false;
                }
            })
            .catch(error => {
                // 网络错误或其他错误
                console.error('删除文件夹时发生错误:', error);
                alert('❌ <?php echo addslashes(Language::get('delete_failed')); ?>: <?php echo addslashes(Language::get('network_error')); ?>');
                // 恢复按钮状态
                deleteBtn.innerHTML = originalText;
                deleteBtn.disabled = false;
            });
        }
    }

    document.querySelectorAll(".modal-overlay").forEach(modal => {
        modal.addEventListener("click", function () {
            this.style.display = "none";
        });
    });
    
    // 批量操作功能
    const bulkActions = {
        selectedFolders: new Set(),
        
        init() {
            this.attachEventListeners();
            this.updateToolbarVisibility();
        },
        
        attachEventListeners() {
            // 监听复选框变化
            document.addEventListener('change', (e) => {
                if (e.target.classList.contains('folder-checkbox')) {
                    this.handleCheckboxChange(e.target);
                }
            });
            
            // 监听文件夹项点击（仅在管理模式下）
            document.addEventListener('click', (e) => {
                const folderItem = e.target.closest('.folder-card');
                if (folderItem && document.getElementById('folderGrid').classList.contains('manage-mode') && !e.target.matches('a, button, input, .delete-btn')) {
                    console.log('点击文件夹卡片:', { 
                        folderId: folderItem.dataset.folderId, 
                        isManageMode: document.getElementById('folderGrid').classList.contains('manage-mode'),
                        target: e.target.tagName,
                        matches: e.target.matches('a, button, input, .delete-btn')
                    });
                    
                    const checkbox = folderItem.querySelector('.folder-checkbox');
                    if (checkbox) {
                        console.log('找到复选框，切换状态');
                        checkbox.checked = !checkbox.checked;
                        this.handleCheckboxChange(checkbox);
                        // 阻止事件冒泡
                        e.stopPropagation();
                        e.preventDefault();
                    } else {
                        console.log('未找到复选框');
                    }
                } else if (folderItem && !document.getElementById('folderGrid').classList.contains('manage-mode')) {
                    // 非管理模式下，跳转到文件夹页面
                    const folderId = folderItem.dataset.folderId;
                    if (folderId) {
                        console.log('非管理模式：跳转到文件夹页面', folderId);
                        window.location.href = 'folder_view.php?folder_id=' + folderId;
                    }
                }
            });
            
            // 添加双击进入文件夹的功能
            document.addEventListener('dblclick', (e) => {
                const folderItem = e.target.closest('.folder-card');
                if (folderItem && document.getElementById('folderGrid').classList.contains('manage-mode')) {
                    const folderId = folderItem.dataset.folderId;
                    if (folderId) {
                        window.location.href = 'folder_view.php?folder_id=' + folderId;
                    }
                }
            });
        },
        
        handleCheckboxChange(checkbox) {
            const folderId = checkbox.dataset.folderId;
            const folderItem = checkbox.closest('.folder-card');
            
            console.log('复选框状态改变:', { folderId, checked: checkbox.checked, folderItem: folderItem ? 'found' : 'not found' });
            
            if (checkbox.checked) {
                this.selectedFolders.add(folderId);
                folderItem?.classList.add('selected');
                console.log('文件夹已选择:', folderId);
            } else {
                this.selectedFolders.delete(folderId);
                folderItem?.classList.remove('selected');
                console.log('文件夹已取消选择:', folderId);
            }
            
            this.updateToolbar();
        },
        
        updateToolbar() {
            const count = this.selectedFolders.size;
            const countElement = document.querySelector('.selection-count');
            
            if (countElement) {
                countElement.textContent = count;
            }
            
            this.updateToolbarVisibility();
        },
        
        updateToolbarVisibility() {
            const toolbar = document.getElementById('bulkActionsToolbar');
            const isManageMode = document.getElementById('folderGrid').classList.contains('manage-mode');
            
            if (toolbar) {
                // 在管理模式下始终显示工具栏，即使没有选择文件夹
                if (isManageMode) {
                    toolbar.classList.add('visible');
                } else {
                    toolbar.classList.remove('visible');
                }
            }
        },
        
        selectAll() {
            const checkboxes = document.querySelectorAll('.folder-checkbox');
            checkboxes.forEach(checkbox => {
                if (!checkbox.checked) {
                    checkbox.checked = true;
                    this.handleCheckboxChange(checkbox);
                }
            });
        },
        
        clearSelection() {
            const checkboxes = document.querySelectorAll('.folder-checkbox');
            checkboxes.forEach(checkbox => {
                if (checkbox.checked) {
                    checkbox.checked = false;
                    this.handleCheckboxChange(checkbox);
                }
            });
        },
        
        async deleteSelected() {
            if (this.selectedFolders.size === 0) {
                alert('<?php echo addslashes(Language::get('please_select_folders_to_delete')); ?>');
                return;
            }
            
            if (!confirm('<?php echo addslashes(Language::get('confirm_bulk_delete_folders')); ?>'.replace('%d', this.selectedFolders.size))) {
                return;
            }
            
            try {
                // 逐个删除选中的文件夹
                const selectedFolders = Array.from(this.selectedFolders);
                let deletedCount = 0;
                
                for (const folderId of selectedFolders) {
                    try {
                        const response = await fetch('delete_folder.php', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                            body: 'folder_id=' + folderId
                        });
                        
                        const data = await response.json();
                        if (data.success) {
                            deletedCount++;
                            // 移除对应的文件夹卡片
                            const folderCard = document.querySelector(`[data-folder-id="${folderId}"]`);
                            if (folderCard) {
                                folderCard.style.transition = 'all 0.5s ease';
                                folderCard.style.opacity = '0';
                                folderCard.style.transform = 'scale(0.8)';
                                
                                setTimeout(() => {
                                    folderCard.remove();
                                    
                                    // 检查是否还有文件夹，如果没有则显示空状态
                                    const remainingCards = document.querySelectorAll('.folder-card');
                                    if (remainingCards.length === 0) {
                                        const folderGrid = document.getElementById('folderGrid');
                                        folderGrid.innerHTML = '<div style="text-align: center; padding: 40px; color: #666; font-size: 18px;">📁 <?php echo addslashes(Language::get('no_folders_yet')); ?></div>';
                                    }
                                }, 500);
                            }
                        }
                    } catch (error) {
                        console.error('删除文件夹时发生错误:', error);
                    }
                }
                
                if (deletedCount > 0) {
                    alert('<?php echo addslashes(Language::get('bulk_delete_success')); ?>'.replace('%d', deletedCount));
                    // 清除选择
                    this.clearSelection();
                }
                
            } catch (error) {
                console.error('批量删除操作出错:', error);
                alert('<?php echo addslashes(Language::get('bulk_delete_failed')); ?>'.replace('%s', error.message));
            }
        },
        
        async downloadSelected() {
            if (this.selectedFolders.size === 0) {
                alert('<?php echo addslashes(Language::get('please_select_folders_to_download')); ?>');
                return;
            }
            
            if (this.selectedFolders.size > 5) {
                if (!confirm('<?php echo addslashes(Language::get('download_may_take_long')); ?>'.replace('%d', this.selectedFolders.size))) {
                    return;
                }
            }
            
            try {
                // 显示下载进度提示
                const downloadBtn = document.querySelector('.download-btn-bulk');
                const originalText = downloadBtn.innerHTML;
                downloadBtn.innerHTML = '<span>⏳</span><span><?php echo Language::get('preparing'); ?></span>';
                downloadBtn.disabled = true;
                
                // 创建下载请求
                const selectedFolders = Array.from(this.selectedFolders);
                const formData = new FormData();
                formData.append('action', 'download_folders');
                selectedFolders.forEach(folderId => {
                    formData.append('folder_ids[]', folderId);
                });
                
                // 发送下载请求
                const response = await fetch('download_folders.php', {
                    method: 'POST',
                    body: formData
                });
                
                if (response.ok) {
                    // 获取文件名
                    const contentDisposition = response.headers.get('content-disposition');
                    let filename = 'folders.zip';
                    if (contentDisposition) {
                        const filenameMatch = contentDisposition.match(/filename="(.+)"/);
                        if (filenameMatch) {
                            filename = filenameMatch[1];
                        }
                    }
                    
                    // 创建下载链接
                    const blob = await response.blob();
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = filename;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    window.URL.revokeObjectURL(url);
                    
                    alert('✅ <?php echo addslashes(Language::get('download_started')); ?>'.replace('%d', selectedFolders.length));
                } else {
                    const errorData = await response.json();
                    alert('❌ <?php echo addslashes(Language::get('download_failed')); ?>: ' + (errorData.message || '<?php echo addslashes(Language::get('unknown_error')); ?>'));
                }
                
            } catch (error) {
                console.error('下载操作出错:', error);
                alert('❌ <?php echo addslashes(Language::get('download_failed')); ?>: ' + error.message);
            } finally {
                // 恢复按钮状态
                const downloadBtn = document.querySelector('.download-btn-bulk');
                if (downloadBtn) {
                    downloadBtn.innerHTML = originalText;
                    downloadBtn.disabled = false;
                }
            }
        }
    };
    
    // 页面加载完成后初始化批量操作功能
    document.addEventListener('DOMContentLoaded', function() {
        bulkActions.init();
    });
</script>
<script src="theme_switcher.js"></script>

</body>
</html>
