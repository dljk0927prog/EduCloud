<?php
session_start();
include "db.php";
include_once "languages.php";

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

// 获取当前主题设置
$current_theme = "light"; // 默认主题
$res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'theme_mode'");
if ($res && $row = $res->fetch_assoc()) {
    $current_theme = $row['setting_value'];
}

$user      = $_SESSION['user'];
$user_id   = $user['id'];
$user_role = $user['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_group_name'])) {
    $group_name = trim($_POST['new_group_name']);
    $join_code = strtoupper(substr(md5(uniqid()), 0, 6));
    $stmt = $conn->prepare("INSERT INTO `groups` (group_name, creator_id, join_code) VALUES (?, ?, ?)");
    $stmt->bind_param("sis", $group_name, $user_id, $join_code);
    if ($stmt->execute()) {
        $group_id = $stmt->insert_id;
        $stmt2 = $conn->prepare("INSERT INTO group_members (group_id, user_id, is_admin) VALUES (?, ?, 1)");
        $stmt2->bind_param("ii", $group_id, $user_id);
        $stmt2->execute();
    }
    header("Location: all_groups.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['browse_code'])) {
    $code = strtoupper(trim($_POST['browse_code']));
    $stmt = $conn->prepare("SELECT id FROM `groups` WHERE join_code = ?");
    $stmt->bind_param("s", $code);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($group = $res->fetch_assoc()) {
        $group_id = $group['id'];
        // 检查是否已经是群组成员
        $check = $conn->prepare("SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?");
        $check->bind_param("ii", $group_id, $user_id);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) {
            // 如果已经是成员，直接跳转到群组页面
            header("Location: group_view.php?group_id=" . $group_id);
            exit();
        } else {
            // 如果不是成员，以访客身份浏览群组
            header("Location: group_view.php?group_id=" . $group_id . "&guest=1");
            exit();
        }
    } else {
        // 邀请码无效，设置错误消息
        $_SESSION['browse_error'] = Language::get('invalid_invite_code');
        header("Location: all_groups.php");
        exit();
    }
}

if ($user_role === 'admin') {
    $stmt = $conn->prepare("SELECT g.id, g.group_name, g.created_at, g.join_code, g.group_photo, u.username AS creator_name FROM `groups` g JOIN users u ON g.creator_id = u.id ORDER BY g.created_at DESC");
} else {
    $stmt = $conn->prepare("SELECT g.id, g.group_name, g.created_at, g.join_code, g.group_photo, u.username AS creator_name FROM `groups` g JOIN users u ON g.creator_id = u.id JOIN group_members gm ON gm.group_id = g.id WHERE gm.user_id = ? ORDER BY g.created_at DESC");
    $stmt->bind_param("i", $user_id);
}
$stmt->execute();
$result = $stmt->get_result();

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
  <title>👥 <?php echo Language::get('group_list'); ?> - <?php echo Language::get('cloud_system'); ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet">
  <link href="theme.css" rel="stylesheet">
  <style>
    * { box-sizing: border-box; margin:0; padding:0; font-family:'Poppins',sans-serif; }
    body { background: var(--bg-primary); padding: 40px; color: var(--text-primary); }
    .top-bar { display:flex; justify-content:space-between; align-items:center; margin-bottom:30px; }
    .btn, .search-input {
      font-size:14px; padding:10px 16px; border-radius:8px; transition:0.2s;
    }
    .btn {
      background: linear-gradient(to right,#4e9af1,#6fcbff);
      color:white; border:none; cursor:pointer; text-decoration:none;
      box-shadow:0 4px 10px rgba(0,123,255,0.3); margin-left:8px;
    }
    .btn:hover { opacity:0.9; }
    .search-input { border:1px solid #ccc; width:240px; }
    h2 { text-align:center; margin-bottom:20px; color:var(--text-primary); }
    .group-grid {
      display:grid; grid-template-columns:repeat(auto-fill,minmax(240px,1fr));
      gap:20px;
    }
    .group-card {
      background:var(--card-bg); padding:20px; border-radius:16px;
      box-shadow:var(--card-shadow); cursor:pointer; transition:0.3s;
      position:relative;
    }
    .group-card:hover {
      transform:translateY(-4px); box-shadow:0 8px 18px rgba(0,0,0,0.15);
    }
    .group-photo {
      width:100%; height:140px; object-fit:cover; border-radius:12px; margin-bottom:10px;
    }
    .default-photo {
      background:linear-gradient(135deg,#dbeeff,#ffffff);
      width:100%; height:140px; border-radius:12px;
      display:flex; align-items:center; justify-content:center;
      font-size:40px; color:#7aaaff; margin-bottom:10px;
    }
    .group-name {
      font-size:18px; font-weight:bold; color:var(--accent-color); margin-bottom:8px;
      overflow:hidden; white-space:nowrap; text-overflow:ellipsis;
    }
    .group-info { font-size:13px; color:var(--text-secondary); margin-bottom:4px; }
    .code-tag { font-size:12px; background:var(--input-bg); color:var(--text-primary); padding:3px 6px;
      border-radius:6px; display:inline-block; margin-top:6px;
    }

    .delete-btn {
      display: none;
      position: absolute;
      top: 10px; right: 10px;
      background: #ff4d4f; color: white; border: none;
      padding: 6px 10px; border-radius: 6px; cursor: pointer;
      font-size: 12px;
    }
    .group-grid.manage-mode .delete-btn {
      display: inline-block;
    }

    .modal-overlay {
      position: fixed; top: 0; left: 0;
      width: 100%; height: 100%;
      background: rgba(0, 0, 0, 0.3);
      backdrop-filter: blur(4px);
      display: none; justify-content: center; align-items: center;
      z-index: 1000;
    }
    .modal {
      background: var(--card-bg); padding: 30px; border-radius: 16px;
      box-shadow: var(--card-shadow);
      width: 360px; max-width: 90%;
    }
    .modal h3 { margin-bottom: 20px; text-align: center; color: var(--text-primary); }
    .modal input[type="text"] {
      width: 100%; padding: 10px; margin-bottom: 16px;
      border: 1px solid var(--border-color); border-radius: 8px; background: var(--input-bg); color: var(--text-primary);
    }
    .modal button {
      background: var(--accent-color); color: white;
      border: none; padding: 10px 18px; border-radius: 8px;
      cursor: pointer; font-weight: 600;
      width: 100%;
    }
    .modal button:hover { opacity: 0.9; }
    
    /* 深色模式样式增强 */
    [data-theme="dark"] body {
      background: linear-gradient(135deg, #1a1a1a, #2a2a2a);
    }
    
    [data-theme="dark"] .group-card {
      background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
      border: 2px solid #404040;
      box-shadow: 0 6px 12px rgba(0, 0, 0, 0.5),
                  0 0 0 1px rgba(255, 255, 255, 0.1);
    }
    
    [data-theme="dark"] .group-card:hover {
      background: linear-gradient(135deg, #323232, #262626);
      border-color: #555;
      box-shadow: 0 8px 18px rgba(0, 0, 0, 0.7),
                  0 0 0 1px rgba(255, 255, 255, 0.15);
    }
    
    [data-theme="dark"] .group-name {
      color: var(--text-primary);
    }
    
    [data-theme="dark"] .group-info {
      color: #cccccc;
    }
    
    [data-theme="dark"] .code-tag {
      background: #404040;
      color: var(--text-primary);
      border: 1px solid #555;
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
  </style>
</head>
<body data-theme="<?php echo $current_theme; ?>">

<!-- 语言切换器已移除 - 只在登录界面显示 -->

<div class="top-bar">
  <a href="<?= $dashboardLink ?>" class="btn">← <?php echo Language::get('back_to_dashboard'); ?></a>
  <div>
    <input type="text" id="searchInput" class="search-input" placeholder="<?php echo Language::get('search_group_name'); ?>…" onkeyup="filterGroups()">
    <?php if ($_SESSION['user']['role'] !== 'principal'): ?>
    <button class="btn" onclick="openCreateModal()">➕ <?php echo Language::get('create_group'); ?></button>
    <button class="btn" onclick="openBrowseModal()">👁️ <?php echo Language::get('browse_groups'); ?></button>
    <button class="btn" onclick="toggleManage()">🛠 <?php echo Language::get('manage_groups'); ?></button>
    <?php endif; ?>
  </div>
</div>

<h2>👥 <?php echo Language::get('group_list'); ?></h2>

<?php if (isset($_SESSION['browse_error'])): ?>
  <div style="background: #ff6b6b; color: white; padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center;">
    ❌ <?= htmlspecialchars($_SESSION['browse_error']) ?>
  </div>
  <?php unset($_SESSION['browse_error']); ?>
<?php endif; ?>
<div id="groupGrid" class="group-grid">
  <?php while ($row = $result->fetch_assoc()): ?>
    <div class="group-card" data-group-id="<?= $row['id'] ?>" onclick="goToGroup(<?= $row['id'] ?>)">
      <?php if (!empty($row['group_photo'])): ?>
        <img src="<?= htmlspecialchars($row['group_photo']) ?>" alt="<?php echo Language::get('group_photo'); ?>" class="group-photo">
      <?php else: ?>
        <div class="default-photo">📷</div>
      <?php endif; ?>
      <div class="group-name"><?= htmlspecialchars($row['group_name']) ?></div>
      <div class="group-info"><?php echo Language::get('creator'); ?>：<?= htmlspecialchars($row['creator_name']) ?></div>
      <div class="group-info"><?php echo Language::get('time'); ?>：<?= htmlspecialchars($row['created_at']) ?></div>
      <div class="code-tag"><?php echo Language::get('invite_code'); ?>：<?= htmlspecialchars($row['join_code']) ?></div>
      <?php if ($_SESSION['user']['role'] !== 'principal'): ?>
      <button class="delete-btn" onclick="event.stopPropagation(); deleteGroup(<?= $row['id'] ?>)">🗑 <?php echo Language::get('delete'); ?></button>
      <?php endif; ?>
    </div>
  <?php endwhile; ?>
</div>

<?php if ($_SESSION['user']['role'] !== 'principal'): ?>
<!-- 弹窗 -->
<div class="modal-overlay" id="createModal">
  <div class="modal" onclick="event.stopPropagation()">
    <h3>➕ <?php echo Language::get('create_new_group'); ?></h3>
    <form method="post">
      <input type="text" name="new_group_name" placeholder="<?php echo Language::get('enter_group_name'); ?>…" required>
      <button type="submit"><?php echo Language::get('create_group'); ?></button>
    </form>
  </div>
</div>

<div class="modal-overlay" id="browseModal">
  <div class="modal" onclick="event.stopPropagation()">
    <h3>👁️ <?php echo Language::get('browse_groups'); ?></h3>
    <form method="post">
      <input type="text" name="browse_code" placeholder="<?php echo Language::get('enter_six_digit_code'); ?>…" maxlength="6" required>
      <button type="submit"><?php echo Language::get('browse'); ?></button>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
  function goToGroup(id) {
    window.location.href = 'group_view.php?group_id=' + id;
  }

  function filterGroups() {
    const q = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('#groupGrid .group-card').forEach(card => {
      const name = card.querySelector('.group-name').innerText.toLowerCase();
      card.style.display = name.includes(q) ? '' : 'none';
    });
  }

  function toggleManage() {
    document.getElementById('groupGrid').classList.toggle('manage-mode');
  }

  function openCreateModal() {
    document.getElementById("createModal").style.display = "flex";
  }

  function openBrowseModal() {
    document.getElementById("browseModal").style.display = "flex";
  }

  function deleteGroup(groupId) {
    if (confirm("<?php echo Language::get('confirm_delete_group'); ?>")) {
      fetch('delete_group.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'group_id=' + groupId
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          alert('✅ <?php echo Language::get('group_deleted'); ?>');
          location.reload();
        } else {
          alert('❌ <?php echo Language::get('delete_failed'); ?>: ' + data.message);
        }
      });
    }
  }

  document.querySelectorAll(".modal-overlay").forEach(modal => {
    modal.addEventListener("click", function () {
      this.style.display = "none";
    });
  });
</script>
<script src="theme_switcher.js"></script>

</body>
</html>
