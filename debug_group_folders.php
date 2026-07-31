<?php
/**
 * 调试群组文件夹创建问题
 */

require_once 'db.php';

session_start();

if (!isset($_SESSION['user'])) {
    echo "请先登录";
    exit();
}

$user_id = $_SESSION['user']['id'];
$username = $_SESSION['user']['username'];

echo "<h2>🔍 调试群组文件夹创建问题</h2>";
echo "<p>当前用户: {$username} (ID: {$user_id})</p>";

// 1. 检查 group_folders 表是否存在
echo "<h3>1. 📋 检查 group_folders 表</h3>";
$check_table = $conn->query("SHOW TABLES LIKE 'group_folders'");

if ($check_table->num_rows === 0) {
    echo "<p style='color: red;'>❌ group_folders 表不存在！</p>";
    echo "<p>请先运行 <a href='create_group_folders_table.php' target='_blank'>create_group_folders_table.php</a> 来创建表</p>";
    exit();
} else {
    echo "<p style='color: green;'>✅ group_folders 表存在</p>";
}

// 2. 显示表结构
echo "<h3>2. 🏗️ 表结构</h3>";
$describe_table = $conn->query("DESCRIBE group_folders");
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>字段名</th><th>类型</th><th>NULL</th><th>键</th><th>默认值</th><th>额外</th></tr>";

while ($row = $describe_table->fetch_assoc()) {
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

// 3. 检查所有群组
echo "<h3>3. 👥 检查所有群组</h3>";
$groups = $conn->query("SELECT id, group_name, creator_id FROM `groups` ORDER BY id");
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>群组ID</th><th>群组名称</th><th>创建者ID</th><th>文件夹数量</th><th>操作</th></tr>";

while ($group = $groups->fetch_assoc()) {
    // 检查该群组的文件夹数量
    $folder_count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM group_folders WHERE group_id = ?");
    $folder_count_stmt->bind_param("i", $group['id']);
    $folder_count_stmt->execute();
    $folder_count = $folder_count_stmt->get_result()->fetch_assoc()['count'];
    
    echo "<tr>";
    echo "<td>{$group['id']}</td>";
    echo "<td>{$group['group_name']}</td>";
    echo "<td>{$group['creator_id']}</td>";
    echo "<td>{$folder_count}</td>";
    echo "<td><a href='group_view.php?group_id={$group['id']}' target='_blank'>查看群组</a></td>";
    echo "</tr>";
    
    $folder_count_stmt->close();
}
echo "</table>";

// 4. 检查 group_folders 表中的所有数据
echo "<h3>4. 📁 所有文件夹数据</h3>";
$all_folders = $conn->query("
    SELECT gf.*, g.group_name, u.username as creator_name 
    FROM group_folders gf 
    JOIN `groups` g ON gf.group_id = g.id 
    JOIN users u ON gf.created_by = u.id 
    ORDER BY gf.created_at DESC
");

if ($all_folders->num_rows === 0) {
    echo "<p style='color: orange;'>⚠️ 没有找到任何文件夹数据</p>";
} else {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>群组名称</th><th>文件夹名称</th><th>创建者</th><th>创建时间</th></tr>";
    
    while ($folder = $all_folders->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$folder['id']}</td>";
        echo "<td>{$folder['group_name']}</td>";
        echo "<td>{$folder['name']}</td>";
        echo "<td>{$folder['creator_name']}</td>";
        echo "<td>{$folder['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// 5. 测试创建文件夹
echo "<h3>5. 🧪 测试创建文件夹</h3>";
echo "<form method='post' style='margin: 20px 0; padding: 20px; border: 2px solid #ddd; border-radius: 10px;'>";
echo "<p><strong>测试创建文件夹：</strong></p>";
echo "<p>群组ID: <input type='number' name='test_group_id' value='1' min='1' style='padding: 8px; margin: 0 10px;'></p>";
echo "<p>文件夹名称: <input type='text' name='test_folder_name' value='测试文件夹_" . time() . "' style='padding: 8px; margin: 0 10px; width: 200px;'></p>";
echo "<button type='submit' name='test_create' style='padding: 10px 20px; background: #4CAF50; color: white; border: none; border-radius: 5px; cursor: pointer;'>测试创建</button>";
echo "</form>";

// 处理测试创建
if (isset($_POST['test_create'])) {
    $test_group_id = intval($_POST['test_group_id']);
    $test_folder_name = trim($_POST['test_folder_name']);
    
    if (!empty($test_folder_name) && $test_group_id > 0) {
        // 检查群组是否存在
        $group_check = $conn->prepare("SELECT id, group_name FROM `groups` WHERE id = ?");
        $group_check->bind_param("i", $test_group_id);
        $group_check->execute();
        $group_result = $group_check->get_result();
        
        if ($group_result->num_rows > 0) {
            $group_info = $group_result->fetch_assoc();
            
            // 检查文件夹名称是否已存在
            $folder_check = $conn->prepare("SELECT id FROM group_folders WHERE group_id = ? AND name = ?");
            $folder_check->bind_param("is", $test_group_id, $test_folder_name);
            $folder_check->execute();
            $folder_result = $folder_check->get_result();
            
            if ($folder_result->num_rows === 0) {
                // 创建测试文件夹
                $create_test = $conn->prepare("INSERT INTO group_folders (group_id, name, created_by, created_at) VALUES (?, ?, ?, NOW())");
                $create_test->bind_param("isi", $test_group_id, $test_folder_name, $user_id);
                
                if ($create_test->execute()) {
                    echo "<p style='color: green;'>✅ 测试文件夹创建成功！</p>";
                    echo "<p>群组: {$group_info['group_name']} (ID: {$test_group_id})</p>";
                    echo "<p>文件夹: {$test_folder_name}</p>";
                    echo "<p>创建者: {$username} (ID: {$user_id})</p>";
                    echo "<p>创建时间: " . date('Y-m-d H:i:s') . "</p>";
                    
                    // 刷新页面显示新数据
                    echo "<script>setTimeout(() => location.reload(), 2000);</script>";
                } else {
                    echo "<p style='color: red;'>❌ 测试文件夹创建失败: " . $conn->error . "</p>";
                }
                $create_test->close();
            } else {
                echo "<p style='color: orange;'>⚠️ 文件夹名称已存在</p>";
            }
            $folder_check->close();
        } else {
            echo "<p style='color: red;'>❌ 指定的群组ID不存在</p>";
        }
        $group_check->close();
    } else {
        echo "<p style='color: red;'>❌ 请输入有效的群组ID和文件夹名称</p>";
    }
}

echo "<h3>🔗 相关链接</h3>";
echo "<ul>";
echo "<li><a href='create_group_folders_table.php' target='_blank'>🔧 创建 group_folders 表</a></li>";
echo "<li><a href='group_view.php?group_id=1' target='_blank'>📁 测试群组页面</a></li>";
echo "<li><a href='all_groups.php' target='_blank'>👥 所有群组</a></li>";
echo "</ul>";

$conn->close();
?>
