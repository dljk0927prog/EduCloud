<?php
session_start();
include "db.php";

// 获取当前主题设置
$current_theme = "light"; // 默认主题
$res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'theme_mode'");
if ($res && $row = $res->fetch_assoc()) {
    $current_theme = $row['setting_value'];
}

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    echo "权限不足";
    exit();
}

if (!isset($_GET['user_id'])) {
    echo "缺少参数 user_id";
    exit();
}

$user_id = intval($_GET['user_id']);

// 获取用户名
$stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) {
    echo "无此用户";
    exit();
}
$username = $res->fetch_assoc()['username'];

// 获取所有上传文件
$stmt = $conn->prepare("SELECT filename, filepath, uploaded_at FROM files WHERE uploader = ? ORDER BY uploaded_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$files = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title><?= htmlspecialchars($username) ?> 的所有文件</title>
  <link href="theme.css" rel="stylesheet">
  <style>
    body {
      font-family: Poppins, sans-serif;
      padding: 20px;
      background: var(--bg-primary);
      color: var(--text-primary);
      transition: all 0.3s ease;
    }

    .header {
      display: flex;
      align-items: center;
      margin-bottom: 20px;
    }

    .back-btn {
      margin-right: 12px;
      padding: 6px 12px;
      font-size: 14px;
      background-color: var(--button-bg);
      color: var(--button-text);
      border: none;
      border-radius: 6px;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .back-btn:hover {
      background-color: var(--button-hover);
    }

    h2 {
      margin: 0;
      color: var(--text-primary);
    }

    .grid-container {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
      gap: 20px;
    }

    .file-card {
      background: var(--card-bg);
      border-radius: 8px;
      padding: 10px;
      box-shadow: var(--card-shadow);
      text-align: center;
      transition: transform 0.2s ease;
      border: 1px solid var(--border-color);
    }

    .file-card:hover {
      transform: translateY(-2px);
      box-shadow: var(--card-hover-shadow);
    }

    .file-card img {
      max-width: 100%;
      height: auto;
      border-radius: 6px;
      margin-bottom: 6px;
      box-shadow: var(--image-shadow);
      cursor: pointer;
      transition: transform 0.3s ease;
    }

    .file-card img:hover {
      transform: scale(1.05);
    }

    .filename {
      font-size: 14px;
      font-weight: bold;
      word-break: break-word;
      margin-bottom: 4px;
      color: var(--text-primary);
    }

    .uploaded-time {
      font-size: 12px;
      color: var(--text-secondary);
    }

    /* 放大预览样式 */
    .overlay {
      display: none;
      position: fixed;
      z-index: 9999;
      top: 0; left: 0; right: 0; bottom: 0;
      background: var(--overlay-bg);
      justify-content: center;
      align-items: center;
    }

    .overlay img {
      max-width: 90%;
      max-height: 90%;
      border-radius: 12px;
    }

    .overlay.active {
      display: flex;
    }

    /* 夜视模式样式 */
    [data-theme="dark"] body {
      background: var(--bg-primary);
      color: var(--text-primary);
    }

    [data-theme="dark"] .file-card {
      background: var(--card-bg);
      border-color: var(--border-color);
      box-shadow: var(--card-shadow);
    }

    [data-theme="dark"] .file-card:hover {
      box-shadow: var(--card-hover-shadow);
    }

    [data-theme="dark"] .filename {
      color: var(--text-primary);
    }

    [data-theme="dark"] .uploaded-time {
      color: var(--text-secondary);
    }

    [data-theme="dark"] .overlay {
      background: var(--overlay-bg);
    }
  </style>
</head>
<body data-theme="<?php echo $current_theme; ?>">

  <div class="header">
    <button class="back-btn" onclick="goBack()">🔙 返回</button>
    <h2>📂 <?= htmlspecialchars($username) ?> 的所有上传文件</h2>
  </div>

  <?php if ($files->num_rows === 0): ?>
    <p><em>暂无文件</em></p>
  <?php else: ?>
    <div class="grid-container">
      <?php while ($f = $files->fetch_assoc()): ?>
        <div class="file-card">
          <?php
            $ext = strtolower(pathinfo($f['filename'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                echo "<img src='" . htmlspecialchars($f['filepath']) . "' alt='image' onclick='previewImage(this.src)'>";
            } else {
                echo "<div style='font-size: 48px;'>📄</div>";
            }
          ?>
          <div class="filename"><?= htmlspecialchars($f['filename']) ?></div>
          <div class="uploaded-time"><?= $f['uploaded_at'] ?></div>
        </div>
      <?php endwhile; ?>
    </div>
  <?php endif; ?>

  <!-- 预览图片遮罩层 -->
  <div class="overlay" id="imageOverlay" onclick="closePreview()">
    <img src="" id="previewImg">
  </div>

  <script>
  function goBack() {
    // 尝试调用父页面中的关闭方法
    if (window.parent && typeof window.parent.closeUserFilePanel === "function") {
      window.parent.closeUserFilePanel();
    } 
    // 如果是 window.open 打开的新窗口
    else if (window.opener) {
      window.close();
    } 
    // 否则尝试返回上一页
    else if (history.length > 1) {
      history.back();
    } 
    // 最后兜底提示
    else {
      alert("无法返回，请手动关闭或使用浏览器返回按钮");
    }
  }

  function previewImage(src) {
    const overlay = document.getElementById('imageOverlay');
    const img = document.getElementById('previewImg');
    img.src = src;
    overlay.classList.add('active');
  }

  function closePreview() {
    document.getElementById('imageOverlay').classList.remove('active');
  }
  </script>
<script src="theme_switcher.js"></script>

</body>
</html>
