<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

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

$group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
if ($group_id <= 0) die("\u7fa4\u7ec4\u4e0d\u5b58\u5728");

// 检测是否为访客模式
$isGuest = isset($_GET['guest']) && $_GET['guest'] == '1';

// 判断是否为群主或管理员
$isGroupAdmin = false;
$canInvite = false;
$canEditFiles = false;
$isGroupOwner = false;

if (!$isGuest) {
    $checkAdmin = $conn->prepare("SELECT is_admin, can_invite, can_edit_files FROM group_members WHERE group_id = ? AND user_id = ?");
    $checkAdmin->bind_param("ii", $group_id, $user_id);
    $checkAdmin->execute();
    $res = $checkAdmin->get_result();
    $memberInfo = $res->fetch_assoc();
    $isGroupAdmin = ($memberInfo && intval($memberInfo['is_admin']) === 1) ? true : false;
    $canInvite = ($memberInfo && intval($memberInfo['can_invite']) === 1) ? true : false;
    $canEditFiles = ($memberInfo && intval($memberInfo['can_edit_files']) === 1) ? true : false;

    // 检查是否为群主
    if ($group_id > 0) {
        $ownerCheck = $conn->prepare("SELECT creator_id FROM `groups` WHERE id = ?");
        $ownerCheck->bind_param("i", $group_id);
        $ownerCheck->execute();
        $ownerResult = $ownerCheck->get_result()->fetch_assoc();
        $isGroupOwner = ($ownerResult && $ownerResult['creator_id'] == $user_id) ? true : false;
    }
}

// 处理文件上传（访客模式下禁用）
if (!$isGuest && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_file_btn']) && isset($_FILES['file_upload'])) {
    $upload_dir = "uploads/group_files/";
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

    foreach ($_FILES['file_upload']['name'] as $index => $filename) {
        if ($_FILES['file_upload']['error'][$index] === UPLOAD_ERR_OK) {
            $tmp_path = $_FILES['file_upload']['tmp_name'][$index];
            $filename_clean = basename($filename);
            $save_name = uniqid('file_') . '_' . $filename_clean;
            $filepath = $upload_dir . $save_name;

            if (move_uploaded_file($tmp_path, $filepath)) {
                $insert = $conn->prepare("INSERT INTO files (filename, filepath, group_id, uploader) VALUES (?, ?, ?, ?)");
                $insert->bind_param("ssii", $filename_clean, $filepath, $group_id, $user_id);
                $insert->execute();
            }
        }
    }

    header("Location: group_view.php?group_id={$group_id}");
    exit();
}

// 处理创建文件夹（访客模式下禁用）
if (!$isGuest && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_folder_btn']) && isset($_POST['folder_name'])) {
    $folder_name = trim($_POST['folder_name']);
    
    if (!empty($folder_name)) {
        // 检查文件夹名称是否已存在
        $check_stmt = $conn->prepare("SELECT id FROM group_folders WHERE group_id = ? AND name = ?");
        $check_stmt->bind_param("is", $group_id, $folder_name);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows === 0) {
            // 创建新文件夹
            $create_stmt = $conn->prepare("INSERT INTO group_folders (group_id, name, created_by, created_at) VALUES (?, ?, ?, NOW())");
            $create_stmt->bind_param("isi", $group_id, $folder_name, $user_id);
            
            if ($create_stmt->execute()) {
                // 创建成功，重定向到当前页面
                header("Location: group_view.php?group_id={$group_id}&folder_created=1");
                exit();
            } else {
                $folder_error = "创建文件夹失败: " . $conn->error;
            }
            $create_stmt->close();
        } else {
            $folder_error = "文件夹名称已存在，请使用其他名称";
        }
        $check_stmt->close();
    } else {
        $folder_error = "请输入文件夹名称";
    }
}

// 获取最新文件夹（在创建文件夹逻辑之后执行）
  // 获取群组信息
  $stmt = $conn->prepare("
      SELECT g.group_name, g.join_code, u.username AS creator_name, g.created_at, g.group_photo 
      FROM `groups` g 
      JOIN users u ON g.creator_id = u.id 
      WHERE g.id = ?
  ");
  $stmt->bind_param("i", $group_id);
  $stmt->execute();
  $group = $stmt->get_result()->fetch_assoc();
  if (!$group) die("群组不存在");

  // 获取群组文件（统一使用files表）
  $all_files = [];
  
  // 查询 files 表中的群组文件
  $fstmt = $conn->prepare("SELECT id, filename, filepath, uploaded_at, 'files' as source FROM files WHERE group_id = ? ORDER BY uploaded_at DESC");
  $fstmt->bind_param("i", $group_id);
  $fstmt->execute();
  $files_result = $fstmt->get_result();
  
  while ($file = $files_result->fetch_assoc()) {
      $all_files[] = $file;
  }
  
  // 按上传时间排序（最新的在前面）
  usort($all_files, function($a, $b) {
      $time_a = strtotime($a['uploaded_at']);
      $time_b = strtotime($b['uploaded_at']);
      return $time_b - $time_a;
  });
  
  // 只取前5个文件
  $all_files = array_slice($all_files, 0, 5);
  
  $files = new ArrayObject($all_files);

  // 获取成员
  $mstmt = $conn->prepare("SELECT u.id AS user_id, u.username FROM group_members gm JOIN users u ON gm.user_id = u.id WHERE gm.group_id = ?");
  $mstmt->bind_param("i", $group_id);
  $mstmt->execute();
  $membersList = $mstmt->get_result()->fetch_all(MYSQLI_ASSOC);

  $memberCount = count($membersList);
  
  // 获取总文件数（统一使用files表）
  $total_files_stmt = $conn->prepare("SELECT COUNT(*) as total_count FROM files WHERE group_id = ?");
  $total_files_stmt->bind_param("i", $group_id);
  $total_files_stmt->execute();
  $total_files_result = $total_files_stmt->get_result();
  $fileCount = $total_files_result->fetch_assoc()['total_count'];
  
  $dashboardLink = 'all_groups.php';
  
  // 获取最新文件夹（在创建文件夹逻辑之后执行）
  $folderStmt = $conn->prepare("SELECT name, created_at FROM group_folders WHERE group_id = ? ORDER BY created_at DESC LIMIT 3");
  $folderStmt->bind_param("i", $group_id);
  $folderStmt->execute();
  $recentFolders = $folderStmt->get_result()->fetch_all(MYSQLI_ASSOC);
  ?>

  <!-- HTML 和 CSS 保持不变（你之前提供的部分） -->
  <!-- 请继续使用你原先写的 HTML 结构和 CSS 样式，无需重复 -->

<!DOCTYPE html>
<html lang="<?php echo Language::getCurrentLang(); ?>" data-theme="<?php echo $current_theme; ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>⚡ <?php echo Language::get('group_details'); ?> - <?= htmlspecialchars($group['group_name']) ?></title>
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
      max-width: 1400px;
      margin: 0 auto;
      animation: fadeInUp 0.8s ease-out;
    }

    /* 顶部导航栏 */
    .top-nav {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 50px;
      padding: 30px 0;
    }

    .back-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: var(--gradient-secondary);
      color: var(--button-text);
      padding: 12px 24px;
      border-radius: 12px;
      text-decoration: none;
      font-weight: 500;
      box-shadow: var(--shadow-medium);
      transition: all 0.3s ease;
      border: 1px solid var(--border-color);
    }

    .back-btn:hover {
      transform: translateY(-2px);
      box-shadow: var(--shadow-large);
    }

    .action-buttons {
      display: flex;
      gap: 20px;
      flex-wrap: wrap;
    }

    .btn-primary {
      background: var(--gradient-primary);
      color: var(--button-text);
      padding: 16px 28px;
      border: none;
      border-radius: 14px;
      font-weight: 500;
      cursor: pointer;
      transition: all 0.3s ease;
      box-shadow: var(--shadow-medium);
      display: inline-flex;
      align-items: center;
      gap: 12px;
      text-decoration: none;
      font-size: 15px;
      min-width: 140px;
      justify-content: center;
    }

    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: var(--shadow-large);
    }

    /* 群组信息卡片 */
    .group-header {
      background: var(--card-bg);
      border-radius: 24px;
      padding: 50px 40px;
      margin-bottom: 60px;
      box-shadow: var(--shadow-card);
      border: 1px solid var(--border-color);
      position: relative;
      overflow: hidden;
    }

    .group-header::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 5px;
      background: var(--gradient-primary);
    }

    .group-info {
      display: flex;
      align-items: flex-start;
      gap: 30px;
      margin-bottom: 40px;
    }

    .group-photo {
      width: 100px;
      height: 100px;
      border-radius: 20px;
      object-fit: cover;
      box-shadow: var(--shadow-medium);
      border: 3px solid var(--border-color);
      flex-shrink: 0;
    }

    .group-details h1 {
      font-size: 32px;
      font-weight: 600;
      color: var(--text-primary);
      margin-bottom: 16px;
      line-height: 1.2;
    }

    .group-meta {
      color: var(--text-secondary);
      font-size: 15px;
      line-height: 1.8;
    }

    .group-meta div {
      margin-bottom: 8px;
    }

    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 30px;
      margin-top: 40px;
    }

    .stat-card {
      background: var(--gradient-card);
      border-radius: 20px;
      padding: 30px 25px;
      text-align: center;
      box-shadow: var(--shadow-light);
      border: 1px solid var(--border-color);
      transition: all 0.3s ease;
      animation: slideInUp 0.6s ease-out;
    }

    .stat-card:hover {
      transform: translateY(-5px);
      box-shadow: var(--shadow-large);
    }

    .stat-icon {
      font-size: 32px;
      margin-bottom: 15px;
    }

    .stat-number {
      font-size: 28px;
      font-weight: 700;
      color: var(--accent-color);
      margin-bottom: 8px;
    }

    .stat-label {
      font-size: 15px;
      color: var(--text-secondary);
      font-weight: 500;
    }

    /* 内容区域 */
    .content-grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 50px;
    }

    .section {
      background: var(--card-bg);
      border-radius: 24px;
      padding: 40px;
      box-shadow: var(--shadow-card);
      border: 1px solid var(--border-color);
      animation: fadeInUp 0.8s ease-out;
    }

    .section-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 35px;
      padding-bottom: 20px;
      border-bottom: 2px solid var(--border-color);
    }

    .section-title {
      font-size: 24px;
      font-weight: 600;
      color: var(--text-primary);
      display: flex;
      align-items: center;
      gap: 15px;
    }

    .section-link {
      color: var(--accent-color);
      text-decoration: none;
      font-weight: 500;
      transition: all 0.3s ease;
      font-size: 15px;
      padding: 8px 16px;
      border-radius: 8px;
      background: rgba(var(--accent-rgb), 0.1);
    }

    .section-link:hover {
      color: var(--accent-hover);
      background: rgba(var(--accent-rgb), 0.2);
      transform: translateX(5px);
    }

    /* 文件和成员网格 */
    .items-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
      gap: 30px;
    }

    .item-card {
      background: var(--gradient-card);
      border-radius: 20px;
      padding: 30px 25px;
      text-align: center;
      box-shadow: var(--shadow-light);
      border: 1px solid var(--border-color);
      transition: all 0.3s ease;
      cursor: pointer;
      min-height: 200px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
    }

    .item-card:hover {
      transform: translateY(-8px);
      box-shadow: var(--shadow-large);
    }

    .file-icon {
      font-size: 48px;
      margin-bottom: 20px;
      color: var(--accent-color);
    }

    .file-image {
      width: 100%;
      height: 120px;
      object-fit: cover;
      border-radius: 16px;
      margin-bottom: 20px;
      cursor: pointer;
      box-shadow: var(--shadow-light);
    }

    .item-title {
      font-weight: 500;
      color: var(--text-primary);
      margin-bottom: 12px;
      word-break: break-word;
      font-size: 16px;
      line-height: 1.4;
    }

    .item-meta {
      font-size: 14px;
      color: var(--text-secondary);
      margin-top: auto;
    }

    /* 弹窗样式 */
    .modal-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.6);
      backdrop-filter: blur(10px);
      display: none;
      justify-content: center;
      align-items: center;
      z-index: 1000;
      animation: fadeIn 0.3s ease;
    }

    .modal {
      background: var(--card-bg);
      border-radius: 20px;
      padding: 30px;
      width: 90%;
      max-width: 500px;
      box-shadow: var(--shadow-large);
      border: 1px solid var(--border-color);
      animation: scaleIn 0.3s ease;
      position: relative;
    }

    .modal-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 25px;
      padding-bottom: 15px;
      border-bottom: 2px solid var(--border-color);
    }

    .modal-title {
      font-size: 20px;
      font-weight: 600;
      color: var(--text-primary);
    }

    .close-btn {
      background: none;
      border: none;
      font-size: 24px;
      cursor: pointer;
      color: var(--text-secondary);
      transition: color 0.3s ease;
    }

    .close-btn:hover {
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
    
    /* 危险按钮样式 */
    .btn-submit[style*="danger-gradient"] {
      background: linear-gradient(135deg, #ff6b6b, #ee5a24) !important;
      border: 2px solid #ff6b6b;
    }
    
    .btn-submit[style*="danger-gradient"]:hover {
      background: linear-gradient(135deg, #ee5a24, #d63031) !important;
      border-color: #ee5a24;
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

    @keyframes slideInUp {
      from {
        opacity: 0;
        transform: translateY(20px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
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

    /* 深色模式增强 */
    [data-theme="dark"] .group-header {
      background: linear-gradient(135deg, #1a1a1a, #0f0f0f);
      border: 2px solid #505050;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.7),
                  0 0 0 1px rgba(255, 255, 255, 0.15);
    }

    [data-theme="dark"] .section {
      background: linear-gradient(135deg, #1a1a1a, #0f0f0f);
      border: 2px solid #505050;
      box-shadow: 0 8px 25px rgba(0, 0, 0, 0.7),
                  0 0 0 1px rgba(255, 255, 255, 0.15);
    }

    [data-theme="dark"] .stat-card {
      background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
      border: 2px solid #606060;
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.6),
                  0 0 0 1px rgba(255, 255, 255, 0.15);
    }

    [data-theme="dark"] .item-card {
      background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
      border: 2px solid #606060;
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.6),
                  0 0 0 1px rgba(255, 255, 255, 0.15);
    }

    [data-theme="dark"] .modal {
      background: linear-gradient(135deg, #1a1a1a, #0f0f0f);
      border: 2px solid #505050;
      box-shadow: 0 20px 60px rgba(0, 0, 0, 0.9),
                  0 0 0 1px rgba(255, 255, 255, 0.15);
    }

    /* 深色模式下的文字和元素增强 */
    [data-theme="dark"] .group-meta {
      color: #e0e0e0;
    }

    [data-theme="dark"] .group-meta strong {
      color: var(--text-primary);
      font-weight: 600;
    }

    [data-theme="dark"] .stat-label {
      color: #d0d0d0;
      font-weight: 500;
    }

    [data-theme="dark"] .stat-number {
      color: #4fc3f7;
      text-shadow: 0 0 10px rgba(79, 195, 247, 0.3);
    }

    [data-theme="dark"] .section-title {
      color: var(--text-primary);
      text-shadow: 0 0 10px rgba(255, 255, 255, 0.1);
    }

    [data-theme="dark"] .item-title {
      color: var(--text-primary);
      font-weight: 600;
    }

    [data-theme="dark"] .item-meta {
      color: #b0b0b0;
      font-weight: 500;
    }

    [data-theme="dark"] .form-label {
      color: var(--text-primary);
      font-weight: 600;
    }

    [data-theme="dark"] .form-input {
      background: #2a2a2a;
      border: 2px solid #606060;
      color: var(--text-primary);
    }

    [data-theme="dark"] .form-input:focus {
      border-color: #4fc3f7;
      box-shadow: 0 0 0 3px rgba(79, 195, 247, 0.2);
      background: #333333;
    }

    [data-theme="dark"] .back-btn {
      background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
      border: 2px solid #606060;
      color: var(--text-primary);
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5),
                  0 0 0 1px rgba(255, 255, 255, 0.1);
    }

    [data-theme="dark"] .back-btn:hover {
      background: linear-gradient(135deg, #333333, #262626);
      border-color: #707070;
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.6),
                  0 0 0 1px rgba(255, 255, 255, 0.15);
    }

    [data-theme="dark"] .btn-primary {
      background: linear-gradient(135deg, #1976d2, #1565c0);
      border: 2px solid #1976d2;
      color: var(--text-primary);
      box-shadow: 0 4px 15px rgba(25, 118, 210, 0.4),
                  0 0 0 1px rgba(255, 255, 255, 0.1);
    }

    [data-theme="dark"] .btn-primary:hover {
      background: linear-gradient(135deg, #1565c0, #0d47a1);
      border-color: #1565c0;
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(25, 118, 210, 0.5),
                  0 0 0 1px rgba(255, 255, 255, 0.15);
    }

    [data-theme="dark"] .section-link {
      color: #4fc3f7;
      background: rgba(79, 195, 247, 0.15);
      border: 1px solid rgba(79, 195, 247, 0.3);
    }

    [data-theme="dark"] .section-link:hover {
      color: #81d4fa;
      background: rgba(79, 195, 247, 0.25);
      border-color: rgba(79, 195, 247, 0.5);
    }

    [data-theme="dark"] .section-header {
      border-bottom: 2px solid #505050;
    }

    [data-theme="dark"] .modal-header {
      border-bottom: 2px solid #505050;
    }

    [data-theme="dark"] .close-btn {
      color: #b0b0b0;
    }

    [data-theme="dark"] .close-btn:hover {
      color: var(--text-primary);
    }

    /* 深色模式下的特殊元素增强 */
    [data-theme="dark"] .group-photo {
      border: 3px solid #606060;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.6),
                  0 0 0 1px rgba(255, 255, 255, 0.1);
    }

    [data-theme="dark"] .file-icon {
      color: #4fc3f7;
      text-shadow: 0 0 10px rgba(79, 195, 247, 0.3);
    }

    [data-theme="dark"] .file-image {
      border: 2px solid #606060;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.6);
    }

    /* 深色模式下的邀请码特殊样式 */
    [data-theme="dark"] .invite-code {
      background: linear-gradient(135deg, #1a1a1a, #0f0f0f);
      border: 2px solid #4fc3f7;
      color: #4fc3f7;
      text-shadow: 0 0 10px rgba(79, 195, 247, 0.3);
      box-shadow: 0 4px 15px rgba(79, 195, 247, 0.2),
                  0 0 0 1px rgba(79, 195, 247, 0.3);
    }

    /* 邀请码样式（通用） */
    .invite-code {
      display: inline-block;
      padding: 8px 16px;
      background: var(--gradient-card);
      border: 2px solid var(--accent-color);
      border-radius: 12px;
      color: var(--accent-color);
      font-weight: 600;
      text-align: center;
      font-size: 16px;
      letter-spacing: 2px;
      box-shadow: var(--shadow-light);
      transition: all 0.3s ease;
    }

    .invite-code:hover {
      transform: translateY(-2px);
      box-shadow: var(--shadow-medium);
    }

    /* 邀请码显示区域样式 */
    .invite-code-display {
      padding: 16px 20px;
      background: var(--gradient-card);
      border: 2px solid var(--accent-color);
      border-radius: 12px;
      color: var(--accent-color);
      font-weight: 600;
      text-align: center;
      font-size: 18px;
      letter-spacing: 3px;
      box-shadow: var(--shadow-light);
      transition: all 0.3s ease;
      font-family: 'Courier New', monospace;
    }

    .invite-code-display:hover {
      transform: translateY(-2px);
      box-shadow: var(--shadow-medium);
    }

    /* 深色模式下的邀请码显示区域增强 */
    [data-theme="dark"] .invite-code-display {
      background: linear-gradient(135deg, #1a1a1a, #0f0f0f);
      border: 2px solid #4fc3f7;
      color: #4fc3f7;
      text-shadow: 0 0 10px rgba(79, 195, 247, 0.3);
      box-shadow: 0 4px 15px rgba(79, 195, 247, 0.2),
                  0 0 0 1px rgba(79, 195, 247, 0.3);
    }

    [data-theme="dark"] .invite-code-display:hover {
      background: linear-gradient(135deg, #0f0f0f, #1a1a1a);
      border-color: #81d4fa;
      color: #81d4fa;
      box-shadow: 0 6px 20px rgba(79, 195, 247, 0.3),
                  0 0 0 1px rgba(129, 212, 250, 0.4);
    }

    /* 提示文字样式（通用） */
    .hint-text {
      font-size: 12px;
      color: var(--text-secondary);
      margin-top: 8px;
      line-height: 1.4;
    }

    /* 空状态样式（通用） */
    .empty-state {
      opacity: 0.7;
      color: var(--text-secondary);
    }

    .empty-state .file-icon {
      opacity: 0.6;
    }

    /* 响应式设计 */
    @media (max-width: 1024px) {
      .container {
        max-width: 100%;
        padding: 0 20px;
      }

      .items-grid {
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 25px;
      }

      .stats-grid {
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 25px;
      }
    }

    @media (max-width: 768px) {
      body {
        padding: 20px 15px;
      }

      .container {
        padding: 0;
      }

      .top-nav {
        flex-direction: column;
        gap: 25px;
        align-items: stretch;
        margin-bottom: 40px;
        padding: 20px 0;
      }

      .action-buttons {
        justify-content: center;
        gap: 15px;
      }

      .btn-primary {
        padding: 14px 20px;
        min-width: 120px;
        font-size: 14px;
      }

      .group-header {
        padding: 30px 25px;
        margin-bottom: 40px;
      }

      .group-info {
        flex-direction: column;
        text-align: center;
        gap: 20px;
        margin-bottom: 30px;
      }

      .group-details h1 {
        font-size: 26px;
      }

      .stats-grid {
        grid-template-columns: 1fr;
        gap: 20px;
        margin-top: 30px;
      }

      .content-grid {
        gap: 35px;
      }

      .section {
        padding: 25px 20px;
      }

      .section-title {
        font-size: 20px;
        gap: 10px;
      }

      .items-grid {
        grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
        gap: 20px;
      }

      .item-card {
        padding: 20px 15px;
        min-height: 160px;
      }

      .file-icon {
        font-size: 36px;
        margin-bottom: 15px;
      }

      .file-image {
        height: 80px;
        margin-bottom: 15px;
      }

      .item-title {
        font-size: 14px;
        margin-bottom: 8px;
      }

      .item-meta {
        font-size: 12px;
      }

      .modal {
        margin: 15px;
        width: calc(100% - 30px);
        padding: 25px 20px;
      }
    }
  </style>
</head>
<body>

<!-- 语言切换器已移除 - 只在登录界面显示 -->
  
  <div class="container">
    <!-- 成功/错误提示 -->
    <?php if (isset($_GET['folder_created']) && $_GET['folder_created'] == '1'): ?>
      <div class="success-message" style="background: linear-gradient(135deg, #4CAF50, #45a049); color: white; padding: 15px 20px; border-radius: 12px; margin-bottom: 20px; text-align: center; box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);">
        ✅ <?php echo Language::get('folder_created_success_msg'); ?>
      </div>
    <?php endif; ?>
    
    <?php if (isset($folder_error)): ?>
      <div class="error-message" style="background: linear-gradient(135deg, #f44336, #da190b); color: white; padding: 15px 20px; border-radius: 12px; margin-bottom: 20px; text-align: center; box-shadow: 0 4px 15px rgba(244, 67, 54, 0.3);">
        ❌ <?= htmlspecialchars($folder_error) ?>
      </div>
    <?php endif; ?>
    
    <!-- 顶部导航 -->
    <div class="top-nav">
      <a href="<?= $dashboardLink ?>" class="back-btn">
        <span>←</span>
        <span><?php echo Language::get('back_to_all_groups'); ?></span>
      </a>
      <div class="action-buttons">
        <?php if (!$isGuest): ?>
          <!-- 上传文件按钮：所有群组成员都可以使用 -->
          <button class="btn-primary" onclick="openUploadModal()">
            <span>📤</span>
            <span><?php echo Language::get('upload_file'); ?></span>
          </button>
          
          <!-- 创建文件夹按钮：所有群组成员都可以使用 -->
          <button class="btn-primary" onclick="openFolderModal()">
            <span>📁</span>
            <span><?php echo Language::get('create_folder'); ?></span>
          </button>
          
          <!-- 设置按钮：群主、管理员或有邀请权限的用户可见 -->
          <?php if ($isGroupOwner || $isGroupAdmin || $canInvite): ?>
          <button class="btn-primary" onclick="openModal()">
            <span>⚙️</span>
            <span><?php echo Language::get('settings'); ?></span>
          </button>
          <?php endif; ?>
          
          <!-- 申请管理按钮：群主或管理员可见 -->
          <?php if ($isGroupOwner || $isGroupAdmin): ?>
          <a href="group_requests.php?group_id=<?= $group_id ?>" class="btn-primary" style="text-decoration: none;">
            <span>📝</span>
            <span><?php echo Language::get('manage_requests'); ?></span>
          </a>
          <?php endif; ?>
        <?php else: ?>
          <!-- 访客模式：显示申请加入群组按钮 -->
          <button class="btn-primary" onclick="requestJoinGroup()" style="background: linear-gradient(135deg, #4CAF50, #45a049);">
            <span>🤝</span>
            <span><?php echo Language::get('request_to_join_group'); ?></span>
          </button>
        <?php endif; ?>
      </div>
    </div>

    <!-- 群组信息头部 -->
    <div class="group-header">
      <div class="group-info">
        <?php if (!empty($group['group_photo'])): ?>
          <img src="<?= htmlspecialchars($group['group_photo']) ?>" alt="<?php echo Language::get('group_photo_alt'); ?>" class="group-photo">
        <?php else: ?>
          <div class="group-photo" style="display: flex; align-items: center; justify-content: center; background: var(--gradient-primary); color: var(--button-text); font-size: 24px; font-weight: 600;">
            <?= mb_substr(htmlspecialchars($group['group_name']), 0, 1) ?>
          </div>
        <?php endif; ?>
        <div class="group-details">
          <h1><?= htmlspecialchars($group['group_name']) ?></h1>
          <?php if ($isGuest): ?>
            <div style="background: #ff9800; color: white; padding: 8px 16px; border-radius: 8px; margin-bottom: 15px; display: inline-block; font-size: 14px; font-weight: 500;">
              👁️ <?php echo Language::get('guest_mode_view_only'); ?>
            </div>
          <?php endif; ?>
          <div class="group-meta">
            <div><strong><?php echo Language::get('creator'); ?>：</strong><?= htmlspecialchars($group['creator_name']) ?></div>
            <div><strong><?php echo Language::get('created_time'); ?>：</strong><?= $group['created_at'] ?></div>
            <div><strong><?php echo Language::get('invite_code'); ?>：</strong><span class="invite-code"><?= htmlspecialchars($group['join_code']) ?></span></div>
          </div>
        </div>
      </div>
      
      <div class="stats-grid">
        <div class="stat-card" style="animation-delay: 0.1s">
          <div class="stat-icon">👥</div>
          <div class="stat-number"><?= $memberCount ?></div>
          <div class="stat-label"><?php echo Language::get('group_members'); ?></div>
        </div>
        <div class="stat-card" style="animation-delay: 0.2s">
          <div class="stat-icon">📁</div>
          <div class="stat-number"><?= $fileCount ?></div>
          <div class="stat-label"><?php echo Language::get('group_files'); ?></div>
        </div>
        <div class="stat-card" style="animation-delay: 0.3s">
          <div class="stat-icon">🗂️</div>
          <div class="stat-number"><?= count($recentFolders) ?></div>
          <div class="stat-label"><?php echo Language::get('folder_count'); ?></div>
        </div>
      </div>
    </div>

    <!-- 内容区域 -->
    <div class="content-grid">
      <!-- 群组文件 -->
      <div class="section">
        <div class="section-header">
          <h2 class="section-title">
            <span>📂</span>
            <span><?php echo Language::get('group_files'); ?></span>
          </h2>
          <a href="group_files.php?group_id=<?= $group_id ?><?= $isGuest ? '&guest=1' : '' ?>" class="section-link"><?php echo Language::get('view_all'); ?> →</a>
        </div>
        <div class="items-grid">
          <?php foreach($files as $f):
            $ext = strtolower(pathinfo($f['filename'], PATHINFO_EXTENSION));
            $is_img = in_array($ext, ['jpg','jpeg','png','gif','webp']);
          ?>
            <div class="item-card" onclick="window.open('<?= htmlspecialchars($f['filepath']) ?>','_blank')">
              <?php if($is_img): ?>
                <img src="<?= htmlspecialchars($f['filepath']) ?>" alt="<?= htmlspecialchars($f['filename']) ?>" class="file-image">
              <?php else: ?>
                <div class="file-icon">📄</div>
              <?php endif; ?>
              <div class="item-title">
                <?= htmlspecialchars(mb_strimwidth($f['filename'],0,20,'...')) ?>
                <?php if ($f['source'] === 'files'): ?>
                  <span style="color: #4facfe; font-size: 12px;">📁</span>
                <?php endif; ?>
              </div>
              <?php if (!$isGuest): ?>
                <a href="<?= htmlspecialchars($f['filepath']) ?>" download class="section-link" onclick="event.stopPropagation()"><?php echo Language::get('download'); ?></a>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
          
          <?php if (count($files) == 0): ?>
            <div class="item-card empty-state" style="cursor: default;">
              <div class="file-icon">📭</div>
              <div class="item-title"><?php echo Language::get('no_files'); ?></div>
              <div class="item-meta"><?php echo Language::get('click_upload_to_start'); ?></div>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- 最近文件夹 -->
      <div class="section">
        <div class="section-header">
          <h2 class="section-title">
            <span>🗂️</span>
            <span><?php echo Language::get('recent_created_folders'); ?></span>
            <span style="font-size: 14px; color: var(--text-secondary); margin-left: 10px;">
              (<?php echo sprintf(Language::get('total_count'), count($recentFolders)); ?>)
            </span>
          </h2>
          <a href="group_folders.php?group_id=<?= $group_id ?><?= $isGuest ? '&guest=1' : '' ?>" class="section-link"><?php echo Language::get('view_all'); ?> →</a>
        </div>
        <div class="items-grid">
          <?php if (count($recentFolders) > 0): ?>
            <?php foreach ($recentFolders as $folder): ?>
              <a href="group_folder_view.php?group_id=<?= $group_id ?>&folder_name=<?= urlencode($folder['name']) ?><?= $isGuest ? '&guest=1' : '' ?>" class="item-card" style="text-decoration: none;">
                <div class="file-icon">📁</div>
                <div class="item-title"><?= htmlspecialchars($folder['name']) ?></div>
                <div class="item-meta"><?= $folder['created_at'] ?></div>
              </a>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="item-card empty-state" style="cursor: default;">
              <div class="file-icon">📂</div>
              <div class="item-title"><?php echo Language::get('no_folders'); ?></div>
              <div class="item-meta"><?php echo Language::get('click_create_folder_to_organize'); ?></div>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- 群组成员 -->
      <?php if (!$isGuest): ?>
      <div class="section">
        <div class="section-header">
          <h2 class="section-title">
            <span>👥</span>
            <span><?php echo Language::get('group_members'); ?></span>
          </h2>
          <a href="group_members.php?group_id=<?= $group_id ?>" class="section-link"><?php echo Language::get('manage_members'); ?> →</a>
        </div>
        <div class="items-grid">
          <?php foreach($membersList as $m): ?>
            <div class="item-card">
              <div class="file-icon">👤</div>
              <div class="item-title"><?= htmlspecialchars($m['username']) ?></div>
              <div class="item-meta"><?php echo Language::get('group_member'); ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>

<!-- 弹窗区域 -->
<!-- 设置弹窗 -->
<div class="modal-overlay" id="modalOverlay">
  <div class="modal" onclick="event.stopPropagation()">
    <div class="modal-header">
      <h3 class="modal-title">⚙️ <?php echo Language::get('group_settings'); ?></h3>
      <button class="close-btn" onclick="closeModal('modalOverlay')">&times;</button>
    </div>
    <form method="post" enctype="multipart/form-data" onsubmit="return updateGroupSettings(event)">
      <div class="form-group">
        <label class="form-label"><?php echo Language::get('group_name'); ?></label>
        <?php if ($isGroupOwner || $isGroupAdmin): ?>
          <input type="text" name="new_group_name" id="newGroupName" value="<?= htmlspecialchars($group['group_name']) ?>" class="form-input" required>
        <?php else: ?>
          <div class="form-input" style="background: var(--input-disabled-bg); cursor: not-allowed;">
            <?= htmlspecialchars($group['group_name']) ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label class="form-label"><?php echo Language::get('group_photo'); ?></label>
        <?php if ($isGroupOwner || $isGroupAdmin): ?>
          <input type="file" name="group_photo" id="groupPhotoInput" accept="image/*" class="form-input">
          <div class="hint-text"><?php echo Language::get('photo_format_hint'); ?></div>
        <?php endif; ?>
        
        <?php if (!empty($group['group_photo'])): ?>
          <div style="margin-top: 15px;">
            <img src="<?= htmlspecialchars($group['group_photo']) ?>" style="max-height:120px; border-radius:12px; border: 2px solid var(--border-color);">
            <div style="margin-top: 10px;">
              <button type="button" onclick="removeGroupPhoto()" class="btn-submit" style="background: var(--danger-gradient); width: auto; padding: 8px 16px; font-size: 14px;">
                🗑️ <?php echo Language::get('delete_avatar'); ?>
              </button>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label class="form-label"><?php echo Language::get('invite_code'); ?></label>
        <div class="invite-code-display">
          <?= htmlspecialchars($group['join_code']) ?>
        </div>
        <div class="hint-text"><?php echo Language::get('invite_code_readonly'); ?></div>
      </div>

      <?php if ($isGroupOwner || $isGroupAdmin): ?>
        <button type="submit" class="btn-submit" id="saveSettingsBtn">
          <span id="saveBtnText">💾 <?php echo Language::get('save_settings'); ?></span>
          <span id="saveBtnLoading" style="display: none;">⏳ <?php echo Language::get('saving'); ?></span>
        </button>
      <?php endif; ?>
    </form>
  </div>
</div>

<!-- 上传弹窗 -->
<div class="modal-overlay" id="uploadModal">
  <div class="modal" onclick="event.stopPropagation()">
    <div class="modal-header">
      <h3 class="modal-title">📤 <?php echo Language::get('upload_file'); ?></h3>
      <button class="close-btn" onclick="closeModal('uploadModal')">&times;</button>
    </div>
    <form method="post" enctype="multipart/form-data">
      <div class="form-group">
        <label class="form-label"><?php echo Language::get('select_files_multiple'); ?></label>
        <input type="file" name="file_upload[]" multiple required class="form-input">
        <div class="hint-text">
          <?php echo Language::get('upload_hint'); ?>
        </div>
      </div>
      <button type="submit" name="upload_file_btn" class="btn-submit"><?php echo Language::get('start_upload'); ?></button>
    </form>
  </div>
</div>

<!-- 文件夹弹窗 -->
<div class="modal-overlay" id="folderModal">
  <div class="modal" onclick="event.stopPropagation()">
    <div class="modal-header">
      <h3 class="modal-title">📁 <?php echo Language::get('create_folder'); ?></h3>
      <button class="close-btn" onclick="closeModal('folderModal')">&times;</button>
    </div>
    <form onsubmit="return createFolder(event)">
      <div class="form-group">
        <label class="form-label"><?php echo Language::get('folder_name'); ?></label>
        <input type="text" name="folder_name" id="folderNameInput" required class="form-input" placeholder="<?php echo Language::get('enter_folder_name'); ?>" maxlength="50">
        <div class="hint-text">
          <?php echo Language::get('folder_hint'); ?>
        </div>
        <div id="folderNameError" style="color: #f44336; font-size: 12px; margin-top: 5px; display: none;"></div>
      </div>
      <button type="submit" class="btn-submit" id="createFolderBtn">
        <span id="btnText"><?php echo Language::get('create_folder_btn'); ?></span>
        <span id="btnLoading" style="display: none;">⏳ <?php echo Language::get('creating'); ?></span>
      </button>
    </form>
  </div>
</div>

<script>
  // 弹窗控制函数
  function openModal() {
    document.getElementById("modalOverlay").style.display = "flex";
    document.body.style.overflow = "hidden";
  }
  
  function openUploadModal() {
    document.getElementById("uploadModal").style.display = "flex";
    document.body.style.overflow = "hidden";
  }
  
  function openFolderModal() {
    document.getElementById("folderModal").style.display = "flex";
    document.body.style.overflow = "hidden";
    resetFolderForm(); // 重置表单状态
  }

  function closeModal(modalId) {
    document.getElementById(modalId).style.display = "none";
    document.body.style.overflow = "auto";
  }

  // 点击背景关闭弹窗
  document.querySelectorAll(".modal-overlay").forEach(modal => {
    modal.addEventListener("click", function(e) {
      if (e.target === this) {
        this.style.display = "none";
        document.body.style.overflow = "auto";
      }
    });
  });

  // ESC键关闭弹窗
  document.addEventListener("keydown", function(e) {
    if (e.key === "Escape") {
      document.querySelectorAll(".modal-overlay").forEach(modal => {
        if (modal.style.display === "flex") {
          modal.style.display = "none";
          document.body.style.overflow = "auto";
        }
      });
    }
  });

  // 页面加载动画
  document.addEventListener("DOMContentLoaded", function() {
    // 为统计卡片添加延迟动画
    const statCards = document.querySelectorAll(".stat-card");
    statCards.forEach((card, index) => {
      card.style.animationDelay = `${index * 0.1}s`;
    });

    // 为内容区域添加延迟动画
    const sections = document.querySelectorAll(".section");
    sections.forEach((section, index) => {
      section.style.animationDelay = `${index * 0.2}s`;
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

  // 文件预览功能
  function previewFile(filepath, filename) {
    const ext = filename.split('.').pop().toLowerCase();
    const imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
    const videoExts = ['mp4', 'webm', 'ogg'];
    
    if (imageExts.includes(ext)) {
      // 图片预览
      const img = new Image();
      img.onload = function() {
        window.open(filepath, '_blank');
      };
      img.src = filepath;
    } else if (videoExts.includes(ext)) {
      // 视频预览
      window.open(filepath, '_blank');
    } else {
      // 其他文件直接下载
      const a = document.createElement('a');
      a.href = filepath;
      a.download = filename;
      a.click();
    }
  }
  
  // 文件夹表单验证
  function validateFolderForm() {
    const folderName = document.getElementById('folderNameInput').value.trim();
    const errorDiv = document.getElementById('folderNameError');
    const btnText = document.getElementById('btnText');
    const btnLoading = document.getElementById('btnLoading');
    const createBtn = document.getElementById('createFolderBtn');
    
    // 清除之前的错误
    errorDiv.style.display = 'none';
    errorDiv.textContent = '';
    
    // 验证文件夹名称
    if (folderName.length === 0) {
      errorDiv.textContent = '<?php echo addslashes(Language::get('enter_folder_name_validation')); ?>';
      errorDiv.style.display = 'block';
      return false;
    }
    
    if (folderName.length < 2) {
      errorDiv.textContent = '<?php echo addslashes(Language::get('folder_name_min_length')); ?>';
      errorDiv.style.display = 'block';
      return false;
    }
    
    if (folderName.length > 50) {
      errorDiv.textContent = '<?php echo addslashes(Language::get('folder_name_max_length')); ?>';
      errorDiv.style.display = 'block';
      return false;
    }
    
    // 检查是否包含非法字符
    const invalidChars = /[<>:"/\\|?*]/;
    if (invalidChars.test(folderName)) {
      errorDiv.textContent = '<?php echo addslashes(Language::get('folder_name_invalid_chars')); ?>';
      errorDiv.style.display = 'block';
      return false;
    }
    
    // 验证通过，显示加载状态
    btnText.style.display = 'none';
    btnLoading.style.display = 'inline';
    createBtn.disabled = true;
    
    return true;
  }
  
  // 重置文件夹表单
  function resetFolderForm() {
    document.getElementById('folderNameInput').value = '';
    document.getElementById('folderNameError').style.display = 'none';
    document.getElementById('btnText').style.display = 'inline';
    document.getElementById('btnLoading').style.display = 'none';
    document.getElementById('createFolderBtn').disabled = false;
  }
  
  // AJAX创建文件夹
  async function createFolder(event) {
    event.preventDefault();
    
    const folderName = document.getElementById('folderNameInput').value.trim();
    const errorDiv = document.getElementById('folderNameError');
    const btnText = document.getElementById('btnText');
    const btnLoading = document.getElementById('btnLoading');
    const createBtn = document.getElementById('createFolderBtn');
    
    // 清除之前的错误
    errorDiv.style.display = 'none';
    errorDiv.textContent = '';
    
    // 验证文件夹名称
    if (folderName.length === 0) {
      errorDiv.textContent = '<?php echo addslashes(Language::get('enter_folder_name_validation')); ?>';
      errorDiv.style.display = 'block';
      return false;
    }
    
    if (folderName.length < 2) {
      errorDiv.textContent = '<?php echo addslashes(Language::get('folder_name_min_length')); ?>';
      errorDiv.style.display = 'block';
      return false;
    }
    
    if (folderName.length > 50) {
      errorDiv.textContent = '<?php echo addslashes(Language::get('folder_name_max_length')); ?>';
      errorDiv.style.display = 'block';
      return false;
    }
    
    // 检查是否包含非法字符
    const invalidChars = /[<>:"/\\|?*]/;
    if (invalidChars.test(folderName)) {
      errorDiv.textContent = '<?php echo addslashes(Language::get('folder_name_invalid_chars')); ?>';
      errorDiv.style.display = 'block';
      return false;
    }
    
    // 验证通过，显示加载状态
    btnText.style.display = 'none';
    btnLoading.style.display = 'inline';
    createBtn.disabled = true;
    
    try {
      const response = await fetch('create_group_folder.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          group_id: <?= $group_id ?>,
          folder_name: folderName
        })
      });
      
      const data = await response.json();
      
      if (data.success) {
        // 创建成功
        alert('✅ <?php echo addslashes(Language::get('folder_created_success_msg')); ?>');
        
        // 关闭弹窗
        closeModal('folderModal');
        
        // 刷新页面显示新文件夹
        location.reload();
        
      } else {
        throw new Error(data.error || '<?php echo addslashes(Language::get('create_folder_failed_msg')); ?>');
      }
      
    } catch (error) {
      console.error('Create folder error:', error);
      errorDiv.textContent = '<?php echo addslashes(Language::get('create_failed')); ?>: ' + error.message;
      errorDiv.style.display = 'block';
      
      // 恢复按钮状态
      btnText.style.display = 'inline';
      btnLoading.style.display = 'none';
      createBtn.disabled = false;
    }
    
    return false;
  }
  
  // 更新群组设置
  async function updateGroupSettings(event) {
    event.preventDefault();
    
    const newGroupName = document.getElementById('newGroupName').value.trim();
    const groupPhotoInput = document.getElementById('groupPhotoInput');
    const saveBtn = document.getElementById('saveSettingsBtn');
    const saveBtnText = document.getElementById('saveBtnText');
    const saveBtnLoading = document.getElementById('saveBtnLoading');
    
    // 验证群组名称
    if (newGroupName.length === 0) {
      alert('<?php echo addslashes(Language::get('enter_group_name')); ?>');
      return false;
    }
    
    if (newGroupName.length < 2) {
      alert('<?php echo addslashes(Language::get('group_name_min_length')); ?>');
      return false;
    }
    
    if (newGroupName.length > 50) {
      alert('<?php echo addslashes(Language::get('group_name_max_length')); ?>');
      return false;
    }
    
    // 显示加载状态
    saveBtnText.style.display = 'none';
    saveBtnLoading.style.display = 'inline';
    saveBtn.disabled = true;
    
    try {
      // 创建FormData对象
      const formData = new FormData();
      formData.append('group_id', <?= $group_id ?>);
      formData.append('new_group_name', newGroupName);
      
      // 如果有选择新照片，添加到FormData
      if (groupPhotoInput.files.length > 0) {
        formData.append('group_photo', groupPhotoInput.files[0]);
      }
      
      const response = await fetch('update_group_settings.php', {
        method: 'POST',
        body: formData
      });
      
      const data = await response.json();
      
      if (data.success) {
        // 更新成功
        alert('✅ <?php echo addslashes(Language::get('group_settings_updated')); ?>');
        
        // 关闭弹窗
        closeModal('modalOverlay');
        
        // 刷新页面显示新设置
        location.reload();
        
      } else {
        throw new Error(data.error || '<?php echo addslashes(Language::get('update_group_settings_failed')); ?>');
      }
      
    } catch (error) {
      console.error('Update group settings error:', error);
      alert('<?php echo addslashes(Language::get('update_failed')); ?>: ' + error.message);
      
      // 恢复按钮状态
      saveBtnText.style.display = 'inline';
      saveBtnLoading.style.display = 'none';
      saveBtn.disabled = false;
    }
    
    return false;
  }
  
  // 删除群组头像
  async function removeGroupPhoto() {
    if (!confirm('<?php echo addslashes(Language::get('confirm_delete_group_avatar')); ?>')) {
      return;
    }
    
    try {
      const response = await fetch('remove_group_photo.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          group_id: <?= $group_id ?>
        })
      });
      
      const data = await response.json();
      
      if (data.success) {
        // 删除成功
        alert('✅ <?php echo addslashes(Language::get('group_avatar_deleted')); ?>');
        
        // 刷新页面
        location.reload();
        
      } else {
        throw new Error(data.error || '<?php echo addslashes(Language::get('delete_group_avatar_failed')); ?>');
      }
      
    } catch (error) {
      console.error('Remove group photo error:', error);
      alert('<?php echo addslashes(Language::get('delete_failed_msg')); ?>: ' + error.message);
    }
  }
  
  // 申请加入群组（访客模式）
  async function requestJoinGroup() {
    // 获取访客信息
    const guestName = prompt('<?php echo addslashes(Language::get('enter_your_name')); ?>');
    if (!guestName) {
      return;
    }
    
    const guestEmail = prompt('<?php echo addslashes(Language::get('enter_your_email_optional')); ?>');
    
    if (!confirm('<?php echo addslashes(Language::get('confirm_join_request')); ?>')) {
      return;
    }
    
    try {
      const response = await fetch('guest_join_group.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          group_id: <?= $group_id ?>,
          join_code: '<?= $group['join_code'] ?>',
          guest_name: guestName,
          guest_email: guestEmail || ''
        })
      });
      
      const data = await response.json();
      
      if (data.success) {
        alert('✅ <?php echo addslashes(Language::get('join_request_submitted')); ?>');
        // 刷新页面，保持访客模式
        location.reload();
      } else {
        throw new Error(data.message || '<?php echo addslashes(Language::get('join_request_failed')); ?>');
      }
      
    } catch (error) {
      console.error('Request join group error:', error);
      alert('<?php echo addslashes(Language::get('join_request_failed')); ?>: ' + error.message);
    }
  }
</script>
<script src="theme_switcher.js"></script>
</body>
</html>
