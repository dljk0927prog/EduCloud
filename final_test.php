<?php
session_start();
include "db.php";

if (!isset($_SESSION['user']['id'])) {
    die("请先登录");
}

$user_id = $_SESSION['user']['id'];

echo "<h2>🎯 最终测试 - folder_view.php 批量删除功能</h2>";
echo "<p><strong>当前用户ID:</strong> {$user_id}</p>";

// 1. 检查用户文件夹
echo "<h3>1. 📁 用户文件夹：</h3>";
$stmt = $conn->prepare("SELECT id, folder_name FROM folders WHERE creator_id = ? ORDER BY id DESC LIMIT 3");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$folders = $stmt->get_result();

if ($folders->num_rows > 0) {
    echo "<p>✅ 找到 {$folders->num_rows} 个用户文件夹：</p>";
    echo "<div style='background: #f0f8ff; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
    while ($folder = $folders->fetch_assoc()) {
        echo "<p><strong>📂 {$folder['folder_name']}</strong> (ID: {$folder['id']})</p>";
        echo "<ul>";
        echo "<li><a href='folder_view.php?folder_id={$folder['id']}&manage=1' target='_blank'>🔧 管理模式</a></li>";
        echo "<li><a href='folder_view.php?folder_id={$folder['id']}' target='_blank'>👁️ 普通模式</a></li>";
        echo "<li><a href='debug_bulk_delete_complete.php?folder_id={$folder['id']}' target='_blank'>🐛 调试模式</a></li>";
        echo "</ul>";
    }
    echo "</div>";
} else {
    echo "<p>❌ 没有找到用户文件夹</p>";
    echo "<p><a href='create_folder.php'>创建新文件夹</a></p>";
    exit;
}

// 2. 检查相关文件
echo "<h3>2. 📋 检查相关文件：</h3>";
$files_to_check = [
    'folder_view.php' => '主页面文件',
    'delete_folder_files.php' => '删除API',
    'move_files.php' => '移动API',
    'copy_files.php' => '复制API'
];

foreach ($files_to_check as $file => $description) {
    if (file_exists($file)) {
        echo "<p>✅ {$file} - {$description}</p>";
    } else {
        echo "<p>❌ {$file} - {$description} (缺失)</p>";
    }
}

// 3. 测试步骤
echo "<h3>3. 🚀 测试步骤：</h3>";
echo "<div style='background: #e8f5e8; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
echo "<h4>📝 批量删除功能测试：</h4>";
echo "<ol>";
echo "<li>选择一个文件夹，点击上面的'管理模式'链接</li>";
echo "<li>在管理模式下，勾选文件的复选框</li>";
echo "<li>观察底部是否出现批量操作工具栏</li>";
echo "<li>点击'删除选中'按钮</li>";
echo "<li>确认删除操作</li>";
echo "<li>观察文件是否被删除</li>";
echo "</ol>";

echo "<h4>🔍 如果仍然不工作：</h4>";
echo "<ol>";
echo "<li>按F12打开浏览器开发者工具</li>";
echo "<li>切换到 <strong>Console</strong> 标签页</li>";
echo "<li>查看是否有JavaScript错误</li>";
echo "<li>切换到 <strong>Network</strong> 标签页</li>";
echo "<li>点击删除按钮，查看网络请求</li>";
echo "<li>使用'调试模式'链接获取详细信息</li>";
echo "</ol>";
echo "</div>";

// 4. 已修复的问题
echo "<h3>4. ✅ 已修复的问题：</h3>";
echo "<div style='background: #e8f5e8; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
echo "<ul>";
echo "<li>JavaScript方法缩进不一致</li>";
echo "<li>deleteSelected 方法缩进问题</li>";
echo "<li>showMoveDialog 方法缩进问题</li>";
echo "<li>showCopyDialog 方法缩进问题</li>";
echo "<li>copySelectedFiles 方法缩进问题</li>";
echo "<li>downloadSelected 方法缩进问题</li>";
echo "<li>moveSelectedFiles 方法缩进问题</li>";
echo "<li>openPreview 和 closePreview 函数缩进问题</li>";
echo "</ul>";
echo "</div>";

// 5. 快速修复
echo "<h3>5. 🛠️ 快速修复：</h3>";
echo "<div style='background: #f0f8ff; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
echo "<p><strong>如果问题仍然存在，请尝试：</strong></p>";
echo "<ol>";
echo "<li>清除浏览器缓存和Cookie</li>";
echo "<li>重新登录系统</li>";
echo "<li>检查浏览器控制台错误</li>";
echo "<li>验证文件夹中是否有文件</li>";
echo "<li>确认用户权限</li>";
echo "<li>检查JavaScript代码的缩进和语法</li>";
echo "<li>验证所有相关文件是否存在</li>";
echo "</ol>";
echo "</div>";

// 6. 最终建议
echo "<h3>6. 💡 最终建议：</h3>";
echo "<div style='background: #fff3cd; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
echo "<p><strong>现在请按以下步骤测试：</strong></p>";
echo "<ol>";
echo "<li>选择一个文件夹，点击'管理模式'链接</li>";
echo "<li>选择文件并测试批量删除功能</li>";
echo "<li>如果仍然不工作，使用'调试模式'获取详细信息</li>";
echo "<li>检查浏览器控制台是否有错误</li>";
echo "<li>检查网络请求是否正常发送</li>";
echo "</ol>";
echo "</div>";

$conn->close();
?>

<style>
body { 
    font-family: Arial, sans-serif; 
    margin: 20px; 
    background: #f5f5f5;
}
.container {
    max-width: 1000px;
    margin: 0 auto;
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}
h2, h3, h4 { 
    color: #333; 
    border-bottom: 2px solid #4facfe;
    padding-bottom: 10px;
}
h2 { color: #2c3e50; }
h3 { color: #34495e; }
h4 { color: #7f8c8d; }
a { 
    color: #3498db; 
    text-decoration: none;
    font-weight: bold;
}
a:hover { 
    color: #2980b9; 
    text-decoration: underline;
}
ul, ol { 
    margin: 10px 0; 
    padding-left: 25px;
}
li { 
    margin: 8px 0; 
    line-height: 1.6;
}
code { 
    background: #f8f9fa; 
    padding: 2px 6px; 
    border-radius: 4px;
    font-family: 'Courier New', monospace;
}
</style>
