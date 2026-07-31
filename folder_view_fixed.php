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

if (!isset($_SESSION['user']['id'])) {
    header("Location: login.php");
    exit();
}

$user_id     = $_SESSION['user']['id'];
$folder_id   = intval($_GET['folder_id'] ?? 0);
$manage_mode = isset($_GET['manage']) && $_GET['manage'] == 1;

// 查询用户的文件夹（用于移动和复制操作）
$folders_sql = "SELECT id, folder_name FROM folders WHERE creator_id = ? ORDER BY folder_name";
$folders_stmt = $conn->prepare($folders_sql);
$folders_stmt->bind_param("i", $user_id);
$folders_stmt->execute();
$folders = $folders_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// 查询用户所在的群组（用于移动和复制操作）
$groups_sql = "SELECT g.id, g.group_name FROM `groups` g 
                INNER JOIN `group_members` gm ON g.id = gm.group_id 
                WHERE gm.user_id = ? ORDER BY g.group_name";
$groups_stmt = $conn->prepare($groups_sql);
$groups_stmt->bind_param("i", $user_id);
$groups_stmt->execute();
$groups = $groups_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt = $conn->prepare("SELECT * FROM folders WHERE id = ?");
$stmt->bind_param("i", $folder_id);
$stmt->execute();
$folder = $stmt->get_result()->fetch_assoc();
if (!$folder) die("⚠️ " . Language::get('folder_not_exists'));

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES['device_files'])) {
    if (!is_dir("uploads")) mkdir("uploads");
    foreach ($_FILES['device_files']['tmp_name'] as $i => $tmp) {
        $name = basename($_FILES['device_files']['name'][$i]);
        $path = "uploads/" . time() . "_" . uniqid() . "_" . $name;
        if (move_uploaded_file($tmp, $path)) {
            $ins = $conn->prepare(
              "INSERT INTO folder_files (folder_id,file_name,file_path,uploaded_by,uploaded_at)
               VALUES (?,?,?,?,NOW())"
            );
            $ins->bind_param("issi", $folder_id, $name, $path, $user_id);
            $ins->execute();
        }
    }
    header("Location: folder_view.php?folder_id=$folder_id&manage=$manage_mode");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['remove_file_name'])) {
    $fileName = $_POST['remove_file_name'];
    
    // 检查是否在 folder_files 表中
    $check_folder = $conn->prepare("SELECT file_path FROM folder_files WHERE folder_id=? AND file_name=?");
    $check_folder->bind_param("is", $folder_id, $fileName);
    $check_folder->execute();
    $result = $check_folder->get_result();
    
    if ($result->num_rows > 0) {
        // 在 folder_files 表中，删除文件和记录
        $row = $result->fetch_assoc();
        @unlink($row['file_path']);
        $del = $conn->prepare("DELETE FROM folder_files WHERE folder_id=? AND file_name=?");
        $del->bind_param("is", $folder_id, $fileName);
        $del->execute();
    } else {
        // 不在 folder_files 表中，说明是从 files 表移动过来的
        // 只移除文件夹关联，不删除文件本身
        $update = $conn->prepare("UPDATE files SET folder_id = NULL WHERE folder_id = ? AND filename = ?");
        $update->bind_param("is", $folder_id, $fileName);
        $update->execute();
    }
    
    header("Location: folder_view.php?folder_id=$folder_id&manage=1");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['batch_delete']) && !empty($_POST['delete_files'])) {
    $filesToDelete = $_POST['delete_files'];
    
    // 删除 folder_files 表中的文件
    $del_folder = $conn->prepare("DELETE FROM folder_files WHERE folder_id=? AND file_name=?");
    $query_folder = $conn->prepare("SELECT file_path FROM folder_files WHERE folder_id=? AND file_name=?");
    
    // 从 files 表中移除文件夹关联（不删除文件本身）
    $update_files = $conn->prepare("UPDATE files SET folder_id = NULL WHERE folder_id = ? AND filename = ?");
    
    foreach ($filesToDelete as $fileInfo) {
        // 解析文件名和来源
        $parts = explode('|', $fileInfo);
        $fileName = $parts[0];
        $source = $parts[1] ?? 'unknown';
        
        if ($source === 'folder_files') {
            // 在 folder_files 表中，删除文件和记录
            $query_folder->bind_param("is", $folder_id, $fileName);
            $query_folder->execute();
            $result = $query_folder->get_result();
            if ($row = $result->fetch_assoc()) {
                @unlink($row['file_path']);
                $del_folder->bind_param("is", $folder_id, $fileName);
                $del_folder->execute();
            }
        } else {
            // 从 files 表中移除文件夹关联，不删除文件本身
            $update_files->bind_param("is", $folder_id, $fileName);
            $update_files->execute();
        }
    }

    header("Location: folder_view.php?folder_id=$folder_id&manage=1");
    exit;
}

// 查询 folder_files 表中的文件（原有的文件夹文件系统）
$folder_files_sql = "
  SELECT ff.*, u.username, 'folder_files' as source
  FROM folder_files ff 
  LEFT JOIN users u ON ff.uploaded_by=u.id
  WHERE ff.folder_id=? 
  ORDER BY ff.uploaded_at DESC
";
$folder_stmt = $conn->prepare($folder_files_sql);
$folder_stmt->bind_param("i", $folder_id);
$folder_stmt->execute();
$folder_files = $folder_stmt->get_result();

// 查询 files 表中移动到该文件夹的文件
$moved_files_sql = "
  SELECT f.id, f.filename as file_name, f.filepath as file_path, 
         f.uploader as uploaded_by, f.uploaded_at, u.username, 'files' as source
  FROM files f
  LEFT JOIN users u ON f.uploader=u.id
  WHERE f.folder_id = ? 
  ORDER BY f.uploaded_at DESC
";
$moved_stmt = $conn->prepare($moved_files_sql);
$moved_stmt->bind_param("i", $folder_id);
$moved_stmt->execute();
$moved_files = $moved_stmt->get_result();

// 合并两个结果集
$all_files = [];
while ($file = $folder_files->fetch_assoc()) {
    $all_files[] = $file;
}
while ($file = $moved_files->fetch_assoc()) {
    $all_files[] = $file;
}

// 按上传时间排序
usort($all_files, function($a, $b) {
    return strtotime($b['uploaded_at']) - strtotime($a['uploaded_at']);
});

function isImage($f) {
    $e = strtolower(pathinfo($f, PATHINFO_EXTENSION));
    return in_array($e, ['jpg','jpeg','png','gif','webp']);
}
?>
<!DOCTYPE html>
<html lang="<?php echo Language::getCurrentLang(); ?>" data-theme="<?php echo $current_theme; ?>">
<head>
  <meta charset="UTF-8">
  <title>📂 <?=htmlspecialchars($folder['folder_name'])?> - <?php echo Language::get('cloud_system'); ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet">
  <link href="theme.css" rel="stylesheet">
  <style>
    * { box-sizing:border-box; font-family:'Poppins',sans-serif; }
    body { 
      margin:0; 
      padding:30px; 
      background: var(--bg-gradient-primary);
      color: var(--text-primary);
      transition: all 0.3s ease;
    }
    h2, h3 { 
      text-align:center; 
      color: var(--text-primary); 
      margin-bottom:20px; 
    }
    .top-bar { display:flex; justify-content:space-between; margin-bottom:30px; }
    .btn { padding:10px 20px; background:linear-gradient(to right,#4e9af1,#6fcbff);
           color:#fff; border:none; border-radius:10px; font-weight:bold; cursor:pointer;
           box-shadow:0 4px 10px rgba(0,123,255,0.2); transition:0.3s;}
    .btn:hover { opacity:.9; transform:translateY(-1px); }
    .upload-box { 
      background: var(--card-bg); 
      padding:25px; 
      border-radius:14px;
      box-shadow:0 4px 10px var(--shadow-light); 
      margin-bottom:30px;
      border: 1px solid var(--border-color);
    }
    .file-grid { 
      display:grid;
      grid-template-columns:repeat(auto-fill,minmax(220px,1fr));
      gap:20px; 
    }
    .file-card { 
      background: var(--card-bg); 
      border:1px solid var(--border-color); 
      border-radius:10px;
      padding:15px; 
      text-align:center; 
      box-shadow:0 2px 8px var(--shadow-light);
      cursor:pointer; 
      position:relative;
      transition: all 0.3s ease;
    }
    .file-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 6px 16px var(--shadow-color);
    }
    .file-card img { width:100%; height:100px; object-fit:cover; border-radius:6px;
                     margin-bottom:10px; }
    .file-link { 
      display:block; 
      color: var(--text-primary); 
      font-weight:500; 
      margin-bottom:5px;
      text-decoration:none; 
      white-space:nowrap; 
      overflow:hidden;
      text-overflow:ellipsis;
    }
    .upload-time, .uploader { 
      font-size:12px; 
      color: var(--text-secondary); 
      margin-top:4px; 
    }
    .modal { display:none; position:fixed; top:0;left:0; width:100%;height:100%;
             background:rgba(0,0,0,0.6); justify-content:center; align-items:center; }
    .modal-content { 
      background: var(--card-bg); 
      padding: 30px; 
      border-radius: 12px;
      width: 480px;
      border: 1px solid var(--border-color);
      box-shadow: 0 8px 24px var(--shadow-color);
    }
    .modal-content img,
    .modal-content iframe { 
      max-width:100%; 
      max-height:70vh; 
      display:block; 
      margin:0 auto;
    }
    .close-modal { 
      position:absolute; 
      top:10px; 
      right:15px; 
      width:30px; 
      height:30px;
      background: var(--danger-color); 
      color: var(--button-text); 
      border:none; 
      border-radius:50%;
      font-size:16px; 
      cursor:pointer;
    }
    .select-box { 
      margin:20px auto; 
      text-align:center; 
      color: var(--text-primary); 
      font-weight:bold; 
    }
    
    /* 文件复选框样式 */
    .file-checkbox {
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
    .manage-mode .file-checkbox {
        display: block;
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
    
    .file-card.selected {
        background: rgba(79, 172, 254, 0.1) !important;
        border: 2px solid #4facfe !important;
        transform: scale(1.02);
    }
    
    /* 批量操作工具栏样式 */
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
        color: var(--text-primary);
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
    
    /* 对话框样式 */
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

    /* 深色模式样式增强 */
    [data-theme="dark"] body {
      background: linear-gradient(135deg, #1a1a1a, #2a2a2a);
    }
    
    [data-theme="dark"] .upload-box {
      background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
      border: 2px solid #404040;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.5),
                  0 0 0 1px rgba(255, 255, 255, 0.1);
    }
    
    [data-theme="dark"] .file-card {
      background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
      border: 2px solid #404040;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.5),
                  0 0 0 1px rgba(255, 255, 255, 0.1);
    }
    
    [data-theme="dark"] .file-card:hover {
      background: linear-gradient(135deg, #323232, #262626);
      border-color: #555;
      box-shadow: 0 6px 16px rgba(0, 0, 0, 0.7),
                  0 0 0 1px rgba(255, 255, 255, 0.15);
    }
    
    [data-theme="dark"] .file-link {
      color: var(--text-primary);
    }
    
    [data-theme="dark"] .upload-time,
    [data-theme="dark"] .uploader {
      color: #b0b0b0;
    }
    
    [data-theme="dark"] .modal-content {
      background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
      border: 2px solid #404040;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.7),
                  0 0 0 1px rgba(255, 255, 255, 0.1);
    }
    
    [data-theme="dark"] .btn {
      color: var(--text-primary);
      text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5);
    }
    
    [data-theme="dark"] .btn:hover {
      text-shadow: 0 2px 4px rgba(0, 0, 0, 0.7);
    }
  </style>
</head>
<body data-theme="<?php echo $current_theme; ?>" class="<?php echo $manage_mode ? 'manage-mode' : ''; ?>">
  <div class="top-bar">
    <a href="all_folders.php" class="btn">⬅ <?php echo Language::get('back_to_all_folders'); ?></a>
    <a href="?folder_id=<?=$folder_id?>&manage=<?=$manage_mode?0:1?>" class="btn">
      <?=$manage_mode?Language::get('finish_management'):Language::get('manage_files')?>
    </a>
  </div>

  <h2>📂 <?=htmlspecialchars($folder['folder_name'])?> - <?php echo Language::get('upload_new_files'); ?></h2>
  <div class="upload-box">
    <form method="POST" enctype="multipart/form-data">
      <input type="file" name="device_files[]" multiple required>
      <button class="btn">📤 <?php echo Language::get('upload_files'); ?></button>
    </form>
  </div>

  <h3>📄 <?php echo Language::get('files_in_folder'); ?></h3>
  <form method="POST" onsubmit="return confirm('<?php echo Language::get('confirm_delete_selected_files'); ?>')">
    <?php if($manage_mode): ?>
    <div class="select-box">
      <label><input type="checkbox" id="selectAll"> <?php echo Language::get('select_all_max_500'); ?></label>
    </div>
    <?php endif; ?>

    <div class="file-grid">
      <?php if(!empty($all_files)):?>
                 <?php foreach($all_files as $f):?>
         <div class="file-card" data-file-id="<?=htmlspecialchars($f['source'] === 'files' ? $f['id'] : $f['file_name'])?>" data-source="<?=htmlspecialchars($f['source'])?>">
           <!-- 复选框 -->
           <?php if($manage_mode): ?>
           <input type="checkbox" class="file-checkbox" data-file-id="<?=htmlspecialchars($f['source'] === 'files' ? $f['id'] : $f['file_name'])?>" data-source="<?=htmlspecialchars($f['source'])?>">
           <?php endif; ?>
           
           <?php if(isImage($f['file_name'])):?>
             <img src="<?=htmlspecialchars($f['file_path'])?>"
                  onclick="openPreview('<?=htmlspecialchars($f['file_path'])?>','<?=htmlspecialchars($f['file_name'])?>');">
           <?php else:?>
             <div style="height:100px;line-height:100px;font-size:32px;"
                  onclick="openPreview('<?=htmlspecialchars($f['file_path'])?>','<?=htmlspecialchars($f['file_name'])?>');">
               📄
             </div>
           <?php endif;?>
           <a class="file-link" onclick="openPreview('<?=htmlspecialchars($f['file_path'])?>','<?=htmlspecialchars($f['file_name'])?>');">
             <?=htmlspecialchars($f['file_name'])?>
             <?php if($f['source'] === 'files'): ?>
               <span style="color: #4facfe; font-size: 12px;">📁</span>
             <?php endif; ?>
           </a>
           <div class="uploader"><?php echo Language::get('uploader'); ?>：<?=htmlspecialchars($f['username']??Language::get('unknown'))?>...</div>
           <div class="upload-time">📅 <?=htmlspecialchars($f['uploaded_at'])?></div>
         </div>
         <?php endforeach;?>
      <?php else:?>
        <p>📭 <?php echo Language::get('no_files_in_folder'); ?></p>
      <?php endif;?>
    </div>

       </form>
   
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
         <button class="modal-close" onclick="bulkActions.closeMoveDialog()">✕</button>
       </div>
       <div class="modal-body">
         <p>选择要将 <span id="moveFileCount">0</span> 个文件移动到的位置：</p>
         
         <div class="folder-selection">
           <label for="targetMoveFolder">目标位置：</label>
           <select id="targetMoveFolder" class="form-select" required>
             <option value="">请选择目标位置</option>
             <?php if (!empty($folders)): ?>
               <optgroup label="📁 我的文件夹">
                 <?php foreach($folders as $f): ?>
                   <?php if($f['id'] != $folder_id): ?>
                     <option value="folder_<?= $f['id'] ?>">📁 <?= htmlspecialchars($f['folder_name']) ?></option>
                   <?php endif; ?>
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
           <div id="selectedFilesList" class="selected-files-list">
             <!-- 动态填充选中的文件列表 -->
           </div>
         </div>
       </div>
       <div class="modal-footer">
         <button type="button" class="modal-cancel" onclick="bulkActions.closeMoveDialog()">取消</button>
         <button type="button" class="modal-confirm" onclick="bulkActions.moveSelectedFiles()">确认移动</button>
       </div>
     </div>
   </div>

   <!-- 复制文件对话框 -->
   <div id="copyFilesModal" class="modal">
     <div class="modal-content">
       <h3>📋 复制文件到文件夹</h3>
       <p>选择要将 <span id="copyFileCount">0</span> 个文件复制到的位置：</p>
       
       <div class="folder-selection">
         <label for="targetCopyFolder">目标位置：</label>
         <select id="targetCopyFolder" required>
           <option value="">请选择目标位置</option>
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
       
       <div class="modal-actions">
         <button type="button" class="modal-close" onclick="bulkActions.closeCopyDialog()">取消</button>
         <button type="button" class="modal-confirm" onclick="bulkActions.copySelectedFiles()">确认复制</button>
       </div>
     </div>
   </div>

   <div class="modal" id="previewModal" onclick="if(event.target===this) closePreview()">
     <div class="modal-content">
       <button class="close-modal" onclick="closePreview()">✖</button>
       <div id="previewArea"></div>
     </div>
   </div>

  <!-- 语言切换器已移除 - 只在登录界面显示 -->

     <script>
     function openPreview(path,name){
       const area=document.getElementById('previewArea');
       const modal=document.getElementById('previewModal');
       const ext=name.split('.').pop().toLowerCase();
       if(['jpg','jpeg','png','gif','webp'].includes(ext)){
         area.innerHTML=`<img src="${path}" alt="${name}">`;
       }else if(ext==='pdf'){
         area.innerHTML=`<iframe src="${path}" width="100%" height="600"></iframe>`;
       }else{
         area.innerHTML=`<p><?php echo Language::get('cannot_preview_download_to_view'); ?></p>`;
       }
       modal.style.display='flex';
       return false;
     }

     function closePreview(){
       document.getElementById('previewModal').style.display='none';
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
             if (<?php echo $manage_mode ? 'true' : 'false' ?>) {
                 document.addEventListener('click', (e) => {
                     const fileItem = e.target.closest('.file-card');
                     if (fileItem && !e.target.matches('a, button, input, .action-btn')) {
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
             
             // 重置选择框
             document.getElementById('targetMoveFolder').value = '';
             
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
             
             // 重置选择框
             document.getElementById('targetCopyFolder').value = '';
             
             // 显示对话框
             document.getElementById('copyFilesModal').style.display = 'flex';
         },
         
         closeCopyDialog() {
             document.getElementById('copyFilesModal').style.display = 'none';
         },
         
         async downloadSelected() {
             if (this.selectedFiles.size === 0) {
                 alert('请先选择要下载的文件');
                 return;
             }
             
             // 获取选中的文件信息
             const selectedFiles = [];
             this.selectedFiles.forEach(fileId => {
                 const fileCard = document.querySelector(`[data-file-id="${fileId}"]`);
                 if (fileCard) {
                     const source = fileCard.dataset.source;
                     selectedFiles.push({ fileId, source });
                 }
             });
             
             // 逐个下载文件
             for (let i = 0; i < selectedFiles.length; i++) {
                 const file = selectedFiles[i];
                 setTimeout(() => {
                     // 创建下载链接
                     const link = document.createElement('a');
                     link.href = file.source === 'files' ? 
                         `bulk_download_simple.php?file_id=${file.fileId}` : 
                         `download_folder_file.php?folder_id=<?=$folder_id?>&file_name=${encodeURIComponent(file.fileId)}`;
                     link.download = file.fileId;
                     document.body.appendChild(link);
                     link.click();
                     document.body.removeChild(link);
                 }, i * 1000); // 每秒下载一个文件
             }
             
             alert(`将开始下载 ${selectedFiles.length} 个文件，请查看浏览器下载列表`);
             
             // 清除选择
             setTimeout(() => {
                 this.clearSelection();
             }, 1000);
         },
         
         async moveSelectedFiles() {
             const targetDestination = document.getElementById('targetMoveFolder').value;
              
             if (!targetDestination) {
                 alert('请选择目标位置');
                 return;
             }
             
             if (!confirm(`确认将选中的 ${this.selectedFiles.size} 个文件移动到选定的位置吗？`)) {
                 return;
             }
             
             try {
                 // 准备移动数据，区分不同类型的文件
                 const moveData = [];
                 this.selectedFiles.forEach(fileId => {
                     const fileCard = document.querySelector(`[data-file-id="${fileId}"]`);
                     if (fileCard) {
                         const source = fileCard.dataset.source;
                         moveData.push({ 
                             fileId, 
                             source,
                             source_folder_id: <?=$folder_id?> // 添加源文件夹ID
                         });
                     }
                 });
                 
                 const response = await fetch('move_files.php', {
                     method: 'POST',
                     headers: {
                         'Content-Type': 'application/json',
                     },
                     body: JSON.stringify({
                         files: moveData,
                         target_folder_id: targetDestination
                     })
                 });
                 
                 const data = await response.json();
                 
                 if (data.success) {
                     alert(`成功移动 ${data.moved_count} 个文件到${data.target_type === 'folder' ? '文件夹' : '群组'} '${data.target_name}'`);
                     
                     // 关闭对话框
                     this.closeMoveDialog();
                     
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
         
         async copySelectedFiles() {
             const targetDestination = document.getElementById('targetCopyFolder').value;
             
             if (!targetDestination) {
                 alert('请选择目标位置');
                 return;
             }
             
             if (!confirm(`确认将选中的 ${this.selectedFiles.size} 个文件复制到选定的位置吗？`)) {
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
                         target_folder_id: targetDestination,
                         source_folder_id: <?=$folder_id?>
                     })
                 });
                 
                 const data = await response.json();
                 
                 if (data.success) {
                     alert(`成功复制 ${data.copied_count} 个文件到${data.target_type === 'folder' ? '文件夹' : '群组'} '${data.target_name}'`);
                     
                     // 关闭对话框
                     this.closeCopyDialog();
                     
                     // 清除选择
                     this.clearSelection();
                     
                 } else {
                     throw new Error(data.error || '复制失败');
                 }
                 
             } catch (error) {
                 console.error('Copy error:', error);
                 alert('复制失败: ' + error.message);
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
                 // 准备删除数据
                 const deleteData = [];
                 this.selectedFiles.forEach(fileId => {
                     const fileCard = document.querySelector(`[data-file-id="${fileId}"]`);
                     if (fileCard) {
                         const source = fileCard.dataset.source;
                         deleteData.push({ fileId, source });
                     }
                 });
                 
                 // 发送删除请求
                 const response = await fetch('delete_folder_files.php', {
                     method: 'POST',
                     headers: {
                         'Content-Type': 'application/json',
                     },
                     body: JSON.stringify({
                         folder_id: <?=$folder_id?>,
                         files: deleteData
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
