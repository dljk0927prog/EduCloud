<?php
session_start();
include "db.php";
include_once "languages.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// 获取当前主题设置
$current_theme = "light"; // 默认主题
$theme_res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'theme_mode'");
if ($theme_res && $row = $theme_res->fetch_assoc()) {
    $current_theme = $row['setting_value'];
}

$logged_in_user_id = $_SESSION['user']['id'];
$users_res = $conn->query("SELECT id, username, role, email, teacher_edit_permission FROM users ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="<?php echo Language::getCurrentLang(); ?>" data-theme="<?php echo $current_theme; ?>">
<head>
  <meta charset="UTF-8">
  <title><?php echo Language::get('all_users'); ?> - <?php echo Language::get('cloud_system'); ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <link href="theme.css" rel="stylesheet">
  <style>
    * { box-sizing: border-box; }
    body {
      font-family: 'Poppins', sans-serif;
      margin: 0; padding: 40px;
      background: var(--bg-primary);
      color: var(--text-primary);
    }
    h2 {
      margin-bottom: 20px;
      font-weight: 600;
      font-size: 28px;
    }
    .top-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 25px;
    }
    .top-buttons {
      display: flex;
      gap: 15px;
      align-items: center;
    }
    .create-btn {
      background: linear-gradient(to right, #28a745, #20c997);
      color: #fff;
      padding: 10px 18px;
      border: none;
      border-radius: 12px;
      cursor: pointer;
      font-weight: bold;
      font-size: 15px;
      box-shadow: 0 6px 14px rgba(40, 167, 69, 0.3);
      transition: all 0.3s ease;
    }
    .create-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(40, 167, 69, 0.4);
    }
    .manage-btn {
      background: linear-gradient(to right, #007bff, #4a90e2);
      color: #fff;
      padding: 10px 18px;
      border: none;
      border-radius: 12px;
      cursor: pointer;
      font-weight: bold;
      font-size: 15px;
      box-shadow: 0 6px 14px rgba(0,123,255,0.3);
      transition: all 0.3s ease;
    }
    .manage-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(0,123,255,0.4);
    }
 .back-link {
  display: inline-block;
  padding: 8px 16px;
  background: linear-gradient(135deg, #a1c4fd, #c2e9fb); /* 柔和渐变蓝 */
  color: var(--text-primary);
  text-decoration: none;
  font-weight: 600;
  font-size: 16px;
  border-radius: 8px;
  transition: all 0.3s ease;
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
}

.back-link:hover {
  background: linear-gradient(135deg, #89f7fe, #66a6ff); /* Hover 渐变更鲜艳 */
  transform: translateY(-2px);
  box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
}

    table {
      width: 100%;
      border-collapse: collapse;
      background: var(--card-bg);
      border-radius: 16px;
      overflow: hidden;
      box-shadow: var(--card-shadow);
      animation: fadeIn 0.5s ease;
    }
    th, td {
      padding: 16px 20px;
      text-align: left;
      border-bottom: 1px solid #f0f0f0;
    }
    th {
      background: var(--input-bg);
      font-weight: 600;
      color: var(--text-primary);
    }
    tr:hover {
      background: var(--hover-bg);
    }
    .manage-controls {
      display: none;
    }
    .action-btn {
      padding: 6px 12px;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-size: 13px;
      font-weight: 600;
      margin-right: 6px;
      transition: all 0.2s ease;
    }
    .edit-btn {
      background: #ffc107;
      color: white;
    }
    .edit-btn:hover {
      background: #e0a800;
    }
    .delete-btn {
      background: #e53935;
      color: white;
    }
    .delete-btn:hover {
      background: #c62828;
    }
    .permission-status {
      display: inline-block;
      padding: 4px 8px;
      border-radius: 6px;
      font-size: 12px;
      font-weight: 600;
      margin-right: 8px;
    }
    .permission-status.granted {
      background: #4caf50;
      color: white;
    }
    .permission-status.not-granted {
      background: #f44336;
      color: white;
    }
    .permission-btn {
      padding: 4px 8px;
      border: none;
      border-radius: 6px;
      cursor: pointer;
      font-size: 11px;
      font-weight: 600;
      transition: all 0.2s ease;
    }
    .grant-btn {
      background: #4caf50;
      color: white;
    }
    .grant-btn:hover {
      background: #45a049;
    }
    .revoke-btn {
      background: #ff9800;
      color: white;
    }
    .revoke-btn:hover {
      background: #e68900;
    }
    .text-muted {
      color: var(--text-secondary);
      font-style: italic;
    }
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
      width: 460px;
      max-height: 80vh;
      overflow-y: auto;
      box-shadow: var(--card-shadow);
      animation: popIn 0.3s ease;
    }
    .modal h3 { margin-top: 0; font-size: 22px; color: var(--text-primary); }
    .modal label {
      font-weight: bold;
      margin-top: 12px;
      display: block;
      color: var(--text-primary);
    }
    .modal input, .modal select {
      width: 100%;
      padding: 10px;
      margin-top: 6px;
      border-radius: 8px;
      border: 1px solid var(--border-color);
      font-size: 14px;
      background: var(--input-bg);
      color: var(--text-primary);
    }
    .modal button {
      margin-top: 18px;
      padding: 10px 16px;
      border: none;
      border-radius: 10px;
      font-weight: bold;
      font-size: 15px;
      cursor: pointer;
    }
    .modal button[type="submit"] {
      background: #28a745;
      color: white;
    }
    .modal .close-btn {
      background: #cccccc;
      color: #333;
      margin-left: 10px;
    }
    .form-buttons {
      display: flex;
      gap: 10px;
      margin-top: 20px;
    }
    .submit-btn {
      background: #28a745;
      color: white;
      flex: 1;
    }
    .submit-btn:hover {
      background: #218838;
    }
    .checkbox-label {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-top: 15px;
      font-weight: normal;
    }
    .checkbox-label input[type="checkbox"] {
      width: auto;
      margin: 0;
    }
    #userDetails { font-size: 14px; }
    #userDetails ul { padding-left: 20px; }
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(10px); }
      to { opacity: 1; transform: translateY(0); }
    }
    @keyframes popIn {
      from { transform: scale(0.9); opacity: 0; }
      to { transform: scale(1); opacity: 1; }
    }

     .user-details-popup {
      position: fixed;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      width: 80%;
      max-width: 600px;
      background: var(--card-bg);
      border-radius: 12px;
      box-shadow: var(--card-shadow);
      padding: 20px;
      z-index: 9999;
      display: none;
    }

    .user-details-overlay {
      position: fixed;
      top: 0; left: 0;
      width: 100%; height: 100%;
      background: rgba(0,0,0,0.4);
      z-index: 9998;
      display: none;
    }

    .close-btn {
      float: right;
      cursor: pointer;
      font-weight: bold;
      font-size: 20px;
      color: #555;
    }

    .close-btn:hover {
      color: #f00;
    }
  </style>
</head>
<body data-theme="<?php echo $current_theme; ?>">

<!-- 语言切换器已移除 - 只在登录界面显示 -->

<div class="top-bar">
  <a href="<?php 
    switch ($_SESSION['user']['role']) {
        case 'admin':
            echo 'admin_dashboard.php';
            break;
        case 'teacher':
            echo 'teacher_dashboard.php';
            break;
        case 'principal':
            echo 'principal_dashboard.php';
            break;
        default:
            echo 'dashboard.php';
            break;
    }
  ?>" class="back-link">← <?php echo Language::get('back_to_dashboard'); ?></a>
  <?php if ($_SESSION['user']['role'] === 'admin'): ?>
  <div class="top-buttons">
    <button id="createUserBtn" class="create-btn">👤 <?php echo Language::get('create_user'); ?></button>
    <button id="toggleManage" class="manage-btn">👤 <?php echo Language::get('manage_users'); ?></button>
  </div>
  <?php endif; ?>
</div>

<h2><?php echo Language::get('all_registered_users'); ?></h2>

<table>
  <tr>
    <th><?php echo Language::get('id'); ?></th>
    <th><?php echo Language::get('username'); ?></th>
    <th><?php echo Language::get('email'); ?></th>
    <th><?php echo Language::get('role'); ?></th>
    <?php if ($_SESSION['user']['role'] === 'admin'): ?>
    <th class="manage-controls"><?php echo Language::get('teacher_edit_permission'); ?></th>
    <th class="manage-controls"><?php echo Language::get('actions'); ?></th>
    <?php endif; ?>
  </tr>
  <?php while($u = $users_res->fetch_assoc()): ?>
  <tr>
    <td><?= $u['id'] ?></td>
    <td><a href="#" onclick="viewUserDetails(<?= $u['id'] ?>, '<?= htmlspecialchars($u['username'], ENT_QUOTES) ?>'); return false;"><?= htmlspecialchars($u['username']) ?></a></td>
    <td><?= htmlspecialchars($u['email'] ?? '-') ?></td>
    <td><?= $u['role'] ?></td>
    <?php if ($_SESSION['user']['role'] === 'admin'): ?>
    <td class="manage-controls">
      <?php if ($u['role'] === 'teacher'): ?>
        <span class="permission-status <?= $u['teacher_edit_permission'] ? 'granted' : 'not-granted' ?>">
          <?= $u['teacher_edit_permission'] ? Language::get('can_edit') : Language::get('cannot_edit') ?>
        </span>
        <button class="action-btn permission-btn <?= $u['teacher_edit_permission'] ? 'revoke-btn' : 'grant-btn' ?>"
          onclick="toggleTeacherPermission(<?= $u['id'] ?>, <?= $u['teacher_edit_permission'] ? 'true' : 'false' ?>)">
          <?= $u['teacher_edit_permission'] ? Language::get('revoke_edit_permission') : Language::get('grant_edit_permission') ?>
        </button>
      <?php else: ?>
        <span class="text-muted">-</span>
      <?php endif; ?>
    </td>
    <td class="manage-controls">
      <button class="action-btn edit-btn"
        onclick="openEditModal(
          <?= $u['id'] ?>,
          '<?= htmlspecialchars($u['username'], ENT_QUOTES) ?>',
          '<?= htmlspecialchars($u['email'], ENT_QUOTES) ?>',
          '<?= $u['role'] ?>'
        )"><?php echo Language::get('edit'); ?></button>
      <?php if ($u['id'] != $logged_in_user_id): ?>
        <button class="action-btn delete-btn" onclick="deleteUser(<?= $u['id'] ?>)"><?php echo Language::get('delete'); ?></button>
      <?php else: ?>
        <span style="color: var(--text-secondary);"><?php echo Language::get('current_user'); ?></span>
      <?php endif; ?>
    </td>
    <?php endif; ?>
  </tr>
  <?php endwhile; ?>
</table>

<?php if ($_SESSION['user']['role'] === 'admin'): ?>
<!-- 编辑用户弹窗 -->
<div id="editModal" class="modal">
  <div class="modal-content">
    <h3><?php echo Language::get('edit_user'); ?></h3>
    <form action="update_user.php" method="POST">
      <input type="hidden" name="id" id="editId">
      <label for="editUsername"><?php echo Language::get('username'); ?>：</label>
      <input type="text" name="username" id="editUsername" required>

      <label for="editEmail"><?php echo Language::get('email'); ?>：</label>
      <input type="email" name="email" id="editEmail" required>

      <label for="editRole"><?php echo Language::get('role'); ?>：</label>
      <select name="role" id="editRole" required>
        <option value="admin"><?php echo Language::get('admin'); ?></option>
        <option value="teacher"><?php echo Language::get('teacher'); ?></option>
        <option value="principal"><?php echo Language::get('principal'); ?></option>
        <option value="user"><?php echo Language::get('user'); ?></option>
      </select>

      <button type="submit"><?php echo Language::get('save_changes'); ?></button>
      <button type="button" class="close-btn" onclick="closeEditModal()"><?php echo Language::get('cancel'); ?></button>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- 查看用户上传弹窗 -->
<div id="userModal" class="modal">
  <div class="modal-content">
    <h3>📄 <?php echo Language::get('user_upload_content'); ?></h3>
    <div id="userDetails"><?php echo Language::get('loading'); ?>...</div>
    <button class="close-btn" onclick="closeUserModal()"><?php echo Language::get('close'); ?></button>
  </div>
</div>

<?php if ($_SESSION['user']['role'] === 'admin'): ?>
<!-- 创建用户弹窗 -->
<div id="createUserModal" class="modal">
  <div class="modal-content">
    <h3>👤 <?php echo Language::get('create_user'); ?></h3>
    <form id="createUserForm">
      <label for="userUsername"><?php echo Language::get('username'); ?>：</label>
      <input type="text" name="username" id="userUsername" required>

      <label for="userPassword"><?php echo Language::get('password'); ?>：</label>
      <input type="password" name="password" id="userPassword" required>

      <label for="userRole"><?php echo Language::get('role'); ?>：</label>
      <select name="role" id="userRole" required>
        <option value=""><?php echo Language::get('select_role'); ?></option>
        <option value="principal"><?php echo Language::get('principal'); ?></option>
        <option value="user"><?php echo Language::get('user'); ?></option>
      </select>

      <div class="form-buttons">
        <button type="submit" class="submit-btn"><?php echo Language::get('create'); ?></button>
        <button type="button" class="close-btn" onclick="closeCreateUserModal()"><?php echo Language::get('cancel'); ?></button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
  let managing = false;
  const toggleBtn = document.getElementById('toggleManage');
  const createUserBtn = document.getElementById('createUserBtn');
  const createUserModal = document.getElementById('createUserModal');
  const createUserForm = document.getElementById('createUserForm');

  toggleBtn.onclick = () => {
    managing = !managing;
    document.querySelectorAll('.manage-controls').forEach(el => {
      el.style.display = managing ? 'table-cell' : 'none';
    });
    toggleBtn.textContent = managing ? '✅ <?php echo Language::get('exit_management'); ?>' : '👤 <?php echo Language::get('manage_users'); ?>';
  };

  // 创建用户按钮点击事件
  createUserBtn.onclick = () => {
    createUserModal.style.display = 'flex';
    createUserForm.reset();
  };

  // 创建用户表单提交事件
  createUserForm.onsubmit = (e) => {
    e.preventDefault();
    createUser();
  };

  function openEditModal(id, username, email, role) {
    document.getElementById('editId').value = id;
    document.getElementById('editUsername').value = username;
    document.getElementById('editEmail').value = email;
    document.getElementById('editRole').value = role;
    document.getElementById('editModal').style.display = 'flex';
  }

  function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
  }

  function deleteUser(id) {
    if (confirm("⚠️ <?php echo Language::get('confirm_delete_user'); ?>\n<?php echo Language::get('operation_irreversible'); ?>\n<?php echo Language::get('user_id'); ?>: " + id)) {
      fetch('delete_user.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'id=' + encodeURIComponent(id)
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          alert('✅ <?php echo Language::get('user_deleted_successfully'); ?>');
          location.reload();
        } else {
          alert('❌ <?php echo Language::get('delete_failed'); ?>：' + (data.message || '<?php echo Language::get('unknown_error'); ?>'));
        }
      })
              .catch(err => {
          alert('<?php echo Language::get('request_failed_check_console'); ?>');
          console.error(err);
        });
    }
  }

  function viewUserDetails(userId, username) {
    document.getElementById('userDetails').innerHTML = '<?php echo Language::get('loading_user_content'); ?> "' + username + '" <?php echo Language::get('content'); ?>...';
    document.getElementById('userModal').style.display = 'flex';

    fetch('get_user_details.php?user_id=' + userId)
      .then(res => res.text())
      .then(html => {
        document.getElementById('userDetails').innerHTML = html;
      })
      .catch(err => {
        document.getElementById('userDetails').innerHTML = '❌ <?php echo Language::get('load_failed'); ?>';
        console.error(err);
      });
  }

  function closeUserModal() {
    document.getElementById('userModal').style.display = 'none';
  }

  function closeCreateUserModal() {
    createUserModal.style.display = 'none';
  }

  function createUser() {
    const formData = new FormData(createUserForm);
    const username = formData.get('username');
    const password = formData.get('password');
    const role = formData.get('role');

    if (!username || !password || !role) {
      alert('❌ <?php echo Language::get('please_fill_all_fields'); ?>');
      return;
    }

    fetch('create_user.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'username=' + encodeURIComponent(username) + 
            '&password=' + encodeURIComponent(password) + 
            '&role=' + encodeURIComponent(role)
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        alert('✅ ' + data.message);
        closeCreateUserModal();
        location.reload();
      } else {
        alert('❌ ' + (data.message || '<?php echo Language::get('unknown_error'); ?>'));
      }
    })
    .catch(err => {
      alert('<?php echo Language::get('request_failed_check_console'); ?>');
      console.error(err);
    });
  }

  function showMoreFiles(userId) {
  const panel = document.getElementById('sidePanel');
  panel.classList.add('open');

  fetch('get_all_user_files.php?user_id=' + userId)
    .then(res => res.text())
    .then(html => {
      document.getElementById('moreFilesContainer').innerHTML = html;
    })
    .catch(() => {
      document.getElementById('moreFilesContainer').innerHTML = "❌ <?php echo Language::get('load_failed'); ?>";
    });
}

  function openUserDetails(userId) {
    // AJAX 请求弹窗数据
    fetch('get_user_details.php?user_id=' + userId)
      .then(response => response.text())
      .then(html => {
        document.getElementById('user-details-content').innerHTML = html;
        document.getElementById('user-details-popup').style.display = 'block';
        document.getElementById('user-details-overlay').style.display = 'block';
      });
  }

  function closeUserDetails() {
    document.getElementById('user-details-popup').style.display = 'none';
    document.getElementById('user-details-overlay').style.display = 'none';
  }

  function toggleTeacherPermission(userId, currentPermission) {
    const action = currentPermission ? 'revoke' : 'grant';
    const confirmMessage = currentPermission 
      ? '⚠️ <?php echo Language::get('confirm_revoke_permission'); ?>'
      : '⚠️ <?php echo Language::get('confirm_grant_permission'); ?>';
    
    if (confirm(confirmMessage)) {
      fetch('toggle_teacher_permission.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'user_id=' + encodeURIComponent(userId) + '&action=' + encodeURIComponent(action)
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          alert('✅ ' + data.message);
          location.reload();
        } else {
          alert('❌ ' + (data.message || '<?php echo Language::get('unknown_error'); ?>'));
        }
      })
      .catch(err => {
        alert('<?php echo Language::get('request_failed_check_console'); ?>');
        console.error(err);
      });
    }
  }
</script>
<script src="theme_switcher.js"></script>
<!-- 所有文件侧边栏弹窗（固定写在 all_users.php） -->
<div class="side-panel" id="sidePanel">
  <h4>📁 <?php echo Language::get('all_uploaded_files'); ?></h4>
  <div id="moreFilesContainer"><?php echo Language::get('loading'); ?>...</div>
</div>

</body>
</html>
