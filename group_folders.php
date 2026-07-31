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

$user_id = $_SESSION['user']['id'];
$group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
if ($group_id <= 0) die("无效群组");

// 检测是否为访客模式
$isGuest = isset($_GET['guest']) && $_GET['guest'] == '1';

// 获取群组信息（包括邀请码）
$groupInfo = $conn->prepare("SELECT join_code FROM `groups` WHERE id = ?");
$groupInfo->bind_param("i", $group_id);
$groupInfo->execute();
$group = $groupInfo->get_result()->fetch_assoc();

// 检查用户权限
$isGroupOwner = false;
$isGroupAdmin = false;

// 检查是否为群主
$owner_check = $conn->prepare("SELECT creator_id FROM `groups` WHERE id = ?");
$owner_check->bind_param("i", $group_id);
$owner_check->execute();
$owner_result = $owner_check->get_result()->fetch_assoc();
if ($owner_result && $owner_result['creator_id'] == $user_id) {
    $isGroupOwner = true;
}

// 检查是否为群组管理员
if (!$isGroupOwner) {
    $admin_check = $conn->prepare("SELECT is_admin FROM group_members WHERE group_id = ? AND user_id = ?");
    $admin_check->bind_param("ii", $group_id, $user_id);
    $admin_check->execute();
    $admin_result = $admin_check->get_result()->fetch_assoc();
    if ($admin_result && $admin_result['is_admin'] == 1) {
        $isGroupAdmin = true;
    }
}

// 查询包含创建者用户名
$stmt = $conn->prepare("
  SELECT gf.id, gf.name, gf.created_at, gf.created_by, u.username AS creator_name
  FROM group_folders gf
  LEFT JOIN users u ON gf.created_by = u.id
  WHERE gf.group_id = ?
  ORDER BY gf.created_at DESC
");
$stmt->bind_param("i", $group_id);
$stmt->execute();
$folders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="<?php echo Language::getCurrentLang(); ?>" data-theme="<?php echo $current_theme; ?>">
<head>
  <meta charset="UTF-8">
  <title>所有群组文件夹</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <link href="theme.css" rel="stylesheet">
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      padding: 30px;
      background: var(--bg-primary);
      color: var(--text-primary);
      position: relative;
      transition: all 0.3s ease;
    }
    .top-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 30px;
    }
    .back-btn, .manage-btn {
      text-decoration: none;
      background: var(--button-bg);
      color: var(--button-text);
      padding: 10px 16px;
      border-radius: 8px;
      font-weight: 600;
      transition: all 0.3s ease;
    }
    .back-btn:hover, .manage-btn:hover {
      background: var(--button-hover);
      transform: translateY(-1px);
    }

    .file-list {
      display: flex;
      flex-wrap: wrap;
      gap: 20px;
    }

    .file-link {
      text-decoration: none;
      color: inherit;
    }

    .file-card {
      position: relative;
      background: var(--card-bg);
      border: 1px solid var(--border-color);
      border-radius: 14px;
      padding: 18px;
      width: 200px;
      text-align: center;
      box-shadow: 0 6px 20px var(--shadow-color);
      transition: all 0.3s ease;
      overflow: visible;
    }

    .file-link:hover .file-card {
      transform: translateY(-6px);
      box-shadow: 0 12px 30px var(--shadow-color);
    }

    .delete-btn {
      display: none;
      position: absolute;
      top: 10px;
      right: 10px;
      background: var(--danger-color);
      color: var(--button-text);
      border: none;
      border-radius: 6px;
      padding: 5px 8px;
      cursor: pointer;
      font-size: 12px;
      z-index: 10;
    }

    .creator {
      font-size: 13px;
      color: var(--text-secondary);
      margin-top: 8px;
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
        z-index: 100;
        display: none; /* 默认隐藏 */
        background: white;
        border: 2px solid var(--accent-color);
        border-radius: 3px;
    }
    
    /* 管理模式下显示复选框 */
    .manage-mode .file-checkbox {
        display: block !important;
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
  </style>
  <script>
    function toggleManage() {
      const btns = document.querySelectorAll('.delete-btn');
      btns.forEach(btn => {
        btn.style.display = btn.style.display === 'inline-block' ? 'none' : 'inline-block';
      });
    }

    function deleteFolder(folderId, folderName) {
      if (!confirm(`确定要删除文件夹 "${folderName}" 吗？此操作无法恢复！`)) return;

      window.location.href = `delete_group_folder.php?group_id=<?= $group_id ?>&folder_id=` + folderId;
    }
  </script>
</head>
<body data-theme="<?php echo $current_theme; ?>" class="<?php echo isset($_GET['manage']) && $_GET['manage'] === '1' ? 'manage-mode' : ''; ?>">

<div class="top-bar">
  <a href="group_view.php?group_id=<?= $group_id ?><?= $isGuest ? '&guest=1' : '' ?>" class="back-btn">← <?php echo Language::get('back_to_group'); ?></a>
      <?php if (!$isGuest): ?>
        <a href="?group_id=<?= $group_id ?>&manage=<?= isset($_GET['manage']) && $_GET['manage'] === '1' ? '0' : '1' ?>" class="manage-btn"><?= isset($_GET['manage']) && $_GET['manage'] === '1' ? '❌ ' . Language::get('exit_management') : '🛠 ' . Language::get('manage_folders'); ?></a>
      <?php else: ?>
        <button class="manage-btn" onclick="requestJoinGroup()" style="background: linear-gradient(135deg, #4CAF50, #45a049);">🤝 申请加入群组</button>
      <?php endif; ?>
</div>

<h2>📂 <?php echo Language::get('all_folders'); ?></h2>

<?php if ($isGuest): ?>
  <div style="background: #ff9800; color: white; padding: 12px 20px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-size: 14px; font-weight: 500;">
    👁️ 访客模式 - 仅可浏览文件夹，不可操作
  </div>
<?php endif; ?>

  <div class="file-list">
    <?php foreach ($folders as $folder): ?>
      <a class="file-link" href="group_folder_view.php?group_id=<?= $group_id ?>&folder_name=<?= urlencode($folder['name']) ?><?= $isGuest ? '&guest=1' : '' ?>" data-folder-id="<?= $folder['id'] ?>">
        <div class="file-card" data-folder-id="<?= $folder['id'] ?>">
          <?php if (!$isGuest): ?>
            <input type="checkbox" class="file-checkbox" data-folder-id="<?= $folder['id'] ?>">
            <?php if ($isGroupOwner || $isGroupAdmin || $folder['created_by'] == $user_id): ?>
              <button class="delete-btn" onclick="event.stopPropagation(); deleteFolder(<?= $folder['id'] ?>, '<?= htmlspecialchars($folder['name']) ?>')">删除</button>
            <?php endif; ?>
          <?php endif; ?>
          <div style="font-size:36px; margin-bottom:10px;">📁</div>
          <strong><?= htmlspecialchars($folder['name']) ?></strong>
          <div class="creator">👤 <?= htmlspecialchars($folder['creator_name'] ?? '未知') ?></div>
          <div style="font-size:12px; color:#555; margin-top:4px;"><?= $folder['created_at'] ?></div>
        </div>
      </a>
    <?php endforeach; ?>
  </div>

<!-- 批量操作工具栏（访客模式下隐藏） -->
<?php if (!$isGuest): ?>
<div id="bulkActionsToolbar" class="bulk-actions-toolbar">
  <div class="toolbar-content">
    <div class="selection-info">
      <span class="selection-count">0</span> <?php echo Language::get('folders_selected'); ?>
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
      <button class="toolbar-btn delete-btn-bulk" onclick="bulkActions.deleteSelected()">
        <span>🗑️</span>
        <span><?php echo Language::get('delete_selected'); ?></span>
      </button>
    </div>
  </div>
</div>
<?php endif; ?>

  <!-- 引入主题切换器 -->
  <script src="theme_switcher.js"></script>
  
  <script>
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
            location.href = 'group_folders.php?group_id=<?= $group_id ?>';
        } else {
            throw new Error(data.error || '申请加入群组失败');
        }
        
    } catch (error) {
        console.error('Request join group error:', error);
        alert('申请失败: ' + error.message);
    }
  }

  // 批量操作功能
  const bulkActions = {
      selectedFolders: new Set(),
      
      init() {
          this.attachEventListeners();
          this.updateToolbarVisibility();
          this.setupLinkBehavior();
      },
      
      setupLinkBehavior() {
          // 这个方法现在不需要了，因为事件处理已经在 attachEventListeners 中完成
      },
      
      attachEventListeners() {
          // 监听复选框变化
          document.addEventListener('change', (e) => {
              if (e.target.classList.contains('file-checkbox')) {
                  this.handleCheckboxChange(e.target);
              }
          });
          
          // 监听文件夹项点击（仅在管理模式下）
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
                  
                  // 阻止链接跳转（在管理模式下）
                  const link = e.target.closest('.file-link');
                  if (link) {
                      e.preventDefault();
                      e.stopPropagation();
                  }
              }
          });
      },
      
      handleCheckboxChange(checkbox) {
          const folderId = checkbox.dataset.folderId;
          const fileCard = checkbox.closest('.file-card');
          
          if (checkbox.checked) {
              this.selectedFolders.add(folderId);
              fileCard?.classList.add('selected');
          } else {
              this.selectedFolders.delete(folderId);
              fileCard?.classList.remove('selected');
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
          if (toolbar) {
              toolbar.classList.toggle('visible', this.selectedFolders.size > 0);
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
      
      async deleteSelected() {
          if (this.selectedFolders.size === 0) {
              alert('请先选择要删除的文件夹');
              return;
          }
          
          if (!confirm(`确认删除选中的 ${this.selectedFolders.size} 个文件夹吗？此操作不可恢复！`)) {
              return;
          }
          
          // 逐个删除选中的文件夹
          let deletedCount = 0;
          for (const folderId of this.selectedFolders) {
              try {
                  const response = await fetch(`delete_group_folder.php?group_id=<?= $group_id ?>&folder_id=${folderId}`);
                  if (response.ok) {
                      deletedCount++;
                      // 从页面中移除已删除的文件夹
                      const folderElement = document.querySelector(`[data-folder-id="${folderId}"]`);
                      if (folderElement) {
                          folderElement.closest('.file-link').remove();
                      }
                  }
              } catch (error) {
                  console.error('Delete folder error:', error);
              }
          }
          
          if (deletedCount > 0) {
              alert(`成功删除 ${deletedCount} 个文件夹`);
              this.clearSelection();
          }
      }
  };
  
  // 页面加载完成后初始化批量操作功能
  document.addEventListener('DOMContentLoaded', function() {
      bulkActions.init();
  });
  </script>
</body>
</html>
