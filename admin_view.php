<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

echo "<h2>📁 所有用户上传的文件</h2>";

$sql = "SELECT f.filename, f.filepath, u.username FROM files f JOIN users u ON f.user_id = u.id ORDER BY u.username";
$result = $conn->query($sql);

while ($row = $result->fetch_assoc()) {
    echo "<p><b>" . htmlspecialchars($row['username']) . ":</b> 
          <a href='{$row['filepath']}' target='_blank'>{$row['filename']}</a></p>";
}
?>
<p><a href="dashboard.php">⬅ 返回首页</a></p>
