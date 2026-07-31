<?php
include "db.php";

echo "<h2>检查数据库表结构</h2>";

// 检查 files 表结构
echo "<h3>files 表结构</h3>";
$result = $conn->query("DESCRIBE files");
if ($result) {
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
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
} else {
    echo "无法获取 files 表结构: " . $conn->error;
}

// 检查 folders 表结构
echo "<h3>folders 表结构</h3>";
$result = $conn->query("DESCRIBE folders");
if ($result) {
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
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
} else {
    echo "无法获取 folders 表结构: " . $conn->error;
}

// 检查 files 表中的数据
echo "<h3>files 表中的数据</h3>";
$result = $conn->query("SELECT * FROM files LIMIT 5");
if ($result && $result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>文件名</th><th>文件路径</th><th>上传者ID</th><th>用户ID</th><th>上传时间</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['filename']}</td>";
        echo "<td>{$row['filepath']}</td>";
        echo "<td>{$row['uploader']}</td>";
        echo "<td>{$row['user_id']}</td>";
        echo "<td>{$row['uploaded_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "files 表中没有数据<br>";
}

echo "<br><a href='dashboard.php'>返回仪表板</a>";
?>
