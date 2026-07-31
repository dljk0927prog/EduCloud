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

$current_user_id = $_SESSION['user']['id'];
$group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
if ($group_id <= 0) die("群组不存在");

// 检测是否为访客模式
$isGuest = isset($_GET['guest']) && $_GET['guest'] == '1';

// 检查用户权限
$isGroupOwner = false;
$isGroupAdmin = false;

if (!$isGuest) {
    // 检查是否为群主
    $owner_check = $conn->prepare("SELECT creator_id FROM `groups` WHERE id = ?");
    $owner_check->bind_param("i", $group_id);
    $owner_check->execute();
    $owner_result = $owner_check->get_result()->fetch_assoc();
    if ($owner_result && $owner_result['creator_id'] == $current_user_id) {
        $isGroupOwner = true;
    }

    // 检查是否为群组管理员
    if (!$isGroupOwner) {
        $admin_check = $conn->prepare("SELECT is_admin FROM group_members WHERE group_id = ? AND user_id = ?");
        $admin_check->bind_param("ii", $group_id, $current_user_id);
        $admin_check->execute();
        $admin_result = $admin_check->get_result()->fetch_assoc();
        if ($admin_result && $admin_result['is_admin'] == 1) {
            $isGroupAdmin = true;
        }
    }
}

// 获取群组信息（包括邀请码）
$stmt = $conn->prepare("SELECT group_name, join_code FROM `groups` WHERE id = ?");
$stmt->bind_param("i", $group_id);
$stmt->execute();
$group = $stmt->get_result()->fetch_assoc();
if (!$group) die("群组不存在");

// 获取群组文件和上传者信息（包括从files表和group_files表）
$all_files = [];

// 查询 files 表中的群组文件
$fstmt = $conn->prepare("
    SELECT 
      f.id,
      f.filename,
      f.filepath,
      f.uploaded_at,
      f.uploader,
      u.username AS uploader_name,
      'files' as source
    FROM files f
    LEFT JOIN users u ON f.uploader = u.id
    WHERE f.group_id = ?
    ORDER BY f.uploaded_at DESC
");
$fstmt->bind_param("i", $group_id);
$fstmt->execute();
$files_result = $fstmt->get_result();

while ($file = $files_result->fetch_assoc()) {
    // 为 files 表文件添加唯一标识符
    $file['unique_id'] = 'files_' . $file['id'];
    $all_files[] = $file;
}

// 不再查询 group_files 表，所有群组文件都从 files 表获取

// 按上传时间排序
usort($all_files, function($a, $b) {
    return strtotime($b['uploaded_at']) - strtotime($a['uploaded_at']);
});
?>
<!DOCTYPE html>
<html lang="<?php echo Language::getCurrentLang(); ?>" data-theme="<?php echo $current_theme; ?>">
<head>
  <meta charset="UTF-8">
  <title>📂 群组文件 - <?= htmlspecialchars($group['group_name']) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <link href="theme.css" rel="stylesheet">
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: var(--bg-primary);
      color: var(--text-primary);
      padding: 30px;
      transition: all 0.3s ease;
    }
    .top-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
    }
    .left-controls {
      display: flex;
      gap: 10px;
      align-items: center;
    }
    h2 {
      margin-bottom: 20px;
      color: var(--text-primary);
    }
    table {
      width: 100%;
      border-collapse: collapse;
      background: var(--card-bg);
      box-shadow: 0 6px 20px var(--shadow-color);
      border-radius: 12px;
      overflow: hidden;
      border: 1px solid var(--border-color);
    }
    th, td {
      padding: 14px 18px;
      text-align: left;
      border-bottom: 1px solid var(--border-color);
      vertical-align: middle;
      color: var(--text-primary);
    }
    th {
      background: var(--bg-secondary);
      font-weight: 600;
      color: var(--text-primary);
    }
    tr:hover {
      background-color: var(--bg-tertiary);
    }
    img.preview {
      max-width: 100px;
      max-height: 60px;
      border-radius: 6px;
      box-shadow: 0 2px 6px var(--shadow-color);
    }
    .btn {
      background: var(--button-bg);
      color: var(--button-text);
      padding: 8px 14px;
      border-radius: 8px;
      text-decoration: none;
      font-size: 14px;
      border: none;
      cursor: pointer;
      transition: all 0.3s ease;
    }
    .btn:hover {
      background: var(--button-hover);
      transform: translateY(-1px);
    }
    .search-input {
      padding: 8px 12px;
      border: 1px solid var(--border-color);
      border-radius: 6px;
      background: var(--input-bg);
      color: var(--text-primary);
      font-size: 14px;
    }
    .search-input:focus {
      outline: none;
      border-color: var(--input-focus);
      box-shadow: 0 0 0 2px rgba(111, 203, 255, 0.25);
    }
    .delete-btn {
      color: var(--danger-color);
      cursor: pointer;
      text-decoration: underline;
      opacity: 0;
      transition: opacity 0.3s ease;
    }
    .delete-btn.visible {
      opacity: 1;
    }
    .delete-btn:hover {
      color: var(--danger-color);
      opacity: 0.8;
    }
    
    .delete-btn.disabled {
      color: var(--text-secondary);
      cursor: not-allowed;
      opacity: 0.5;
      text-decoration: none;
    }
    
    /* 权限警告样式 */
    .permission-warning {
      background: linear-gradient(135deg, #ff6b6b, #ff8e8e);
      color: white;
      padding: 12px 20px;
      border-radius: 8px;
      margin-bottom: 15px;
      display: flex;
      align-items: center;
      gap: 10px;
      box-shadow: 0 4px 12px rgba(255, 107, 107, 0.3);
      animation: slideIn 0.3s ease;
    }
    
    .warning-icon {
      font-size: 18px;
      animation: pulse 2s infinite;
    }
    
    .warning-text {
      font-weight: 500;
      font-size: 14px;
    }
    
    @keyframes slideIn {
      from {
        opacity: 0;
        transform: translateY(-10px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }
    
    @keyframes pulse {
      0%, 100% { transform: scale(1); }
      50% { transform: scale(1.1); }
    }
    
    /* 禁用状态的批量删除按钮 */
    .toolbar-btn.disabled {
      opacity: 0.5;
      cursor: not-allowed;
      background: var(--text-secondary);
    }
    
    .toolbar-btn.disabled:hover {
      transform: none;
      background: var(--text-secondary);
    }
    
    .delete-btn.disabled:hover {
      color: var(--text-secondary);
      opacity: 0.5;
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
    
    tr.selected {
        background: rgba(79, 172, 254, 0.1) !important;
        border: 2px solid #4facfe !important;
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
    
    /* 模态框样式 */
    .modal {
        display: none;
        position: fixed;
        z-index: 10000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(5px);
        justify-content: center;
        align-items: center;
    }
    
    .modal-content {
        background: var(--card-bg);
        padding: 30px;
        border-radius: 12px;
        width: 480px;
        border: 1px solid var(--border-color);
        box-shadow: 0 8px 24px var(--shadow-color);
    }
    
    @keyframes modalSlideIn {
        from {
            opacity: 0;
            transform: translateY(-50px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .modal-header {
        padding: 20px 25px;
        border-bottom: 1px solid var(--border-color);
        display: flex;
        justify-content: space-between;
        align-items: center;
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
    
    /* 深色模式适配 */
    [data-theme="dark"] .modal-content {
        background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
        border: 2px solid #404040;
    }
    
    [data-theme="dark"] .form-select {
        background: #333;
        border-color: #555;
    }
    
    [data-theme="dark"] .selected-files-list {
        background: #2a2a2a;
        border-color: #555;
    }
  </style>
</head>
<body data-theme="<?php echo $current_theme; ?>" class="<?php echo isset($_GET['manage']) && $_GET['manage'] === '1' ? 'manage-mode' : ''; ?>">

<div class="top-bar">
  <div class="left-controls">
      <a href="group_view.php?group_id=<?= $group_id ?><?= $isGuest ? '&guest=1' : '' ?>" class="btn">← <?php echo Language::get('back_to_group'); ?></a>
    <input type="text" id="searchInput" class="search-input" placeholder="🔍 <?php echo Language::get('search_files'); ?>" onkeyup="filterFiles()">
  </div>
    <?php if (!$isGuest): ?>
      <button class="btn" id="toggleManageBtn" onclick="toggleManage()">🛠️ <?php echo Language::get('manage_files'); ?></button>
    <?php else: ?>
      <button class="btn" onclick="requestJoinGroup()" style="background: linear-gradient(135deg, #4CAF50, #45a049);">🤝 申请加入群组</button>
    <?php endif; ?>
</div>

<h2>📂 <?php echo Language::get('group_files'); ?> — <?= htmlspecialchars($group['group_name']) ?></h2>

<?php if ($isGuest): ?>
  <div style="background: #ff9800; color: white; padding: 12px 20px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-size: 14px; font-weight: 500;">
    👁️ 访客模式 - 仅可浏览，不可操作文件
  </div>
<?php endif; ?>

<table id="fileTable">
  <thead>
    <tr>
      <th><?php echo Language::get('preview'); ?></th>
      <th><?php echo Language::get('filename'); ?></th>
      <th><?php echo Language::get('uploader'); ?></th>
      <th><?php echo Language::get('upload_time'); ?></th>
      <th><?php echo Language::get('actions'); ?></th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($all_files as $f):
        $ext = strtolower(pathinfo($f['filename'], PATHINFO_EXTENSION));
        $isImg = in_array($ext, ['jpg','jpeg','png','gif','webp']);
        $isOwner = ($f['uploader'] == $current_user_id);
    ?>
          <tr data-file-id="<?= $f['id'] ?>" data-uploader="<?= $f['uploader'] ?>" data-can-delete="<?= ($isGuest ? '0' : ($isGroupOwner || $isGroupAdmin || $f['uploader'] == $current_user_id)) ? '1' : '0' ?>">
      <td style="position: relative;">
        <?php if (!$isGuest): ?>
          <input type="checkbox" class="file-checkbox" data-file-id="<?= $f['id'] ?>" data-can-delete="<?= ($isGroupOwner || $isGroupAdmin || $f['uploader'] == $current_user_id) ? '1' : '0' ?>">
        <?php endif; ?>
        <?php if ($isImg): ?>
          <img
            src="<?= htmlspecialchars($f['filepath']) ?>"
            class="preview"
            onclick="window.open('<?= htmlspecialchars($f['filepath']) ?>','_blank')"
          >
        <?php else: ?>
          📄
        <?php endif; ?>
      </td>
      <td class="file-name">
        <?= htmlspecialchars($f['filename']) ?>
        <?php if ($f['source'] === 'files'): ?>
          <span style="color: #4facfe; font-size: 12px;">📁</span>
        <?php endif; ?>
      </td>
      <td><?= htmlspecialchars($f['uploader_name'] ?? '未知') ?></td>
      <td><?= htmlspecialchars($f['uploaded_at']) ?></td>
      <td>
        <?php if (!$isGuest): ?>
          <a href="<?= htmlspecialchars($f['filepath']) ?>" download><?php echo Language::get('download'); ?></a>
          |
          <span class="delete-btn <?= ($isGroupOwner || $isGroupAdmin || $f['uploader'] == $current_user_id) ? '' : 'disabled' ?>" 
                onclick="<?= ($isGroupOwner || $isGroupAdmin || $f['uploader'] == $current_user_id) ? 'deleteFile(' . $f['id'] . ', this)' : 'alert(\'' . Language::get('insufficient_permission_delete') . '\')' ?>"
                title="<?= ($isGroupOwner || $isGroupAdmin || $f['uploader'] == $current_user_id) ? Language::get('click_to_delete_file') : Language::get('insufficient_permission_delete') ?>">
            <?php echo Language::get('delete'); ?>
          </span>
        <?php else: ?>
          <span style="color: #999; font-style: italic;">仅可浏览</span>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </tbody>
  </table>

<!-- 批量操作工具栏（访客模式下隐藏） -->
<?php if (!$isGuest): ?>
<div id="bulkActionsToolbar" class="bulk-actions-toolbar">
  <!-- 权限提示信息 -->
  <div id="permissionWarning" class="permission-warning" style="display: none;">
    <span class="warning-icon">⚠️</span>
    <span class="warning-text"><?php echo Language::get('selected_others_files_cannot_bulk_delete'); ?></span>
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
      <button class="toolbar-btn delete-btn-bulk" onclick="bulkActions.deleteSelected()">
        <span>🗑️</span>
        <span><?php echo Language::get('delete_selected'); ?></span>
      </button>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- 移动文件模态框（访客模式下隐藏） -->
<?php if (!$isGuest): ?>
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
          // 获取群组文件夹列表
          $folderStmt = $conn->prepare("SELECT id, name FROM group_folders WHERE group_id = ? ORDER BY name");
          $folderStmt->bind_param("i", $group_id);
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
<?php endif; ?>

<script>
// 从 PHP 获取语言文本
const exitManagementText = '<?php echo Language::get('exit_management'); ?>';
const manageFilesText = '<?php echo Language::get('manage_files'); ?>';
const confirmDeleteText = '<?php echo Language::get('confirm_delete_file'); ?>';
const networkErrorText = '<?php echo Language::get('network_error'); ?>';
const formatErrorText = '<?php echo Language::get('format_error'); ?>';
const deleteFailedText = '<?php echo Language::get('delete_failed'); ?>';
const pleaseSelectFilesText = '<?php echo Language::get('please_select_files_to_download'); ?>';
const downloadStartedText = '<?php echo Language::get('download_started'); ?>';
const downloadMultipleFilesText = '<?php echo Language::get('download_multiple_files'); ?>';
const downloadMultipleFilesConfirmText = '<?php echo Language::get('download_multiple_files_confirm'); ?>';
const pleaseSelectFilesToDeleteText = '<?php echo Language::get('please_select_files_to_delete'); ?>';
const insufficientPermissionText = '<?php echo Language::get('insufficient_permission'); ?>';
const insufficientPermissionDeleteText = '<?php echo Language::get('insufficient_permission_delete_files'); ?>';
const insufficientPermissionMoveText = '<?php echo Language::get('insufficient_permission_move_files'); ?>';
const pleaseSelectFilesToMoveText = '<?php echo Language::get('please_select_files_to_move'); ?>';
const pleaseSelectTargetFolderText = '<?php echo Language::get('please_select_target_folder'); ?>';
const fileIdText = '<?php echo Language::get('file_id'); ?>';
const confirmDeleteSelectedFilesText = '<?php echo Language::get('confirm_delete_selected_files'); ?>';
const deleteSuccessText = '<?php echo Language::get('delete_success'); ?>';
const moveSuccessText = '<?php echo Language::get('move_success'); ?>';
const moveFailedText = '<?php echo Language::get('move_failed'); ?>';

let isManaging = false;

function toggleManage() {
  isManaging = !isManaging;
  document.body.classList.toggle('manage-mode', isManaging);
  
  document.querySelectorAll('.delete-btn').forEach(btn => {
    if (isManaging) {
      btn.classList.add('visible');
    } else {
      btn.classList.remove('visible');
    }
  });
  
  document.getElementById('toggleManageBtn').textContent = isManaging ? '❌ ' + exitManagementText : '🛠️ ' + manageFilesText;
  
  // 如果退出管理模式，清除选择
  if (!isManaging) {
    bulkActions.clearSelection();
  }
}

function filterFiles() {
  const keyword = document.getElementById("searchInput").value.toLowerCase();
  const rows = document.querySelectorAll("#fileTable tbody tr");
  rows.forEach(row => {
    const name = row.querySelector(".file-name").textContent.toLowerCase();
    row.style.display = name.includes(keyword) ? "" : "none";
  });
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
                join_code: '<?= $group['join_code'] ?? '' ?>'
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('✅ 申请成功！您已加入群组，现在可以正常使用所有功能了。');
            // 刷新页面，移除访客模式
            location.href = 'group_files.php?group_id=<?= $group_id ?>';
        } else {
            throw new Error(data.error || '申请加入群组失败');
        }
        
    } catch (error) {
        console.error('Request join group error:', error);
        alert('申请失败: ' + error.message);
    }
  }

  // 把 PHP 变量嵌进来，保证 JS 里有正确的 group_id
  const GROUP_ID = <?= $group_id ?>;

  function deleteFile(fileId, element) {
    if (!confirm(confirmDeleteText)) return;

    const xhr = new XMLHttpRequest();
    xhr.open("POST", "delete_file.php", true);
    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    xhr.onload = function () {
      if (xhr.status !== 200) {
        return alert(networkErrorText + "：" + xhr.status);
      }
      let res;
      try {
        res = JSON.parse(xhr.responseText);
      } catch (e) {
        return alert(formatErrorText + "：" + xhr.responseText);
      }
      if (res.success) {
        element.closest("tr").remove();
      } else {
        alert(deleteFailedText + "：" + res.message);
      }
    };
    // 关键：这里一定要把 group_id 一并传
    xhr.send("file_id=" + fileId + "&group_id=" + GROUP_ID);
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
          
          // 监听文件行点击（仅在管理模式下）
          document.addEventListener('click', (e) => {
              if (document.body.classList.contains('manage-mode')) {
                  const fileRow = e.target.closest('tr');
                  if (fileRow && !e.target.matches('a, button, input, .delete-btn, .preview')) {
                      const checkbox = fileRow.querySelector('.file-checkbox');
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
          const fileRow = checkbox.closest('tr');
          
          if (checkbox.checked) {
              this.selectedFiles.add(fileId);
              fileRow?.classList.add('selected');
          } else {
              this.selectedFiles.delete(fileId);
              fileRow?.classList.remove('selected');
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
          const deleteBtn = document.querySelector('.delete-btn-bulk');
          
          if (!permissionWarning || !deleteBtn) return;
          
          let hasUnauthorizedFiles = false;
          let canDeleteAll = true;
          
          // 检查选中的文件权限
          this.selectedFiles.forEach(fileId => {
              const fileRow = document.querySelector(`tr[data-file-id="${fileId}"]`);
              if (fileRow) {
                  const canDelete = fileRow.dataset.canDelete === '1';
                  if (!canDelete) {
                      hasUnauthorizedFiles = true;
                      canDeleteAll = false;
                  }
              }
          });
          
          // 显示/隐藏权限警告和设置按钮状态
          if (hasUnauthorizedFiles) {
              permissionWarning.style.display = 'block';
              permissionWarning.querySelector('.warning-text').textContent = '选中了不属于自己的文件，不可进行批量删除';
              deleteBtn.disabled = true;
              deleteBtn.classList.add('disabled');
              deleteBtn.title = '选中的文件包含无权限删除的文件';
          } else {
              permissionWarning.style.display = 'none';
              deleteBtn.disabled = false;
              deleteBtn.classList.remove('disabled');
              deleteBtn.title = '';
          }
          
          // 如果用户没有批量删除权限，检查是否可以删除自己的文件
          if (!<?= ($isGroupOwner || $isGroupAdmin) ? 'true' : 'false' ?>) {
              // 普通成员只能删除自己的文件
              let hasOwnFiles = false;
              let hasOthersFiles = false;
              
              this.selectedFiles.forEach(fileId => {
                  const fileRow = document.querySelector(`tr[data-file-id="${fileId}"]`);
                  if (fileRow) {
                      const uploaderId = fileRow.dataset.uploader;
                      const currentUserId = '<?= $current_user_id ?>';
                      
                      if (uploaderId === currentUserId) {
                          hasOwnFiles = true;
                      } else {
                          hasOthersFiles = true;
                      }
                  }
              });
              
              if (hasOthersFiles) {
                  // 包含他人文件，禁用删除
                  deleteBtn.disabled = true;
                  deleteBtn.classList.add('disabled');
                  deleteBtn.title = '不能删除他人的文件';
                  permissionWarning.style.display = 'block';
                  permissionWarning.querySelector('.warning-text').textContent = '选中了不属于自己的文件，不可进行批量删除';
              } else if (hasOwnFiles && !hasOthersFiles) {
                  // 只包含自己的文件，允许删除
                  deleteBtn.disabled = false;
                  deleteBtn.classList.remove('disabled');
                  deleteBtn.title = '可以删除自己的文件';
                  permissionWarning.style.display = 'none';
              } else {
                  // 没有选择文件
                  deleteBtn.disabled = true;
                  deleteBtn.classList.add('disabled');
                  deleteBtn.title = '请选择要删除的文件';
              }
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
            alert(pleaseSelectFilesText);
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
                  throw new Error(data.error || '下载失败');
              }
              
          } catch (error) {
              console.error('Download error:', error);
              alert('下载失败: ' + error.message);
          }
      },
      
      async deleteSelected() {
                  if (this.selectedFiles.size === 0) {
            alert(pleaseSelectFilesToDeleteText);
            return;
        }
          
          // 检查权限：只能删除自己有权限删除的文件
          let unauthorizedFiles = [];
          this.selectedFiles.forEach(fileId => {
              const fileRow = document.querySelector(`tr[data-file-id="${fileId}"]`);
              if (fileRow && fileRow.dataset.canDelete !== '1') {
                  const fileName = fileRow.querySelector('.file-name')?.textContent || `${fileIdText}: ${fileId}`;
                  unauthorizedFiles.push(fileName);
              }
          });
          
          if (unauthorizedFiles.length > 0) {
              alert(`${insufficientPermissionText}！${insufficientPermissionDeleteText}：\n${unauthorizedFiles.join('\n')}\n\n${insufficientPermissionDeleteText}`);
              return;
          }
          
          if (!confirm(confirmDeleteSelectedFilesText.replace('{count}', this.selectedFiles.size))) {
              return;
          }
          
          try {
              const response = await fetch('bulk_delete_files.php', {
                  method: 'POST',
                  headers: {
                      'Content-Type': 'application/json',
                  },
                  body: JSON.stringify({
                      file_ids: Array.from(this.selectedFiles),
                      group_id: <?= $group_id ?>
                  })
              });
              
              const data = await response.json();
              
              if (data.success) {
                  alert(deleteSuccessText.replace('{count}', data.deleted_count));
                  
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
      
      // 显示移动文件模态框
      showMoveModal() {
          if (this.selectedFiles.size === 0) {
              alert(pleaseSelectFilesToMoveText);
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
              const fileRow = document.querySelector(`tr[data-file-id="${fileId}"]`);
              if (fileRow) {
                  const fileName = fileRow.querySelector('.file-name').textContent;
                  const fileIcon = fileRow.querySelector('td:first-child').innerHTML.includes('📄') ? '📄' : '🖼️';
                  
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
              alert(pleaseSelectTargetFolderText);
              return;
          }
          
          if (this.selectedFiles.size === 0) {
              alert(pleaseSelectFilesToMoveText);
              return;
          }
          
          // 检查权限：只能移动自己有权限删除的文件
          let unauthorizedFiles = [];
          this.selectedFiles.forEach(fileId => {
              const fileRow = document.querySelector(`tr[data-file-id="${fileId}"]`);
              if (fileRow && fileRow.dataset.canDelete !== '1') {
                  const fileName = fileRow.querySelector('.file-name')?.textContent || `${fileIdText}: ${fileId}`;
                  unauthorizedFiles.push(fileName);
              }
          });
          
          if (unauthorizedFiles.length > 0) {
              alert(`${insufficientPermissionText}！${insufficientPermissionMoveText}：\n${unauthorizedFiles.join('\n')}\n\n${insufficientPermissionMoveText}`);
              return;
          }
          
          // 直接使用文件ID，现在都是files表
          const parsedFileIds = [];
          this.selectedFiles.forEach(fileId => {
              parsedFileIds.push({
                  id: parseInt(fileId),
                  source: 'files'
              });
          });
          
          try {
              const response = await fetch('move_files_to_group_folder.php', {
                  method: 'POST',
                  headers: {
                      'Content-Type': 'application/json',
                  },
                  body: JSON.stringify({
                      file_data: parsedFileIds,
                      target_folder_id: targetFolderId,
                      group_id: GROUP_ID
                  })
              });
              
              const data = await response.json();
              
              if (data.success) {
                  alert(moveSuccessText.replace('{count}', data.moved_count));
                  
                  // 关闭模态框
                  this.closeMoveModal();
                  
                  // 清除选择并刷新页面
                  this.clearSelection();
                  location.reload();
                  
              } else {
                  throw new Error(data.error || moveFailedText);
              }
              
          } catch (error) {
              console.error('Move error:', error);
              alert(moveFailedText + ': ' + error.message);
          }
      }
  };
  
  // 页面加载完成后初始化批量操作功能
  document.addEventListener('DOMContentLoaded', function() {
      bulkActions.init();
  });
  
  // 点击模态框外部关闭
  window.addEventListener('click', function(e) {
      const modal = document.getElementById('moveFilesModal');
      if (e.target === modal) {
          bulkActions.closeMoveModal();
      }
  });
</script>

  <!-- 引入主题切换器 -->
  <script src="theme_switcher.js"></script>
</body>
</html>
