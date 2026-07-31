<?php
// 测试修复后的文件
echo "<h1>测试修复结果</h1>";

// 测试session状态
echo "<h2>Session状态测试</h2>";
echo "Session状态: " . session_status() . "<br>";
echo "Session ID: " . (session_id() ?: '未启动') . "<br>";

// 测试Language类
echo "<h2>Language类测试</h2>";
try {
    include_once 'languages.php';
    echo "✅ Language类加载成功<br>";
    echo "当前语言: " . Language::getCurrentLang() . "<br>";
    echo "可用语言: " . implode(', ', Language::getAvailableLanguages()) . "<br>";
} catch (Exception $e) {
    echo "❌ Language类加载失败: " . $e->getMessage() . "<br>";
}

// 测试主题系统
echo "<h2>主题系统测试</h2>";
try {
    include_once 'db.php';
    $current_theme = "light"; // 默认主题
    $res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'theme_mode'");
    if ($res && $row = $res->fetch_assoc()) {
        $current_theme = $row['setting_value'];
    }
    echo "✅ 主题系统正常<br>";
    echo "当前主题: " . $current_theme . "<br>";
} catch (Exception $e) {
    echo "❌ 主题系统失败: " . $e->getMessage() . "<br>";
}

echo "<h2>测试完成</h2>";
echo "<p>如果没有错误信息，说明修复成功！</p>";
echo "<p><a href='dashboard.php'>返回仪表板</a></p>";
?>
