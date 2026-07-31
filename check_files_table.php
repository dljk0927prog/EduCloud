<?php
session_start();
include "db.php";

if (!isset($_SESSION['user']['id'])) {
    die("请先登录");
}

echo "<h2>检查 files 表结构</h2>";

// 检查表结构
echo "<h3>表结构：</h3>";
$result = $conn->query("DESCRIBE files");
if ($result) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>字段名</th><th>类型</th><th>NULL</th><th>键</th><th>默认值</th><th>额外</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['Field']}</td>";
        echo "<td>{$row['Type']}</td>";
        echo "<td>{$row['Null']}</td>";
        echo "<td>{$row['Key']}</td>";
        echo "<td>{$row['Default']}</td>";
        echo "<td>{$row['Extra']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// 检查群组文件
echo "<h3>群组ID=3的文件：</h3>";
$group_id = 3;
$stmt = $conn->prepare("SELECT * FROM files WHERE group_id = ? LIMIT 10");
$stmt->bind_param("i", $group_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<p>没有找到群组文件</p>";
} else {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>文件名</th><th>文件路径</th><th>上传者</th><th>群组ID</th><th>文件夹ID</th><th>上传时间</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['filename']}</td>";
        echo "<td>{$row['filepath']}</td>";
        echo "<td>{$row['uploader']}</td>";
        echo "<td>{$row['group_id']}</td>";
        echo "<td>{$row['folder_id']}</td>";
        echo "<td>{$row['uploaded_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// 检查是否有uploader_id字段
echo "<h3>检查是否有uploader_id字段：</h3>";
$result = $conn->query("SHOW COLUMNS FROM files LIKE 'uploader_id'");
if ($result->num_rows > 0) {
    echo "<p>✅ 存在 uploader_id 字段</p>";
} else {
    echo "<p>❌ 不存在 uploader_id 字段</p>";
}

$conn->close();
?>
