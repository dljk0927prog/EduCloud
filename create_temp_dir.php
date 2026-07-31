<?php
// 创建临时目录
$temp_dir = "temp";
if (!is_dir($temp_dir)) {
    if (mkdir($temp_dir, 0755, true)) {
        echo "✅ 临时目录创建成功: {$temp_dir}<br>";
    } else {
        echo "❌ 临时目录创建失败: {$temp_dir}<br>";
    }
} else {
    echo "ℹ️ 临时目录已存在: {$temp_dir}<br>";
}

// 检查目录权限
if (is_dir($temp_dir)) {
    if (is_writable($temp_dir)) {
        echo "✅ 临时目录可写<br>";
    } else {
        echo "❌ 临时目录不可写<br>";
    }
}

echo "<br><a href='dashboard.php'>返回仪表板</a>";
?>
