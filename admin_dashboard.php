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

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// ============ AJAX 创建文件夹 ============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_create_folder'])) {
    file_put_contents("debug_log.txt", "收到 ajax_create_folder 请求\n", FILE_APPEND);

    $folder_name = trim($_POST['ajax_create_folder']);
    $creator_id = $_SESSION['user']['id'];

    if ($folder_name === '') {
        file_put_contents("debug_log.txt", "文件夹名称为空\n", FILE_APPEND);
        echo json_encode(['status' => 'empty_name']);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO folders (folder_name, creator_id, created_at) VALUES (?, ?, NOW())");
    $stmt->bind_param("si", $folder_name, $creator_id);

    if ($stmt->execute()) {
        file_put_contents("debug_log.txt", "文件夹创建成功\n", FILE_APPEND);
        echo json_encode(['status' => 'success']);
    } else {
        file_put_contents("debug_log.txt", "文件夹创建失败：" . $stmt->error . "\n", FILE_APPEND);
        echo json_encode(['status' => 'db_error']);
    }

    exit;
}

// ============ AJAX 创建群组 ============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_create_group'])) {
    file_put_contents("debug_log.txt", "收到 ajax_create_group 请求\n", FILE_APPEND);

    $group_name = trim($_POST['ajax_create_group']);
    $creator_id = $_SESSION['user']['id'];

    if ($group_name === '') {
        file_put_contents("debug_log.txt", "群组名称为空\n", FILE_APPEND);
        echo json_encode(['status' => 'empty_name']);
        exit;
    }

    function generateGroupCode($conn) {
        do {
            $code = strtoupper(substr(md5(mt_rand()), 0, 6));
            $stmt = $conn->prepare("SELECT COUNT(*) FROM `groups` WHERE join_code = ?");
            $stmt->bind_param("s", $code);
            $stmt->execute();
            $stmt->bind_result($count);
            $stmt->fetch();
            $stmt->close();
        } while ($count > 0);
        return $code;
    }

    $group_code = generateGroupCode($conn);
    file_put_contents("debug_log.txt", "生成的群组码：$group_code\n", FILE_APPEND);

    // 开始事务
    $conn->begin_transaction();
    
    try {
        // 插入群组
        $stmt = $conn->prepare("INSERT INTO `groups` (group_name, creator_id, join_code, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("sis", $group_name, $creator_id, $group_code);
        
        if (!$stmt->execute()) {
            throw new Exception("群组创建失败：" . $stmt->error);
        }
        
        $group_id = $conn->insert_id;
        $stmt->close();
        
        // 将创建者添加为群组成员
        $member_stmt = $conn->prepare("INSERT INTO group_members (group_id, user_id, is_admin, can_invite, can_edit_files, joined_at) VALUES (?, ?, 1, 1, 1, NOW())");
        $member_stmt->bind_param("ii", $group_id, $creator_id);
        
        if (!$member_stmt->execute()) {
            throw new Exception("添加群组成员失败：" . $member_stmt->error);
        }
        
        $member_stmt->close();
        
        // 提交事务
        $conn->commit();
        
        file_put_contents("debug_log.txt", "群组创建成功，ID: $group_id，创建者已添加为成员和管理员\n", FILE_APPEND);
        echo json_encode(['status' => 'success']);
        
    } catch (Exception $e) {
        // 回滚事务
        $conn->rollback();
        file_put_contents("debug_log.txt", "群组创建失败：" . $e->getMessage() . "\n", FILE_APPEND);
        echo json_encode(['status' => 'db_error', 'message' => $e->getMessage()]);
    }

    exit;
}

// 获取用户信息
$user_id = $_SESSION['user']['id'];
$uploader = $_SESSION['user']['username'];

// 获取数据
$recent_files = $conn->query("SELECT * FROM files WHERE folder_id IS NULL AND group_id IS NULL ORDER BY uploaded_at DESC LIMIT 5");
$folders_q = $conn->prepare("SELECT * FROM folders ORDER BY created_at DESC LIMIT 3");
$folders_q->execute();
$recent_folders = $folders_q->get_result();

$group_q = $conn->prepare("SELECT g.*, u.username AS creator_name FROM `groups` AS g JOIN `users` AS u ON g.creator_id = u.id ORDER BY g.created_at DESC LIMIT 3");
$group_q->execute();
$recent_groups = $group_q->get_result();

// 计算总文件大小
$total_size = 0;
$res = $conn->query("SELECT filepath FROM files");
while ($r = $res->fetch_assoc()) {
    if (file_exists($r['filepath'])) {
        $total_size += filesize($r['filepath']);
    }
}
$total_size_mb = round($total_size / (1024 * 1024), 2);

// 获取统计数据
$user_count = $conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'];

// 修复文件统计：使用UNION查询避免重复计算，包含所有文件源
try {
    $file_count_query = "
        SELECT COUNT(DISTINCT file_identifier) as total_count FROM (
            SELECT filename COLLATE utf8mb4_unicode_ci as file_identifier FROM files
            UNION
            SELECT file_name COLLATE utf8mb4_unicode_ci as file_identifier FROM folder_files
            UNION
                                SELECT filename COLLATE utf8mb4_unicode_ci as file_identifier FROM files WHERE group_id IS NOT NULL
        ) as combined_files
    ";
    $file_count_result = $conn->query($file_count_query);
    if (!$file_count_result) {
        throw new Exception("文件统计查询失败: " . $conn->error);
    }
    $file_count = $file_count_result->fetch_assoc()['total_count'];
    echo "<!-- 文件统计查询成功 -->\n";
} catch (Exception $e) {
    // 备用方案：使用更准确的查询
    try {
        // 先尝试使用UNION ALL然后去重（避免字符集问题）
        $backup_query = "
            SELECT COUNT(DISTINCT file_identifier) as total_count FROM (
                SELECT filename as file_identifier FROM files
                UNION ALL
                SELECT file_name as file_identifier FROM folder_files
                UNION ALL
                                    SELECT filename as file_identifier FROM files WHERE group_id IS NOT NULL
            ) as combined_files
        ";
        $backup_result = $conn->query($backup_query);
        if ($backup_result) {
            $file_count = $backup_result->fetch_assoc()['total_count'];
        } else {
            // 如果还是失败，使用files表的数量作为基础
            $file_count = $conn->query("SELECT COUNT(*) AS c FROM files")->fetch_assoc()['c'];
        }
    } catch (Exception $backup_e) {
        // 最后的备用方案
        $file_count = $conn->query("SELECT COUNT(*) AS c FROM files")->fetch_assoc()['c'];
    }
}

// 获取各表的单独统计（用于调试和显示）
try {
    $files_count = $conn->query("SELECT COUNT(*) AS c FROM files")->fetch_assoc()['c'];
    $folder_files_count = $conn->query("SELECT COUNT(*) AS c FROM folder_files")->fetch_assoc()['c'];
            $group_files_count = $conn->query("SELECT COUNT(*) AS c FROM files WHERE group_id IS NOT NULL")->fetch_assoc()['c'];
    $group_folders_count = $conn->query("SELECT COUNT(*) AS c FROM group_folders")->fetch_assoc()['c'];
    
    // 新增：统计通过群组文件夹存储的文件数量
    $group_folder_files_count = 0;
    try {
        $group_folder_files_query = "
            SELECT COUNT(*) as c FROM folder_files ff
            LEFT JOIN folders f ON ff.folder_id = f.id
            WHERE f.group_id IS NOT NULL
        ";
        $group_folder_files_result = $conn->query($group_folder_files_query);
        if ($group_folder_files_result) {
            $group_folder_files_count = $group_folder_files_result->fetch_assoc()['c'];
        }
    } catch (Exception $e) {
        $group_folder_files_count = 0;
    }
    
    // 新增：统计files表中直接关联群组的文件数量
    $files_group_files_count = 0;
    try {
        $files_group_query = "SELECT COUNT(*) as c FROM files WHERE group_id IS NOT NULL";
        $files_group_result = $conn->query($files_group_query);
        if ($files_group_result) {
            $files_group_files_count = $files_group_result->fetch_assoc()['c'];
        }
    } catch (Exception $e) {
        $files_group_files_count = 0;
    }
    
    echo "<!-- 各表统计查询成功 -->\n";
} catch (Exception $e) {
    $files_count = $folder_files_count = $group_files_count = $group_folders_count = $group_folder_files_count = 0;
}
?>

<!-- HTML部分请查看下一个段落 -->

<!DOCTYPE html>
<html lang="<?php echo Language::getCurrentLang(); ?>" data-theme="<?php echo $current_theme; ?>">
<head>
    <meta charset="UTF-8">
    <title>⚡ <?php echo Language::get('admin_dashboard'); ?> - <?php echo Language::get('cloud_system'); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link href="theme.css" rel="stylesheet">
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
        
        * { 
            box-sizing: border-box; 
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-primary);
            margin: 0;
            padding: 30px;
            color: var(--text-primary);
            overflow-x: hidden;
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
        
        /* 左上角按钮样式优化 - 强制覆盖所有可能的样式 */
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
        
        /* 确保通知和个人资料按钮容器正确显示 */
        .top-left-buttons-container .notification-container,
        .top-left-buttons-container .profile-container {
            position: static !important;
            top: auto !important;
            right: auto !important;
            left: auto !important;
            float: none !important;
            margin: 0 !important;
            transform: none !important;
            display: inline-block !important;
            z-index: 10001 !important;
        }
        
        /* 确保按钮本身正确显示 */
        .top-left-buttons-container .notification-btn,
        .top-left-buttons-container .profile-btn {
            position: static !important;
            top: auto !important;
            right: auto !important;
            left: auto !important;
            float: none !important;
            margin: 0 !important;
            transform: none !important;
            display: inline-block !important;
            z-index: 10001 !important;
            cursor: pointer !important;
            pointer-events: auto !important;
            opacity: 1 !important;
            visibility: visible !important;
            width: 50px !important;
            height: 50px !important;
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
        
        /* 管理员按钮：使用手册、设置、登出 */
        .button-row {
            display: flex;
            gap: 15px;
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
        
        h2, h3 { 
            margin-bottom: 10px; 
        }
        
        .top-bar { 
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 30px;
            clear: both;
            padding: 40px 0;
        }
        
        .top-bar h2 {
            font-size: 2.5em;
            font-weight: 700;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin: 0;
        }
        
        .stat-cards { 
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin: 40px 0;
        }
        
        .stat-card {
            background: var(--card-bg);
            padding: 30px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-soft);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: var(--transition);
            opacity: 0;
            animation: fadeInUp 0.6s ease forwards;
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
        
        .stat-card:hover::before {
            transform: scaleX(1);
        }
        
        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        
        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
            border-color: var(--primary-color);
        }

        .stat-card-static {
            cursor: default;
        }

        .stat-card-static:hover {
            transform: none;
            box-shadow: var(--shadow-soft);
            border-color: transparent;
        }

        .stat-card-static:hover::before {
            transform: scaleX(0);
        }
        
        .stat-icon {
            font-size: 48px;
            background: var(--info-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .stat-text {
            font-size: 16px;
            line-height: 1.5;
        }
        
        .stat-text strong {
            font-size: 24px;
            font-weight: 700;
            color: var(--text-primary);
            display: block;
            margin-bottom: 5px;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .upload-form {
            margin: 40px 0;
            padding: 30px;
            background: var(--card-bg);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-soft);
            border: 2px solid transparent;
            transition: var(--transition);
        }
        
        .upload-form:hover {
            border-color: var(--primary-color);
            box-shadow: var(--shadow-hover);
        }
        
        .upload-form button {
            background: var(--success-gradient);
            color: #fff;
            border: none;
            padding: 12px 20px;
            border-radius: 12px;
            font-weight: 600;
            margin-right: 15px;
            box-shadow: var(--shadow-soft);
            transition: var(--transition);
            cursor: pointer;
        }
        
        .upload-form button:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 50px 0 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--border-color);
        }
        
        .section-header h3 {
            font-size: 1.8em;
            font-weight: 600;
            color: var(--text-primary);
            margin: 0;
        }
        
        .section-header a, .section-header button {
            text-decoration: none;
            color: var(--link-color);
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 20px;
            background: var(--primary-gradient);
            color: white;
            transition: var(--transition);
        }
        
        .section-header a:hover, .section-header button:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }
        
        .folder-container, .file-preview-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .folder-card, .file-card {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 25px;
            text-align: center;
            box-shadow: var(--shadow-soft);
            transition: var(--transition);
            cursor: pointer;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }
        
        .folder-card::before, .file-card::before {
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
        
        .folder-card:hover::before, .file-card:hover::before {
            transform: scaleX(1);
        }
        
        .folder-card:hover, .file-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-hover);
            border-color: var(--secondary-color);
        }
        
        .folder-icon, .file-icon {
            font-size: 48px;
            margin-bottom: 15px;
            display: block;
        }
        
        .folder-card div, .file-card a {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 14px;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
            margin-bottom: 8px;
        }
        
        .file-card img.preview-img {
            margin-top: 15px;
            max-width: 120px;
            border-radius: 12px;
            cursor: pointer;
            transition: var(--transition);
            box-shadow: var(--shadow-soft);
        }
        
        .file-card img.preview-img:hover {
            transform: scale(1.1);
            box-shadow: var(--shadow-hover);
        }
        
        #imgModal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(10px);
            align-items: center;
            justify-content: center;
        }
        
        #imgModal img {
            max-width: 90%;
            max-height: 90%;
            border-radius: 16px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5);
        }
        
        .modal {
            display: none !important;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: var(--card-bg, #ffffff);
            padding: 35px;
            border-radius: var(--border-radius, 20px);
            box-shadow: var(--shadow-hover, 0 20px 40px rgba(0, 0, 0, 0.15));
            z-index: 2100;
            border: 1px solid var(--border-color, #e0e0e0);
            min-width: 400px;
        }
        
        .modal.show {
            display: block !important;
        }
        
        #overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(8px);
            z-index: 2000;
        }
        
        .modal input {
            width: 100%;
            padding: 15px;
            margin-top: 20px;
            border: 2px solid var(--border-color);
            border-radius: 12px;
            font-size: 16px;
            background: var(--input-bg);
            color: var(--text-primary);
            transition: var(--transition);
        }
        
        .modal input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }
        
        .modal button {
            margin-top: 20px;
            padding: 12px 20px;
            border: none;
            border-radius: 12px;
            background: var(--success-gradient);
            color: #fff;
            cursor: pointer;
            font-weight: 600;
            box-shadow: var(--shadow-soft);
            transition: var(--transition);
            margin-right: 10px;
        }
        
        .modal button:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }
        
        /* 上传文件弹窗样式 */
        #uploadModal {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: var(--card-bg);
            padding: 35px;
            border-radius: var(--border-radius);
            z-index: 2100;
            box-shadow: var(--shadow-hover);
            width: 90%;
            max-width: 550px;
            animation: slideIn 0.3s ease;
            font-family: 'Poppins', sans-serif;
            border: 1px solid var(--border-color);
        }

        #uploadModal h3 {
            margin-top: 0;
            font-size: 22px;
            margin-bottom: 25px;
            color: var(--text-primary);
            font-weight: 600;
        }

        #uploadModal label {
            font-weight: 600;
            font-size: 16px;
            display: block;
            margin-top: 20px;
            color: var(--text-primary);
        }

        #uploadModal input[type="file"] {
            margin-top: 10px;
            padding: 12px;
            border: 2px solid var(--border-color);
            border-radius: 12px;
            background: var(--input-bg);
            width: 100%;
            transition: var(--transition);
        }

        #uploadModal input[type="file"]:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }

        #uploadModal input[type="checkbox"] {
            margin-right: 8px;
        }

        #uploadModal .group-list {
            max-height: 150px;
            overflow-y: auto;
            background: var(--input-bg);
            padding: 15px;
            border-radius: 12px;
            border: 2px solid var(--border-color);
            margin-top: 15px;
        }

        #uploadModal hr {
            border: none;
            border-top: 2px solid var(--border-color);
            margin: 20px 0;
        }

        #uploadModal button {
            margin-top: 25px;
            padding: 12px 20px;
            border: none;
            border-radius: 12px;
            background: var(--success-gradient);
            color: #fff;
            cursor: pointer;
            font-weight: 600;
            box-shadow: var(--shadow-soft);
            transition: var(--transition);
            margin-right: 15px;
        }

        #uploadModal button:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        /* 功能操作按钮 */
        .action-buttons {
            display: flex;
            gap: 15px;
            margin: 40px 0;
            flex-wrap: wrap;
            justify-content: center;
        }

        .action-btn {
            background: var(--success-gradient);
            color: #fff;
            border: none;
            padding: 15px 25px;
            border-radius: 15px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            box-shadow: var(--shadow-soft);
            transition: var(--transition);
            text-decoration: none;
            display: inline-block;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .action-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--warning-gradient);
            transform: scaleX(0);
            transition: var(--transition);
        }

        .action-btn:hover::before {
            transform: scaleX(1);
        }

        .action-btn:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
            border-color: var(--warning-color);
        }

        .action-btn.folder {
            background: var(--success-gradient);
        }

        .action-btn.group {
            background: var(--warning-gradient);
        }

        .action-btn.upload {
            background: var(--info-gradient);
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-60px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* 响应式设计 */
        @media (max-width: 768px) {
            body {
                padding: 20px;
            }
            
            .top-bar h2 {
                font-size: 2em;
            }
            
            .stat-cards {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .folder-container, .file-preview-container {
                grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
                gap: 15px;
            }
            
            .action-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .action-btn {
                width: 100%;
                max-width: 300px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 15px;
            }
            
            .top-bar h2 {
                font-size: 1.8em;
            }
            
            .stat-card {
                padding: 25px 20px;
            }
            
            .folder-card, .file-card {
                padding: 20px 15px;
            }
        }
    </style>
</head>
<body>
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
            <!-- 管理员按钮：使用手册、设置、登出 -->
            <div class="button-row">
                <div class="button-wrapper">
                    <?php include 'user_manual_button.php'; ?>
                </div>
                <button type="button" class="settings-btn" onclick="openSettingsModal()">
                    ⚙️ <?php echo Language::get('settings'); ?>
                </button>
                <a href="logout.php" class="logout-btn">
                    🚪 <?php echo Language::get('logout'); ?>
                </a>
            </div>
        </div>
    </div>

    <!-- 全局搜索已移除 -->

    <div class="top-bar">
        <h2>⚡ <?php echo Language::get('admin_dashboard'); ?></h2>
    </div>

    <!-- 统计卡片 -->
    <div class="stat-cards">
        <div class="stat-card" onclick="location.href='all_users.php'" style="cursor: pointer;">
            <div class="stat-icon">👥</div>
            <div class="stat-text">
                <strong><?= $user_count ?></strong>
                <div><?php echo Language::get('total_users'); ?></div>
            </div>
        </div>

        <div class="stat-card stat-card-static">
            <div class="stat-icon">📀</div>
            <div class="stat-text">
                <strong><?= $file_count ?></strong>
                <div><?php echo Language::get('total_files'); ?></div>
                <small style="font-size: 11px; opacity: 0.8;">
                    files: <?= $files_count ?? 0 ?> | folder_files: <?= $folder_files_count ?? 0 ?> | group_files: <?= $group_files_count ?? 0 ?>
                </small>
            </div>
        </div>
        
        <div class="stat-card stat-card-static">
            <div class="stat-icon">👥</div>
            <div class="stat-text">
                <strong><?= ($group_files_count ?? 0) + ($group_folder_files_count ?? 0) + ($files_group_files_count ?? 0) ?></strong>
                <div><?php echo Language::get('group_related_files_count'); ?></div>
                <small style="font-size: 11px; opacity: 0.8;">
                    <?php echo sprintf(Language::get('group_folders_count_label'), $group_folders_count ?? 0); ?>
                </small>
                <div style="margin-top: 5px; font-size: 10px; color: #4facfe;">
                    <?php echo sprintf(Language::get('group_files_breakdown'), $group_files_count ?? 0, $group_folder_files_count ?? 0, $files_group_files_count ?? 0); ?>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">📦</div>
            <div class="stat-text">
                <strong><?= $total_size_mb ?> <?php echo Language::get('mb'); ?></strong>
                <div><?php echo Language::get('occupied_space'); ?></div>
            </div>
        </div>
    </div>



    <!-- 操作按钮已移至顶部 -->

    <!-- 上传文件弹窗 -->
    <div id="uploadModal" class="modal" onclick="closeOnOverlayClick(event)">
        <div class="modal-content" style="background: var(--card-bg); border-radius: 18px; padding: 30px; max-width: 500px; margin: 80px auto; box-shadow: var(--card-shadow); animation: slideIn 0.3s ease-out;" onclick="event.stopPropagation()">
            <span class="modal-close" onclick="closeUploadModal()" style="float: right; font-size: 22px; font-weight: bold; color: var(--text-secondary); cursor: pointer;">&times;</span>
            <h3 style="margin-top: 0; margin-bottom: 20px;">📤 <?php echo Language::get('upload_file'); ?></h3>
            <form action="upload.php" method="POST" enctype="multipart/form-data" onsubmit="return validateUpload()">
                <label><?php echo Language::get('select_files'); ?>：</label>
                <input type="file" name="files[]" id="uploadFiles" multiple required style="margin-top: 8px; padding: 6px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--input-bg); width: 100%;">

                <label style="margin-top: 16px;"><?php echo Language::get('upload_method'); ?>：</label>
                <select name="upload_type" id="uploadType" onchange="toggleGroupSelection()" required style="width: 100%; padding: 10px; border-radius: 10px; border: 1px solid var(--border-color);">
                    <option value="normal"><?php echo Language::get('normal_upload'); ?></option>
                    <option value="group"><?php echo Language::get('upload_to_group'); ?></option>
                </select>

                <div id="groupSelectContainer" style="margin-top: 10px; display: none;">
                    <label><?php echo Language::get('select_groups_multi'); ?>：</label>
                    <select name="group_ids[]" multiple size="5" style="width: 100%; padding: 8px; border-radius: 10px; border: 1px solid var(--border-color);">
                        <?php
                        $group_stmt = $conn->prepare("SELECT id, group_name FROM `groups`");
                        $group_stmt->execute();
                        $groups = $group_stmt->get_result();
                        while ($g = $groups->fetch_assoc()):
                        ?>
                            <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['group_name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div style="margin-top: 20px;">
                    <button type="submit" style="padding: 10px 16px; border: none; border-radius: 10px; background: linear-gradient(135deg, #4a90e2, #007bff); color: #fff; font-weight: 600; box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3); margin-right: 10px;">✅ <?php echo Language::get('upload'); ?></button>
                    <button type="button" onclick="closeUploadModal()" style="padding: 10px 16px; border: none; border-radius: 10px; background: linear-gradient(135deg, #ff6a6a, #ff9a9e); color: #fff; font-weight: 600; box-shadow: 0 4px 12px rgba(255, 100, 100, 0.3);">❌ <?php echo Language::get('cancel'); ?></button>
                </div>
            </form>
        </div>
    </div>

    <!-- overlay 添加 -->
    <div id="overlay"></div>

    <!-- 功能操作按钮 -->
    <div class="action-buttons">
        <a href="check_orphaned_files.php" class="action-btn" style="background: var(--warning-gradient);">
            🔍 <?php echo Language::get('filesystem_check'); ?>
        </a>
    </div>

    <!-- 最近文件夹 -->
    <div class="section-header">
        <h3>📂 <?php echo Language::get('recent_folders'); ?></h3>
        <a href="all_folders.php"><?php echo Language::get('all_folders'); ?> ➤</a>
    </div>
    <div class="folder-container">
        <?php while ($f = $recent_folders->fetch_assoc()): ?>
            <div class="folder-card" onclick="location.href='folder_view.php?folder_id=<?= $f['id'] ?>'">
                <div class="folder-icon">📁</div>
                <div><?= htmlspecialchars($f['folder_name']) ?></div>
            </div>
        <?php endwhile; ?>
    </div>

    <!-- 最近群组 -->
    <div class="section-header" style="margin-top: 40px;">
        <h3>👥 <?php echo Language::get('recent_groups'); ?></h3>
        <a href="all_groups.php" style="font-weight: bold; color: var(--link-color);"><?php echo Language::get('all_groups'); ?> ➤</a>
    </div>
    <div class="folder-container">
        <?php while ($g = $recent_groups->fetch_assoc()): ?>
            <div class="folder-card" onclick="location.href='group_view.php?group_id=<?= $g['id'] ?>'">
                <div class="folder-icon">👥</div>
                <div>
                    <?= htmlspecialchars($g['group_name']) ?><br>
                    <small style="color: var(--text-secondary);"><?= Language::get('by') ?> <?= htmlspecialchars($g['creator_name']) ?></small>
                </div>
            </div>
        <?php endwhile; ?>
    </div>

    <!-- 最近文件 -->
    <div class="section-header" style="margin-top: 40px;">
        <h3>📄 <?php echo Language::get('recent_uploads'); ?></h3>
        <a href="all_files.php"><?php echo Language::get('all_files'); ?> ➤</a>
    </div>
    <div class="file-preview-container">
        <?php while ($r = $recent_files->fetch_assoc()):
            $ext = strtolower(pathinfo($r['filename'], PATHINFO_EXTENSION));
            $is_img = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
            $file_url = htmlspecialchars($r['filepath']);
            $uploader = htmlspecialchars($r['uploader'] ?? Language::get('unknown'));
            $time = htmlspecialchars($r['uploaded_at']);
        ?>
            <div class="file-card">
                <div class="file-icon"><?= $is_img ? '🖼️' : '📄' ?></div>
                <a href="<?= $file_url ?>" target="_blank" title="<?= $r['filename'] ?>">
                    <?= htmlspecialchars(mb_strimwidth($r['filename'], 0, 16, '...')) ?>
                </a>
                <?php if ($is_img): ?>
                    <img class="preview-img" src="<?= $file_url ?>" onclick="showImage(this.src)">
                <?php endif; ?>
                <div style="font-size: 12px; color: var(--text-secondary); margin-top: 6px;">
                    <?= $uploader ?><br><?= $time ?>
                </div>
            </div>
        <?php endwhile; ?>
    </div>


    <!-- 图片预览弹窗 -->
    <div id="imgModal">
        <img id="modalImage">
    </div>

    <!-- 文件统计详情弹窗 -->
    <div id="fileStatsModal" class="modal">
        <div class="modal-content" style="background: var(--card-bg); border-radius: 18px; padding: 30px; max-width: 600px; margin: 80px auto; box-shadow: var(--card-shadow); animation: slideIn 0.3s ease-out;" onclick="event.stopPropagation()">
            <span class="modal-close" onclick="closeFileStatsModal()" style="float: right; font-size: 22px; font-weight: bold; color: var(--text-secondary); cursor: pointer;">&times;</span>
            <h3 style="margin-top: 0; margin-bottom: 20px;">📊 <?php echo Language::get('file_stats_detail'); ?></h3>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-bottom: 20px;">
                <div style="background: linear-gradient(135deg, #4facfe, #00f2fe); color: white; padding: 20px; border-radius: 12px; text-align: center;">
                    <div style="font-size: 2rem; font-weight: bold;"><?= $file_count ?></div>
                    <div><?php echo Language::get('total_files'); ?></div>
                </div>
                <div style="background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 20px; border-radius: 12px; text-align: center;">
                    <div style="font-size: 2rem; font-weight: bold;"><?= $files_count ?></div>
                    <div><?php echo Language::get('files_table_count'); ?></div>
                </div>
                <div style="background: linear-gradient(135deg, #f093fb, #f5576c); color: white; padding: 20px; border-radius: 12px; text-align: center;">
                    <div style="font-size: 2rem; font-weight: bold;"><?= $folder_files_count ?></div>
                    <div><?php echo Language::get('folder_files_table_count'); ?></div>
                </div>
                <div style="background: linear-gradient(135deg, #43e97b, #38f9d7); color: white; padding: 20px; border-radius: 12px; text-align: center;">
                    <div style="font-size: 2rem; font-weight: bold;"><?= $group_files_count ?></div>
                    <div><?php echo Language::get('files_table_group_files_count'); ?></div>
                </div>
            </div>
            
            <div style="background: #f8f9fa; padding: 15px; border-radius: 10px; margin-bottom: 20px;">
                <h4 style="margin: 0 0 10px 0; color: #495057;">📋 <?php echo Language::get('stats_notes'); ?></h4>
                <ul style="margin: 0; padding-left: 20px; color: #6c757d;">
                    <li><strong><?php echo Language::get('total_files'); ?></strong>: <?php echo Language::get('total_files_desc'); ?></li>
                    <li><strong><?php echo Language::get('files_table_count'); ?></strong>: <?php echo Language::get('files_table_count_desc'); ?></li>
                    <li><strong><?php echo Language::get('folder_files_table_count'); ?></strong>: <?php echo Language::get('folder_files_table_count_desc'); ?></li>
                    <li><strong><?php echo Language::get('files_table_group_files_count'); ?></strong>: <?php echo Language::get('files_table_group_files_count_desc'); ?></li>
                    <li><strong><?php echo Language::get('note'); ?></strong>: <?php echo Language::get('stats_duplicate_note'); ?></li>
                </ul>
            </div>
            
            <button onclick="closeFileStatsModal()" style="width: 100%; padding: 12px; border: none; border-radius: 10px; background: linear-gradient(135deg, #4a90e2, #007bff); color: white; font-weight: 600; cursor: pointer;">✅ <?php echo Language::get('close'); ?></button>
        </div>
    </div>

    <!-- 群组统计详情弹窗 -->
    <div id="groupStatsModal" class="modal">
        <div class="modal-content" style="background: var(--card-bg); border-radius: 18px; padding: 30px; max-width: 700px; margin: 80px auto; box-shadow: var(--card-shadow); animation: slideIn 0.3s ease-out;" onclick="event.stopPropagation()">
            <span class="modal-close" onclick="closeGroupStatsModal()" style="float: right; font-size: 22px; font-weight: bold; color: var(--text-secondary); cursor: pointer;">&times;</span>
            <h3 style="margin-top: 0; margin-bottom: 20px;">👥 <?php echo Language::get('group_stats_detail'); ?></h3>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px;">
                <div style="background: linear-gradient(135deg, #43e97b, #38f9d7); color: white; padding: 20px; border-radius: 12px; text-align: center;">
                    <div style="font-size: 2rem; font-weight: bold;"><?= ($group_files_count ?? 0) + ($files_group_files_count ?? 0) ?></div>
                    <div><?php echo Language::get('total_group_files'); ?></div>
                    <small style="font-size: 12px; opacity: 0.9;"><?php echo Language::get('includes_files_table_group_files'); ?></small>
                </div>
                <div style="background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 20px; border-radius: 12px; text-align: center;">
                    <div style="font-size: 2rem; font-weight: bold;"><?= $group_folders_count ?></div>
                    <div><?php echo Language::get('total_group_folders'); ?></div>
                </div>
            </div>
            
            <?php
            // 获取群组详细信息（包含files表中的群组文件）
            $groups_info = $conn->query("
                SELECT 
                    g.id, 
                    g.group_name, 
                    COUNT(DISTINCT f.id) as file_count,
                    COUNT(DISTINCT gfold.id) as folder_count
                FROM `groups` g
                LEFT JOIN files f ON g.id = f.group_id
                LEFT JOIN group_folders gfold ON g.id = gfold.group_id
                GROUP BY g.id, g.group_name
                ORDER BY file_count DESC, folder_count DESC
                LIMIT 10
            ");
            ?>
            
            <div style="background: #f8f9fa; padding: 15px; border-radius: 10px; margin-bottom: 20px;">
                <h4 style="margin: 0 0 15px 0; color: #495057;">📊 <?php echo Language::get('group_detail_stats_top10'); ?></h4>
                <div style="max-height: 300px; overflow-y: auto;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: #e9ecef; font-weight: bold;">
                                <th style="padding: 8px; text-align: left; border-bottom: 2px solid #dee2e6;"><?php echo Language::get('group_name'); ?></th>
                                <th style="padding: 8px; text-align: center; border-bottom: 2px solid #dee2e6;"><?php echo Language::get('files_count'); ?></th>
                                <th style="padding: 8px; text-align: center; border-bottom: 2px solid #dee2e6;"><?php echo Language::get('folders_count'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($groups_info): while ($group = $groups_info->fetch_assoc()): ?>
                            <tr style="border-bottom: 1px solid #dee2e6;">
                                <td style="padding: 8px;"><?= htmlspecialchars($group['group_name']) ?></td>
                                <td style="padding: 8px; text-align: center;"><?= $group['file_count'] ?></td>
                                <td style="padding: 8px; text-align: center;"><?= $group['folder_count'] ?></td>
                            </tr>
                            <?php endwhile; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div style="background: #fff3cd; padding: 15px; border-radius: 10px; margin-bottom: 20px; border-left: 4px solid #ffc107;">
                <h4 style="margin: 0 0 10px 0; color: #856404;">💡 <?php echo Language::get('description'); ?></h4>
                <ul style="margin: 0; padding-left: 20px; color: #856404;">
                    <li><strong><?php echo Language::get('group_files'); ?></strong>: <?php echo Language::get('group_files_note'); ?></li>
                    <li><strong><?php echo Language::get('group_folders'); ?></strong>: <?php echo Language::get('group_folders_note'); ?></li>
                    <li><strong><?php echo Language::get('stats_scope'); ?></strong>: <?php echo Language::get('stats_scope_note'); ?></li>
                    <li><strong><?php echo Language::get('file_stats'); ?></strong>: <?php echo Language::get('group_file_stats_note'); ?></li>
                </ul>
            </div>
            
            <button onclick="closeGroupStatsModal()" style="width: 100%; padding: 12px; border: none; border-radius: 10px; background: linear-gradient(135deg, #43e97b, #38f9d7); color: white; font-weight: 600; cursor: pointer;">✅ <?php echo Language::get('close'); ?></button>
        </div>
    </div>

    <script>
        console.log('JavaScript开始加载');
        

        function validateUpload() {
            const files = document.getElementById('uploadFiles').files;
            if (files.length === 0) {
                alert('<?php echo addslashes(Language::get('please_select_at_least_one_file')); ?>');
                return false;
            }
            return true;
        }
        
        function showImage(src) {
            let m = document.getElementById('imgModal');
            document.getElementById('modalImage').src = src;
            m.style.display = 'flex';
        }
        
        function toggleGroupSelection() {
            const type = document.getElementById('uploadType').value;
            document.getElementById('groupSelectContainer').style.display = (type === 'group') ? 'block' : 'none';
        }
        
        function showFileStats() {
            console.log('Opening file stats modal');
            document.getElementById('overlay').style.display = 'block';
            document.getElementById('fileStatsModal').classList.add('show');
        }
        
        function closeFileStatsModal() {
            console.log('Closing file stats modal');
            document.getElementById('overlay').style.display = 'none';
            document.getElementById('fileStatsModal').classList.remove('show');
        }

        function showGroupStats() {
            console.log('Opening group stats modal');
            document.getElementById('overlay').style.display = 'block';
            document.getElementById('groupStatsModal').classList.add('show');
        }
        
        function closeGroupStatsModal() {
            console.log('Closing group stats modal');
            document.getElementById('overlay').style.display = 'none';
            document.getElementById('groupStatsModal').classList.remove('show');
        }
        
        
        // 页面加载完成后的调试信息
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Admin dashboard loaded');
        });
        
        // 图片弹窗点击事件
        document.getElementById('imgModal').onclick = function(e) {
            if (e.target.id === 'imgModal') {
                e.target.style.display = 'none';
            }
        };
        
        // 点击overlay关闭弹窗
        document.getElementById('overlay').addEventListener('click', function() {
            closeFileStatsModal();
            closeGroupStatsModal();
        });
        
        console.log('JavaScript加载完成');
    </script>

    <!-- 引入主题切换器 -->
    <script src="theme_switcher.js"></script>
</body>
</html>
