<?php
session_start();
include "db.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    echo "权限不足";
    exit();
}

if (!isset($_GET['user_id'])) {
    http_response_code(400);
    echo "缺少参数 user_id";
    exit();
}

$user_id = intval($_GET['user_id']);

// 获取用户信息
$stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    echo "未找到用户";
    exit();
}
$username = htmlspecialchars($result->fetch_assoc()['username']);

// 最近5个文件
$stmt = $conn->prepare("SELECT id, filename, filepath, uploaded_at FROM files WHERE uploader = ? ORDER BY uploaded_at DESC LIMIT 5");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$files_result = $stmt->get_result();

// 最近5个文件夹
$stmt = $conn->prepare("SELECT id, folder_name, created_at FROM folders WHERE creator_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$folders_result = $stmt->get_result();
?>

<style>
  .preview-img {
    max-width: 100px; max-height: 100px; margin: 5px 0; border-radius: 8px;
    cursor: pointer; transition: transform 0.3s ease;
    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
  }
  .preview-img:hover { transform: scale(1.05); }
  .expanded { max-width: 90%; max-height: 90vh; display: block; margin: 10px auto; }

  .file-list, .folder-list { list-style: none; padding-left: 18px; margin-top: 6px; }
  .file-list li, .folder-list li { margin-bottom: 12px; }
  .folder-list a {
    color: var(--link-color); 
    text-decoration: none; 
    font-weight: bold; 
    transition: 0.2s;
  }
  .folder-list a:hover { 
    text-decoration: underline; 
    color: var(--link-hover-color);
  }

  .expand-btn {
    margin-top: 14px; 
    padding: 8px 14px; 
    font-size: 14px;
    background: var(--button-bg);
    color: var(--button-text); 
    border: none; 
    border-radius: 8px; 
    cursor: pointer;
    transition: all 0.3s ease;
  }
  .expand-btn:hover { 
    opacity: 0.9; 
    transform: translateY(-1px); 
    background: var(--button-hover);
  }

  .side-panel {
    position: fixed; 
    top: 0; 
    right: -400px; 
    width: 400px; 
    height: 100%;
    background: var(--card-bg); 
    box-shadow: var(--card-shadow);
    overflow-y: auto; 
    padding: 30px 20px; 
    z-index: 9999;
    transition: right 0.3s ease; 
    font-family: Poppins, sans-serif;
    border-left: 1px solid var(--border-color);
  }
  .side-panel.open { right: 0; }
  .side-panel h4 { 
    margin-top: 0; 
    margin-bottom: 16px; 
    color: var(--text-primary);
  }
  .side-panel img {
    max-width: 100%; 
    border-radius: 8px; 
    margin-top: 6px;
    box-shadow: var(--image-shadow); 
    transition: 0.3s;
  }
  .side-panel img:hover { transform: scale(1.02); }

  /* 夜视模式样式 */
  [data-theme="dark"] .folder-list a {
    color: var(--link-color);
  }

  [data-theme="dark"] .folder-list a:hover {
    color: var(--link-hover-color);
  }

  [data-theme="dark"] .side-panel {
    background: var(--card-bg);
    border-left-color: var(--border-color);
  }

  [data-theme="dark"] .side-panel h4 {
    color: var(--text-primary);
  }
</style>

<div style="font-family: Poppins, sans-serif;">
  <h3>👤 用户：<?= $username ?></h3>

  <div style="margin-bottom: 20px;">
    <strong>📄 最近上传的文件：</strong>
    <ul class="file-list">
      <?php if ($files_result->num_rows > 0): ?>
        <?php while ($file = $files_result->fetch_assoc()): ?>
          <li>
            <?= htmlspecialchars($file['filename']) ?>
            <small>（<?= $file['uploaded_at'] ?>）</small><br>
            <?php if (in_array(strtolower(pathinfo($file['filename'], PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif'])): ?>
              <img src="<?= htmlspecialchars($file['filepath']) ?>" class="preview-img" onclick="toggleImageSize(this)">
            <?php endif; ?>
          </li>
        <?php endwhile; ?>
      <?php else: ?>
        <li><em>暂无上传记录</em></li>
      <?php endif; ?>
    </ul>
<button class="expand-btn" onclick="showMoreFiles(<?= $user_id ?>)">📂 展开更多文件</button>
  </div>

  <div>
    <strong>📁 最近创建的文件夹：</strong>
    <ul class="folder-list">
      <?php if ($folders_result->num_rows > 0): ?>
        <?php while ($folder = $folders_result->fetch_assoc()): ?>
          <li>
            <a href="folder_view.php?folder_id=<?= $folder['id'] ?>" target="_blank">
              <?= htmlspecialchars($folder['folder_name']) ?>
            </a>
            <small>（<?= $folder['created_at'] ?>）</small>
          </li>
        <?php endwhile; ?>
      <?php else: ?>
        <li><em>暂无文件夹记录</em></li>
      <?php endif; ?>
    </ul>
  </div>
</div>

<!-- 遮罩层 + 弹窗容器 -->
<div id="sidePanelOverlay" class="overlay hidden" onclick="closeSidePanel(event)">
  <div class="side-panel" id="sidePanel" onclick="event.stopPropagation()">
    <h4>📁 所有上传文件</h4>
    <div id="moreFilesContainer">加载中...</div>
  </div>
</div>

<script>
  function toggleImageSize(img) {
    img.classList.toggle('expanded');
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
        document.getElementById('moreFilesContainer').innerHTML = "加载失败";
      });
  }
</script>
