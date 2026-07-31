<?php
session_start();
include "db.php";
include_once "notification_system.php";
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

// 创建成员申请表（如果不存在）
$conn->query("CREATE TABLE IF NOT EXISTS member_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    group_id INT NOT NULL,
    user_id INT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    request_message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_at TIMESTAMP NULL,
    processed_by INT NULL,
    FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_request (group_id, user_id)
)");

$user       = $_SESSION['user'];
$user_id    = $user['id'];
$user_role  = $user['role'];
$group_id   = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
if ($group_id <= 0) die("群组不存在");

// 获取群组信息（包括 creator_id）
$stmt = $conn->prepare("SELECT group_name, creator_id FROM `groups` WHERE id = ?");
$stmt->bind_param("i", $group_id);
$stmt->execute();
$group = $stmt->get_result()->fetch_assoc();
if (!$group) die("群组不存在");
$group_name = $group['group_name'];
$group_creator_id = $group['creator_id'];

// 是否为群主
$isGroupOwner = $group_creator_id == $user_id;
// 是否为群管理员（群主自动视为管理员）
$adminCheck = $conn->prepare("SELECT is_admin, can_invite FROM group_members WHERE group_id = ? AND user_id = ?");
$adminCheck->bind_param("ii", $group_id, $user_id);
$adminCheck->execute();
$adminResult = $adminCheck->get_result()->fetch_assoc();
$isGroupAdmin = $isGroupOwner || ($adminResult ? (bool)$adminResult['is_admin'] : false);
$canInvite = $adminResult ? (bool)$adminResult['can_invite'] : false;

// 检查是否有邀请权限（群主或管理员或被赋予邀请权限的用户）
$hasInvitePermission = $isGroupOwner || $isGroupAdmin || $canInvite;

// 切换管理模式
$manageMode = isset($_GET['manage']) && $_GET['manage'] === '1';

// 处理管理员状态切换
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['target_user_id']) && isset($_POST['new_status']) && $isGroupAdmin) {
    $targetId = intval($_POST['target_user_id']);
    $newStatus = intval($_POST['new_status']);
    $upd = $conn->prepare("UPDATE group_members SET is_admin = ? WHERE group_id = ? AND user_id = ?");
    $upd->bind_param("iii", $newStatus, $group_id, $targetId);
    $upd->execute();
    header("Location: group_members.php?group_id={$group_id}&manage=1");
    exit;
}

// 处理邀请权限切换
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['target_user_id']) && isset($_POST['permission_type']) && $isGroupAdmin) {
    $targetId = intval($_POST['target_user_id']);
    $permissionType = $_POST['permission_type'];
    $newStatus = intval($_POST['new_status']);
    
    if ($permissionType === 'can_invite') {
        $upd = $conn->prepare("UPDATE group_members SET can_invite = ? WHERE group_id = ? AND user_id = ?");
    } elseif ($permissionType === 'can_edit_files') {
        $upd = $conn->prepare("UPDATE group_members SET can_edit_files = ? WHERE group_id = ? AND user_id = ?");
    }
    
    if (isset($upd)) {
        $upd->bind_param("iii", $newStatus, $group_id, $targetId);
        $upd->execute();
    }
    
    header("Location: group_members.php?group_id={$group_id}&manage=1");
    exit;
}

// 处理移除成员（仅群主）
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_user_id']) && $isGroupOwner) {
    $targetId = intval($_POST['remove_user_id']);
    if ($targetId !== $user_id) {
        $del = $conn->prepare("DELETE FROM group_members WHERE group_id = ? AND user_id = ?");
        $del->bind_param("ii", $group_id, $targetId);
        $del->execute();
    }
    header("Location: group_members.php?group_id={$group_id}&manage=1");
    exit;
}

// 处理直接邀请（无需审核）
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['invite_user_id']) && $hasInvitePermission) {
    $targetUserId = intval($_POST['invite_user_id']);
    $message = trim($_POST['invite_message'] ?? '');
    
    if ($targetUserId > 0) {
        // 防止邀请自己
        if ($targetUserId == $user_id) {
            $error_message = "不能邀请自己加入群组。";
        } else {
            // 验证用户存在且不在群组中
            $userCheck = $conn->prepare("
                SELECT u.username 
                FROM users u 
                WHERE u.id = ? 
                AND u.id NOT IN (
                    SELECT gm.user_id 
                    FROM group_members gm 
                    WHERE gm.group_id = ?
                )
            ");
            $userCheck->bind_param("ii", $targetUserId, $group_id);
            $userCheck->execute();
            $targetUser = $userCheck->get_result()->fetch_assoc();
            
            if ($targetUser) {
                try {
                    // 开始事务
                    $conn->begin_transaction();
                    
                    // 直接添加到群组成员
                    $addMember = $conn->prepare("INSERT INTO group_members (group_id, user_id, is_admin, can_invite, can_edit_files) VALUES (?, ?, 0, 0, 0)");
                    $addMember->bind_param("ii", $group_id, $targetUserId);
                    $addResult = $addMember->execute();
                    
                    if (!$addResult) {
                        throw new Exception("添加成员失败: " . $conn->error);
                    }
                    
                    // 发送通知给被邀请的用户
                    $inviteNotificationResult = $notificationSystem->notifyGroupInvite($targetUserId, $group_name, $group_id);
                    if (!$inviteNotificationResult) {
                        throw new Exception("发送邀请通知失败");
                    }
                    
                    // 发送通知给群主和管理员
                    $adminStmt = $conn->prepare("
                        SELECT DISTINCT u.id 
                        FROM users u 
                        JOIN group_members gm ON u.id = gm.user_id 
                        WHERE gm.group_id = ? AND (gm.is_admin = 1 OR u.id = (SELECT creator_id FROM `groups` WHERE id = ?))
                    ");
                    $adminStmt->bind_param("ii", $group_id, $group_id);
                    $adminStmt->execute();
                    $adminResult = $adminStmt->get_result();
                    
                    $admin_ids = [];
                    while ($admin = $adminResult->fetch_assoc()) {
                        $admin_ids[] = $admin['id'];
                    }
                    
                    if (!empty($admin_ids)) {
                        $adminNotificationResult = $notificationSystem->notifyMemberRequest($admin_ids, $targetUser['username'], $group_name, 0);
                        if ($adminNotificationResult <= 0) {
                            throw new Exception("发送管理员通知失败");
                        }
                    }
                    
                    // 提交事务
                    $conn->commit();
                    
                    $success_message = "用户 " . htmlspecialchars($targetUser['username']) . " 已成功加入群组！";
                    
                } catch (Exception $e) {
                    // 回滚事务
                    $conn->rollback();
                    $error_message = "邀请失败: " . $e->getMessage();
                    
                    // 记录错误日志
                    error_log("邀请用户失败: " . $e->getMessage() . " - 用户ID: {$targetUserId}, 群组ID: {$group_id}");
                }
            } else {
                $error_message = "该用户不可邀请（可能已是群组成员）。";
            }
        }
    } else {
        $error_message = "请选择要邀请的用户。";
    }
}



// 确保群主在成员表中
$creator_check = $conn->prepare("SELECT COUNT(*) as count FROM group_members WHERE group_id = ? AND user_id = ?");
$creator_check->bind_param("ii", $group_id, $group_creator_id);
$creator_check->execute();
$creator_exists = $creator_check->get_result()->fetch_assoc()['count'] > 0;

if (!$creator_exists) {
    // 群主不在成员表中，自动添加
    $add_creator = $conn->prepare("INSERT INTO group_members (group_id, user_id, is_admin, can_invite, can_edit_files) VALUES (?, ?, 1, 1, 1)");
    $add_creator->bind_param("ii", $group_id, $group_creator_id);
    $add_creator->execute();
}

// 拉取成员及其权限状态
$mstmt = $conn->prepare("
    SELECT u.id, u.username, gm.is_admin, gm.can_invite, gm.can_edit_files, gm.joined_at
    FROM group_members gm
    JOIN users u ON gm.user_id = u.id
    WHERE gm.group_id = ?
    ORDER BY gm.joined_at ASC
");
$mstmt->bind_param("i", $group_id);
$mstmt->execute();
$members = $mstmt->get_result();



// 获取所有可邀请的用户（不在当前群组的用户，且不是自己）
$availableUsersStmt = $conn->prepare("
    SELECT u.id, u.username 
    FROM users u 
    WHERE u.id NOT IN (
        SELECT gm.user_id 
        FROM group_members gm 
        WHERE gm.group_id = ?
    ) 
    AND u.id NOT IN (
        SELECT mr.user_id 
        FROM member_requests mr 
        WHERE mr.group_id = ? AND mr.status = 'pending'
    )
    AND u.id != ?
    ORDER BY u.username ASC
");
$availableUsersStmt->bind_param("iii", $group_id, $group_id, $user_id);
$availableUsersStmt->execute();
$availableUsers = $availableUsersStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// 返回链接
// 根据角色设置正确的仪表板链接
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
?>
<!DOCTYPE html>
<html lang="<?php echo Language::getCurrentLang(); ?>" data-theme="<?php echo $current_theme; ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>👥 <?php echo Language::get('group_members'); ?> - <?= htmlspecialchars($group_name) ?></title>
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
      padding: 40px 20px;
      transition: all 0.3s ease;
      min-height: 100vh;
      line-height: 1.6;
    }

    .container {
      max-width: 1200px;
      margin: 0 auto;
      animation: fadeInUp 0.8s ease-out;
    }

    /* 顶部导航栏 */
    .top-nav { 
      display: flex; 
      justify-content: space-between; 
      align-items: center; 
      margin-bottom: 40px;
      flex-wrap: wrap;
      gap: 20px;
    }

    .btn { 
      background: var(--gradient-secondary);
      color: var(--button-text);
      padding: 12px 24px;
      border: none; 
      border-radius: 12px;
      cursor: pointer;
      text-decoration: none;
      transition: all 0.3s ease;
      font-weight: 500;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      box-shadow: var(--shadow-medium);
      font-size: 14px;
    }

    .btn:hover { 
      transform: translateY(-2px);
      box-shadow: var(--shadow-large);
    }

    .btn-primary {
      background: var(--gradient-primary);
    }

    .btn-success { 
      background: var(--gradient-success); 
    }

    /* 页面标题 */
    .page-title {
      font-size: 28px;
      font-weight: 600;
      color: var(--text-primary);
      margin-bottom: 30px;
      display: flex;
      align-items: center;
      gap: 12px;
    }

    /* 消息提示 */
    .message {
      padding: 16px 20px;
      border-radius: 12px;
      margin-bottom: 20px;
      font-weight: 500;
      animation: slideInDown 0.5s ease;
    }

    .success {
      background: rgba(34, 197, 94, 0.1);
      color: var(--success-color);
      border: 2px solid rgba(34, 197, 94, 0.2);
    }

    .error {
      background: rgba(239, 68, 68, 0.1);
      color: var(--danger-color);
      border: 2px solid rgba(239, 68, 68, 0.2);
    }

    /* 卡片容器 */
    .card {
      background: var(--card-bg);
      border-radius: 20px;
      padding: 30px;
      box-shadow: var(--shadow-card);
      border: 1px solid var(--border-color);
      margin-bottom: 30px;
      animation: fadeInUp 0.8s ease-out;
    }

    .card-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 25px;
      padding-bottom: 15px;
      border-bottom: 2px solid var(--border-color);
    }

    .card-title {
      font-size: 20px;
      font-weight: 600;
      color: var(--text-primary);
      display: flex;
      align-items: center;
      gap: 10px;
    }

    /* 添加成员表单 */
    .invite-form {
      display: grid;
      grid-template-columns: 1fr auto;
      gap: 15px;
      align-items: end;
    }

    .form-group {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }

    .form-label {
      font-weight: 500;
      color: var(--text-primary);
      font-size: 14px;
    }

    .form-input {
      padding: 12px 16px;
      border: 2px solid var(--border-color);
      border-radius: 12px;
      background: var(--input-bg);
      color: var(--text-primary);
      font-size: 14px;
      transition: all 0.3s ease;
      font-family: inherit;
    }

    .form-input:focus {
      outline: none;
      border-color: var(--accent-color);
      box-shadow: 0 0 0 3px rgba(var(--accent-rgb), 0.1);
    }

    .form-textarea {
      resize: vertical;
      min-height: 80px;
    }

    /* 用户选择器样式 */
    .user-selector {
      position: relative;
    }

    .user-search {
      width: 100%;
      padding: 12px 16px;
      border: 2px solid var(--border-color);
      border-radius: 12px;
      background: var(--input-bg);
      color: var(--text-primary);
      font-size: 14px;
      transition: all 0.3s ease;
      font-family: inherit;
    }

    .user-search:focus {
      outline: none;
      border-color: var(--accent-color);
      box-shadow: 0 0 0 3px rgba(var(--accent-rgb), 0.1);
    }

    .user-dropdown {
      position: absolute;
      top: 100%;
      left: 0;
      right: 0;
      background: var(--card-bg);
      border: 2px solid var(--border-color);
      border-top: none;
      border-radius: 0 0 12px 12px;
      max-height: 200px;
      overflow-y: auto;
      z-index: 1000;
      display: none;
      box-shadow: var(--shadow-large);
    }

    .user-option {
      padding: 12px 16px;
      cursor: pointer;
      transition: all 0.3s ease;
      border-bottom: 1px solid var(--border-color);
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .user-option:hover {
      background: var(--bg-hover);
    }

    .user-option:last-child {
      border-bottom: none;
    }

    .user-option.selected {
      background: var(--accent-color);
      color: var(--button-text);
    }

    .user-avatar {
      width: 32px;
      height: 32px;
      border-radius: 50%;
      background: var(--gradient-primary);
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 600;
      color: var(--button-text);
      font-size: 14px;
    }

    .user-info {
      flex: 1;
    }

    .user-name {
      font-weight: 500;
      color: var(--text-primary);
    }

    .user-option:hover .user-name,
    .user-option.selected .user-name {
      color: inherit;
    }

    .no-users {
      padding: 20px;
      text-align: center;
      color: var(--text-primary);
      font-style: italic;
    }

    .selected-user {
      display: none;
      padding: 12px 16px;
      background: var(--gradient-card);
      border: 2px solid var(--accent-color);
      border-radius: 12px;
      align-items: center;
      gap: 12px;
    }

    .selected-user.show {
      display: flex;
    }

    .clear-selection {
      background: var(--gradient-danger);
      color: var(--button-text);
      border: none;
      border-radius: 6px;
      padding: 4px 8px;
      cursor: pointer;
      font-size: 12px;
      transition: all 0.3s ease;
    }

    .clear-selection:hover {
      transform: scale(1.05);
    }

    /* 表格样式 */
    .table-container {
      overflow-x: auto;
      border-radius: 16px;
      box-shadow: var(--shadow-card);
      border: 1px solid var(--border-color);
    }

    table { 
      width: 100%;
      border-collapse: collapse;
      background: var(--card-bg);
    }

    th, td { 
      padding: 16px 20px; 
      border-bottom: 1px solid var(--border-color); 
      text-align: left;
      color: var(--text-primary);
    }

    th { 
      background: var(--gradient-card);
      color: var(--text-primary);
      font-weight: 600;
      font-size: 14px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    tr:hover { 
      background: var(--bg-hover);
    }

    .badge { 
      display: inline-block; 
      background: var(--gradient-warning); 
      color: var(--button-text); 
      padding: 6px 12px; 
      border-radius: 20px; 
      font-size: 12px; 
      font-weight: 500;
      box-shadow: var(--shadow-light);
    }

    .action-btn { 
      background: var(--gradient-secondary); 
      color: var(--button-text); 
      padding: 8px 16px; 
      border: none; 
      border-radius: 8px; 
      cursor: pointer; 
      font-size: 12px; 
      margin-right: 8px;
      transition: all 0.3s ease;
      font-weight: 500;
    }

    .action-btn:hover { 
      transform: translateY(-1px);
      box-shadow: var(--shadow-medium);
    }

    .btn-approve { 
      background: var(--gradient-success); 
    }

    .btn-reject { 
      background: var(--gradient-danger); 
    }

    .remove-btn { 
      background: var(--gradient-danger); 
    }

    /* 空状态 */
    .empty-state {
      text-align: center;
      padding: 40px 20px;
      color: var(--text-primary);
    }
    
    /* 文本颜色样式 - 使用CSS变量 */
    .text-white {
      color: var(--text-primary);
    }
    
    /* 普通成员角色显示 */
    .member-role-normal {
      color: var(--text-primary);
    }
    
    /* 全局文本颜色设置 */
    body {
      color: var(--text-primary);
    }
    
    /* 确保所有文本元素使用主题颜色 */
    p, h1, h2, h3, h4, h5, h6, span, div, label, input, textarea, button {
      color: var(--text-primary);
    }
    
    /* 表格内容使用主题颜色 */
    table, th, td {
      color: var(--text-primary);
    }
    
    /* 卡片标题使用主题颜色 */
    .card-title, .card-header h2 {
      color: var(--text-primary);
    }
    
    /* 表单元素文本使用主题颜色 */
    .form-label, .form-input, .form-textarea {
      color: var(--text-primary);
    }
    
    /* 用户选择器文本使用主题颜色 */
    .user-name, .user-search {
      color: var(--text-primary);
    }
    
    /* 空状态文本使用主题颜色 */
    .empty-state h3, .empty-state p {
      color: var(--text-primary);
    }

    .empty-icon {
      font-size: 48px;
      margin-bottom: 16px;
      opacity: 1;
      color: var(--text-primary);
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

    @keyframes slideInDown {
      from {
        opacity: 0;
        transform: translateY(-20px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    @keyframes popIn {
      from {
        transform: scale(0.9);
        opacity: 0;
      }
      to {
        transform: scale(1);
        opacity: 1;
      }
    }

    /* 深色模式增强 */
    [data-theme="dark"] .card {
      background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
      border: 2px solid #404040;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5),
                  0 0 0 1px rgba(255, 255, 255, 0.1);
    }

    [data-theme="dark"] .table-container {
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5),
                  0 0 0 1px rgba(255, 255, 255, 0.1);
      border: 2px solid #404040;
    }

    [data-theme="dark"] table {
      background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
    }

    [data-theme="dark"] th {
      background: linear-gradient(135deg, #333333, #262626);
    }

    [data-theme="dark"] tr:hover {
      background: rgba(255, 255, 255, 0.05);
    }

    /* 弹窗样式 */
    .modal {
      display: none;
      position: fixed;
      top: 0; left: 0;
      width: 100%; height: 100%;
      background: rgba(0, 0, 0, 0.4);
      justify-content: center;
      align-items: center;
      z-index: 1000;
    }
    
    .modal-content {
      background: var(--card-bg);
      padding: 30px;
      border-radius: 16px;
      width: 500px;
      max-height: 80vh;
      overflow-y: auto;
      box-shadow: var(--shadow-card);
      animation: popIn 0.3s ease;
    }

    .form-buttons {
      display: flex;
      gap: 15px;
      margin-top: 20px;
    }

    .btn-secondary {
      background: var(--gradient-secondary);
      color: var(--button-text);
      padding: 10px 16px;
      border: none;
      border-radius: 10px;
      font-weight: bold;
      font-size: 15px;
      cursor: pointer;
      flex: 1;
    }

    .btn-secondary:hover {
      transform: translateY(-1px);
      box-shadow: var(--shadow-medium);
    }

    /* 响应式设计 */
    @media (max-width: 768px) {
      body {
        padding: 20px 15px;
      }

      .top-nav {
        flex-direction: column;
        align-items: stretch;
      }

      .invite-form {
        grid-template-columns: 1fr;
      }

      .card {
        padding: 20px;
      }

      .page-title {
        font-size: 24px;
      }

      th, td {
        padding: 12px 16px;
        font-size: 14px;
      }

      .action-btn {
        padding: 6px 12px;
        margin-bottom: 4px;
      }
    }
  </style>
</head>
<body>
  
  
  <div class="container">
    <!-- 顶部导航 -->
    <div class="top-nav">
      <a href="group_view.php?group_id=<?= $group_id ?>" class="btn">
        <span>←</span>
        <span><?php echo Language::get('back_to_group_details'); ?></span>
      </a>
      <div style="display: flex; gap: 15px; flex-wrap: wrap;">
        <?php if ($isGroupAdmin): ?>
          <a href="?group_id=<?= $group_id ?>&manage=<?= $manageMode ? '0' : '1' ?>" class="btn btn-success">
            <span><?= $manageMode ? '📋' : '⚙️' ?></span>
            <span><?= $manageMode ? Language::get('end_management') : Language::get('management_mode') ?></span>
          </a>
        <?php endif; ?>
      </div>
    </div>

    <!-- 页面标题 -->
    <h1 class="page-title">
      <span>👥</span>
      <span><?php echo Language::get('member_list'); ?> - <?= htmlspecialchars($group_name) ?></span>
    </h1>

    <!-- 消息提示 -->
    <?php if (isset($success_message)): ?>
      <div class="message success">
        ✅ <?= htmlspecialchars($success_message) ?>
      </div>
    <?php endif; ?>

    <?php if (isset($error_message)): ?>
      <div class="message error">
        ❌ <?= htmlspecialchars($error_message) ?>
      </div>
    <?php endif; ?>

    <!-- 邀请用户按钮（仅在管理模式显示） -->
    <?php if ($hasInvitePermission && $manageMode): ?>
    <div class="top-nav" style="justify-content: flex-end; margin-bottom: 20px;">
      <button class="btn btn-primary" onclick="openInviteModal()">
        <span>📤</span>
        <span><?php echo Language::get('invite_user'); ?></span>
      </button>
    </div>
    <?php endif; ?>



    <!-- 成员列表 -->
    <div class="card">
      <div class="card-header">
        <h2 class="card-title">
          <span>👥</span>
          <span><?php echo Language::get('group_members'); ?> (<?= $members->num_rows ?>)</span>
        </h2>
      </div>
      
      <div class="table-container">
        <table>
          <thead>
            <tr>
              <th><?php echo Language::get('username'); ?></th>
              <th><?php echo Language::get('role'); ?></th>
              <?php if ($manageMode): ?><th><?php echo Language::get('actions'); ?></th><?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php while ($m = $members->fetch_assoc()): ?>
            <tr>
              <td>
                <strong><?= htmlspecialchars($m['username']) ?></strong>
              </td>
              <td>
                <?php if ($m['id'] == $group_creator_id): ?>
                  <span class="badge" style="background: var(--gradient-primary);">👑 <?php echo Language::get('group_owner'); ?></span>
                <?php elseif ($m['is_admin']): ?>
                  <span class="badge">🌟 <?php echo Language::get('administrator'); ?></span>
                <?php else: ?>
                  <span class="member-role-normal"><?php echo Language::get('regular_member'); ?></span>
                <?php endif; ?>
                
                <?php if ($manageMode && $m['id'] !== $user_id): ?>
                  <?php if ($m['can_invite']): ?>
                    <span class="badge" style="background: var(--gradient-success);">📤 <?php echo Language::get('can_invite'); ?></span>
                  <?php endif; ?>
                  <?php if ($m['can_edit_files']): ?>
                    <span class="badge" style="background: var(--gradient-warning);">✏️ <?php echo Language::get('can_edit_files'); ?></span>
                  <?php endif; ?>
                <?php endif; ?>
              </td>
              <?php if ($manageMode): ?>
              <td>
                <?php if (intval($m['id']) !== intval($user_id) && intval($m['id']) !== intval($group_creator_id)): ?>
                  <?php if ($isGroupAdmin): ?>
                    <form method="post" style="display:inline;">
                      <input type="hidden" name="target_user_id" value="<?= $m['id'] ?>">
                      <input type="hidden" name="new_status" value="<?= $m['is_admin'] ? '0' : '1' ?>">
                      <button type="submit" class="action-btn">
                        <?= $m['is_admin'] ? '📉 ' . Language::get('revoke_admin') : '📈 ' . Language::get('set_as_admin') ?>
                      </button>
                    </form>
                    
                    <!-- 权限管理按钮 -->
                    <button type="button" class="action-btn" style="background: var(--gradient-primary);" onclick="openPermissionModal(<?= $m['id'] ?>, '<?= htmlspecialchars($m['username']) ?>', <?= $m['is_admin'] ? 'true' : 'false' ?>, <?= $m['can_invite'] ? 'true' : 'false' ?>, <?= $m['can_edit_files'] ? 'true' : 'false' ?>)">
                      ⚙️ <?php echo Language::get('manage_permissions'); ?>
                    </button>
                  <?php endif; ?>
                  <?php if ($isGroupOwner && !$m['is_admin']): ?>
                    <form method="post" style="display:inline;" onsubmit="return confirm('<?php echo Language::get('confirm_remove_member'); ?>');">
                      <input type="hidden" name="remove_user_id" value="<?= $m['id'] ?>">
                      <button type="submit" class="action-btn remove-btn">🚫 <?php echo Language::get('remove_member'); ?></button>
                    </form>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="text-white">—</span>
                <?php endif; ?>
              </td>
              <?php endif; ?>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- 邀请用户弹窗 -->
  <div id="inviteModal" class="modal">
    <div class="modal-content">
      <h3>📤 <?php echo Language::get('invite_new_member'); ?></h3>
      <form method="post" id="inviteForm">
        <div class="form-group">
          <label class="form-label"><?php echo Language::get('select_user'); ?></label>
          <div class="user-selector">
            <input type="text" class="user-search" id="userSearch" placeholder="<?php echo Language::get('search_users'); ?>..." autocomplete="off">
            <div class="user-dropdown" id="userDropdown">
              <?php foreach ($availableUsers as $user): ?>
              <div class="user-option" data-user-id="<?= $user['id'] ?>" data-username="<?= htmlspecialchars($user['username']) ?>">
                <div class="user-avatar">
                  <?= strtoupper(mb_substr($user['username'], 0, 1)) ?>
                </div>
                <div class="user-info">
                  <div class="user-name"><?= htmlspecialchars($user['username']) ?></div>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
            
            <div class="selected-user" id="selectedUser">
              <div class="user-avatar" id="selectedAvatar"></div>
              <div class="user-info">
                <div class="user-name" id="selectedName"></div>
              </div>
              <button type="button" class="clear-selection" onclick="clearSelection()">✕</button>
            </div>
          </div>
          
          <input type="hidden" name="invite_user_id" id="inviteUserId" required>
          
          <label class="form-label" style="margin-top: 15px;"><?php echo Language::get('invite_message_optional'); ?></label>
          <textarea name="invite_message" class="form-input form-textarea" placeholder="<?php echo Language::get('enter_invite_message'); ?>"></textarea>
        </div>
        
        <div class="form-buttons">
          <button type="submit" class="btn btn-primary" id="inviteBtn" disabled>
            <span>📤</span>
            <span><?php echo Language::get('send_invitation'); ?></span>
          </button>
          <button type="button" class="btn btn-secondary" onclick="closeInviteModal()">
            <span>❌</span>
            <span><?php echo Language::get('cancel'); ?></span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- 权限管理弹窗 -->
  <div id="permissionModal" class="modal">
    <div class="modal-content">
      <h3>⚙️ <?php echo Language::get('manage_permissions'); ?> - <span id="permissionUserName"></span></h3>
      <form method="post" id="permissionForm">
        <input type="hidden" name="target_user_id" id="permissionUserId">
        
        <div class="form-group">
          <label class="form-label"><?php echo Language::get('permissions'); ?></label>
          
          <div style="display: flex; flex-direction: column; gap: 15px; margin: 20px 0;">
            <!-- 管理员权限 -->
            <div style="display: flex; align-items: center; justify-content: space-between; padding: 15px; background: var(--gradient-card); border-radius: 12px; border: 2px solid var(--border-color);">
              <div style="display: flex; align-items: center; gap: 10px;">
                <span style="font-size: 20px;">👑</span>
                <div>
                  <div style="font-weight: 600; color: var(--text-primary);"><?php echo Language::get('administrator'); ?></div>
                  <div style="font-size: 12px; color: var(--text-secondary);"><?php echo Language::get('admin_permission_desc'); ?></div>
                </div>
              </div>
              <label style="position: relative; display: inline-block; width: 50px; height: 24px;">
                <input type="checkbox" id="adminPermission" name="admin_status" style="opacity: 0; width: 0; height: 0;">
                <span style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; transition: .4s; border-radius: 24px;"></span>
                <span style="position: absolute; content: ''; height: 18px; width: 18px; left: 3px; bottom: 3px; background-color: white; transition: .4s; border-radius: 50%;"></span>
              </label>
            </div>
            
            <!-- 邀请权限 -->
            <div style="display: flex; align-items: center; justify-content: space-between; padding: 15px; background: var(--gradient-card); border-radius: 12px; border: 2px solid var(--border-color);">
              <div style="display: flex; align-items: center; gap: 10px;">
                <span style="font-size: 20px;">📤</span>
                <div>
                  <div style="font-weight: 600; color: var(--text-primary);"><?php echo Language::get('can_invite'); ?></div>
                  <div style="font-size: 12px; color: var(--text-secondary);"><?php echo Language::get('invite_permission_desc'); ?></div>
                </div>
              </div>
              <label style="position: relative; display: inline-block; width: 50px; height: 24px;">
                <input type="checkbox" id="invitePermission" name="invite_status" style="opacity: 0; width: 0; height: 0;">
                <span style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; transition: .4s; border-radius: 24px;"></span>
                <span style="position: absolute; content: ''; height: 18px; width: 18px; left: 3px; bottom: 3px; background-color: white; transition: .4s; border-radius: 50%;"></span>
              </label>
            </div>
            
            <!-- 编辑权限 -->
            <div style="display: flex; align-items: center; justify-content: space-between; padding: 15px; background: var(--gradient-card); border-radius: 12px; border: 2px solid var(--border-color);">
              <div style="display: flex; align-items: center; gap: 10px;">
                <span style="font-size: 20px;">✏️</span>
                <div>
                  <div style="font-weight: 600; color: var(--text-primary);"><?php echo Language::get('can_edit_files'); ?></div>
                  <div style="font-size: 12px; color: var(--text-secondary);"><?php echo Language::get('edit_permission_desc'); ?></div>
                </div>
              </div>
              <label style="position: relative; display: inline-block; width: 50px; height: 24px;">
                <input type="checkbox" id="editPermission" name="edit_status" style="opacity: 0; width: 0; height: 0;">
                <span style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #ccc; transition: .4s; border-radius: 24px;"></span>
                <span style="position: absolute; content: ''; height: 18px; width: 18px; left: 3px; bottom: 3px; background-color: white; transition: .4s; border-radius: 50%;"></span>
              </label>
            </div>
          </div>
        </div>
        
        <div class="form-buttons">
          <button type="submit" class="btn btn-primary">
            <span>💾</span>
            <span><?php echo Language::get('save_changes'); ?></span>
          </button>
          <button type="button" class="btn btn-secondary" onclick="closePermissionModal()">
            <span>❌</span>
            <span><?php echo Language::get('cancel'); ?></span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <script>
    // 用户选择器功能
    const userSearch = document.getElementById('userSearch');
    const userDropdown = document.getElementById('userDropdown');
    const selectedUser = document.getElementById('selectedUser');
    const selectedAvatar = document.getElementById('selectedAvatar');
    const selectedName = document.getElementById('selectedName');
    const inviteUserId = document.getElementById('inviteUserId');
    const inviteBtn = document.getElementById('inviteBtn');
    const userOptions = document.querySelectorAll('.user-option');

    let isDropdownOpen = false;
    let selectedUserId = null;

    // 显示下拉列表
    function showDropdown() {
      userDropdown.style.display = 'block';
      isDropdownOpen = true;
      userSearch.style.borderRadius = '12px 12px 0 0';
    }

    // 隐藏下拉列表
    function hideDropdown() {
      userDropdown.style.display = 'none';
      isDropdownOpen = false;
      userSearch.style.borderRadius = '12px';
    }

    // 搜索用户
    function filterUsers(searchTerm) {
      const term = searchTerm.toLowerCase();
      let hasVisibleOptions = false;

      userOptions.forEach(option => {
        const username = option.dataset.username.toLowerCase();
        if (username.includes(term)) {
          option.style.display = 'flex';
          hasVisibleOptions = true;
        } else {
          option.style.display = 'none';
        }
      });

      // 如果没有匹配的用户，显示提示
      const existingNoUsers = userDropdown.querySelector('.no-users');
      if (!hasVisibleOptions && !existingNoUsers) {
        const noUsersDiv = document.createElement('div');
        noUsersDiv.className = 'no-users';
        noUsersDiv.textContent = '<?php echo Language::get('no_matching_users'); ?>';
        userDropdown.appendChild(noUsersDiv);
      } else if (hasVisibleOptions && existingNoUsers) {
        existingNoUsers.remove();
      }
    }

    // 选择用户
    function selectUser(userId, username) {
      selectedUserId = userId;
      inviteUserId.value = userId;
      
      // 显示选中的用户
      selectedAvatar.textContent = username.charAt(0).toUpperCase();
      selectedName.textContent = username;
      selectedUser.classList.add('show');
      
      // 隐藏搜索框和下拉列表
      userSearch.style.display = 'none';
      hideDropdown();
      
      // 启用提交按钮
      inviteBtn.disabled = false;
      
      // 清空搜索框
      userSearch.value = '';
    }

    // 清除选择
    function clearSelection() {
      selectedUserId = null;
      inviteUserId.value = '';
      selectedUser.classList.remove('show');
      userSearch.style.display = 'block';
      inviteBtn.disabled = true;
      
      // 重置用户选项显示
      userOptions.forEach(option => {
        option.style.display = 'flex';
      });
      
      // 移除无用户提示
      const existingNoUsers = userDropdown.querySelector('.no-users');
      if (existingNoUsers) {
        existingNoUsers.remove();
      }
    }

    // 事件监听器
    if (userSearch) {
      // 搜索框获得焦点时显示下拉列表
      userSearch.addEventListener('focus', () => {
        if (!selectedUserId) {
          showDropdown();
        }
      });

      // 搜索框输入时过滤用户
      userSearch.addEventListener('input', (e) => {
        const searchTerm = e.target.value;
        if (!isDropdownOpen) {
          showDropdown();
        }
        filterUsers(searchTerm);
      });

      // 键盘导航
      userSearch.addEventListener('keydown', (e) => {
        if (!isDropdownOpen) return;

        const visibleOptions = Array.from(userOptions).filter(option => 
          option.style.display !== 'none'
        );

        if (visibleOptions.length === 0) return;

        const currentSelected = userDropdown.querySelector('.user-option.selected');
        let currentIndex = currentSelected ? visibleOptions.indexOf(currentSelected) : -1;

        if (e.key === 'ArrowDown') {
          e.preventDefault();
          if (currentSelected) currentSelected.classList.remove('selected');
          currentIndex = (currentIndex + 1) % visibleOptions.length;
          visibleOptions[currentIndex].classList.add('selected');
        } else if (e.key === 'ArrowUp') {
          e.preventDefault();
          if (currentSelected) currentSelected.classList.remove('selected');
          currentIndex = currentIndex <= 0 ? visibleOptions.length - 1 : currentIndex - 1;
          visibleOptions[currentIndex].classList.add('selected');
        } else if (e.key === 'Enter') {
          e.preventDefault();
          if (currentSelected) {
            const userId = currentSelected.dataset.userId;
            const username = currentSelected.dataset.username;
            selectUser(userId, username);
          }
        } else if (e.key === 'Escape') {
          hideDropdown();
        }
      });
    }

    // 用户选项点击事件
    userOptions.forEach(option => {
      option.addEventListener('click', () => {
        const userId = option.dataset.userId;
        const username = option.dataset.username;
        selectUser(userId, username);
      });

      // 鼠标悬停效果
      option.addEventListener('mouseenter', () => {
        userOptions.forEach(opt => opt.classList.remove('selected'));
        option.classList.add('selected');
      });
    });

    // 点击外部关闭下拉列表
    document.addEventListener('click', (e) => {
      if (!e.target.closest('.user-selector')) {
        hideDropdown();
      }
    });

    // 表单提交验证
    if (document.getElementById('inviteForm')) {
      document.getElementById('inviteForm').addEventListener('submit', (e) => {
        if (!selectedUserId) {
          e.preventDefault();
          alert('<?php echo Language::get('please_select_user_to_invite'); ?>');
        }
      });
    }

    // 弹窗控制函数
    function openInviteModal() {
      document.getElementById('inviteModal').style.display = 'flex';
      document.body.style.overflow = 'hidden';
      // 重置表单
      document.getElementById('inviteForm').reset();
      clearSelection();
    }

    function closeInviteModal() {
      document.getElementById('inviteModal').style.display = 'none';
      document.body.style.overflow = 'auto';
    }

    // 权限管理弹窗功能
    function openPermissionModal(userId, username, isAdmin, canInvite, canEdit) {
      document.getElementById('permissionModal').style.display = 'flex';
      document.body.style.overflow = 'hidden';
      
      // 设置用户信息
      document.getElementById('permissionUserId').value = userId;
      document.getElementById('permissionUserName').textContent = username;
      
      // 设置权限状态
      document.getElementById('adminPermission').checked = isAdmin;
      document.getElementById('invitePermission').checked = canInvite;
      document.getElementById('editPermission').checked = canEdit;
      
      // 更新开关样式
      updateToggleStyles();
    }

    function closePermissionModal() {
      document.getElementById('permissionModal').style.display = 'none';
      document.body.style.overflow = 'auto';
    }

    function updateToggleStyles() {
      // 更新管理员权限开关
      const adminToggle = document.querySelector('#adminPermission + span');
      const adminSlider = document.querySelector('#adminPermission + span + span');
      if (document.getElementById('adminPermission').checked) {
        adminToggle.style.backgroundColor = '#4CAF50';
        adminSlider.style.transform = 'translateX(26px)';
      } else {
        adminToggle.style.backgroundColor = '#ccc';
        adminSlider.style.transform = 'translateX(0)';
      }
      
      // 更新邀请权限开关
      const inviteToggle = document.querySelector('#invitePermission + span');
      const inviteSlider = document.querySelector('#invitePermission + span + span');
      if (document.getElementById('invitePermission').checked) {
        inviteToggle.style.backgroundColor = '#4CAF50';
        inviteSlider.style.transform = 'translateX(26px)';
      } else {
        inviteToggle.style.backgroundColor = '#ccc';
        inviteSlider.style.transform = 'translateX(0)';
      }
      
      // 更新编辑权限开关
      const editToggle = document.querySelector('#editPermission + span');
      const editSlider = document.querySelector('#editPermission + span + span');
      if (document.getElementById('editPermission').checked) {
        editToggle.style.backgroundColor = '#4CAF50';
        editSlider.style.transform = 'translateX(26px)';
      } else {
        editToggle.style.backgroundColor = '#ccc';
        editSlider.style.transform = 'translateX(0)';
      }
    }

    // 权限开关事件监听
    document.getElementById('adminPermission').addEventListener('change', updateToggleStyles);
    document.getElementById('invitePermission').addEventListener('change', updateToggleStyles);
    document.getElementById('editPermission').addEventListener('change', updateToggleStyles);

    // 权限表单提交处理
    document.getElementById('permissionForm').addEventListener('submit', function(e) {
      e.preventDefault();
      
      const userId = document.getElementById('permissionUserId').value;
      const isAdmin = document.getElementById('adminPermission').checked ? '1' : '0';
      const canInvite = document.getElementById('invitePermission').checked ? '1' : '0';
      const canEdit = document.getElementById('editPermission').checked ? '1' : '0';
      
      // 提交管理员权限
      if (isAdmin !== document.getElementById('adminPermission').dataset.original === 'true' ? '1' : '0') {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
          <input type="hidden" name="target_user_id" value="${userId}">
          <input type="hidden" name="new_status" value="${isAdmin}">
        `;
        document.body.appendChild(form);
        form.submit();
        return;
      }
      
      // 提交邀请权限
      if (canInvite !== document.getElementById('invitePermission').dataset.original === 'true' ? '1' : '0') {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
          <input type="hidden" name="target_user_id" value="${userId}">
          <input type="hidden" name="permission_type" value="can_invite">
          <input type="hidden" name="new_status" value="${canInvite}">
        `;
        document.body.appendChild(form);
        form.submit();
        return;
      }
      
      // 提交编辑权限
      if (canEdit !== document.getElementById('editPermission').dataset.original === 'true' ? '1' : '0') {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
          <input type="hidden" name="target_user_id" value="${userId}">
          <input type="hidden" name="permission_type" value="can_edit_files">
          <input type="hidden" name="new_status" value="${canEdit}">
        `;
        document.body.appendChild(form);
        form.submit();
        return;
      }
      
      // 如果没有变化，关闭弹窗
      closePermissionModal();
    });

    // 全局函数供HTML调用
    window.clearSelection = clearSelection;
    window.openInviteModal = openInviteModal;
    window.closeInviteModal = closeInviteModal;
    window.openPermissionModal = openPermissionModal;
    window.closePermissionModal = closePermissionModal;
  </script>

  <!-- 引入主题切换器 -->
  <script src="theme_switcher.js"></script>
</body>
</html>
