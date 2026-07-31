<?php
/**
 * 修复 group_files 表的文件夹分配
 */

require_once 'db.php';

session_start();

if (!isset($_SESSION['user'])) {
    echo "请先登录";
    exit();
}

$user_id = $_SESSION['user']['id'];
$username = $_SESSION['user']['username'];

echo "<h2>🔧 修复 group_files 表的文件夹分配</h2>";
echo "<p>当前用户: {$username} (ID: {$user_id})</p>";

// 1. 检查 group_files 表结构
echo "<h3>1. 📋 检查表结构</h3>";
$check_folder_id = $conn->query("SHOW COLUMNS FROM files WHERE group_id IS NOT NULL LIKE 'folder_id'");
$has_folder_id = $check_folder_id->num_rows > 0;

if ($has_folder_id) {
    echo "<div style='background: #4CAF50; color: white; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
    echo "✅ group_files 表已有 folder_id 字段";
    echo "</div>";
} else {
    echo "<div style='background: #ff9800; color: white; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
    echo "⚠️ group_files 表缺少 folder_id 字段";
    echo "</div>";
    
    echo "<form method='post' style='margin: 20px 0; padding: 20px; border: 2px solid #ddd; border-radius: 10px;'>";
    echo "<button type='submit' name='add_folder_id' style='padding: 10px 20px; background: #4CAF50; color: white; border: none; border-radius: 5px; cursor: pointer;'>🔧 添加 folder_id 字段</button>";
    echo "</form>";
    
    if (isset($_POST['add_folder_id'])) {
        try {
            $conn->query("ALTER TABLE group_files ADD COLUMN folder_id INT NULL AFTER group_id");
            $conn->query("ALTER TABLE group_files ADD INDEX idx_folder_id (folder_id)");
            echo "<div style='background: #4CAF50; color: white; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
            echo "✅ 成功添加 folder_id 字段！";
            echo "</div>";
            $has_folder_id = true;
            echo "<script>setTimeout(() => location.reload(), 2000);</script>";
        } catch (Exception $e) {
            echo "<div style='background: #f44336; color: white; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
            echo "❌ 添加字段失败: " . $e->getMessage();
            echo "</div>";
        }
    }
}

if ($has_folder_id) {
    // 2. 显示当前 group_files 数据
    echo "<h3>2. 📁 当前 group_files 数据</h3>";
    $group_files = $conn->query("SELECT * FROM files WHERE group_id IS NOT NULL ORDER BY group_id, folder_id");
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>文件名</th><th>群组ID</th><th>文件夹ID</th><th>状态</th></tr>";
    
    if ($group_files->num_rows === 0) {
        echo "<tr><td colspan='5'>没有找到任何文件</td></tr>";
    } else {
        while ($file = $group_files->fetch_assoc()) {
            $folder_status = '';
            if ($file['folder_id'] === null || $file['folder_id'] == 0) {
                $folder_status = '<span style="color: orange;">⚠️ 未分配文件夹</span>';
            } else {
                $folder_status = '<span style="color: green;">✅ 已分配</span>';
            }
            
            echo "<tr>";
            echo "<td>{$file['id']}</td>";
            echo "<td>{$file['file_name']}</td>";
            echo "<td>{$file['group_id']}</td>";
            echo "<td>" . ($file['folder_id'] ?? 'NULL') . "</td>";
            echo "<td>{$folder_status}</td>";
            echo "</tr>";
        }
    }
    echo "</table>";
    
    // 3. 显示群组文件夹
    echo "<h3>3. 📂 群组文件夹</h3>";
    $folders = $conn->query("SELECT * FROM group_folders ORDER BY group_id, name");
    echo "<table border='1' style='border-collapse: collapse; width: 100%;">";
    echo "<tr><th>ID</th><th>群组ID</th><th>文件夹名称</th><th>创建者</th></tr>";
    
    if ($folders->num_rows === 0) {
        echo "<tr><td colspan='4'>没有找到任何文件夹</td></tr>";
    } else {
        while ($folder = $folders->fetch_assoc()) {
            echo "<tr>";
            echo "<td>{$folder['id']}</td>";
            echo "<td>{$folder['group_id']}</td>";
            echo "<td>{$folder['name']}</td>";
            echo "<td>{$folder['created_by']}</td>";
            echo "</tr>";
        }
    }
    echo "</table>";
    
    // 4. 修复选项
    echo "<h3>4. 🔧 修复选项</h3>";
    echo "<form method='post' style='margin: 20px 0; padding: 20px; border: 2px solid #ddd; border-radius: 10px;'>";
    echo "<p><strong>选择修复方式：</strong></p>";
    echo "<p><input type='radio' name='fix_option' value='clear_all' id='clear_all'> <label for='clear_all'>清空所有文件夹分配（让所有文件显示为未分配）</label></p>";
    echo "<p><input type='radio' name='fix_option' value='assign_default' id='assign_default'> <label for='assign_default'>将未分配的文件分配到群组的第一个文件夹</label></p>";
    echo "<p><input type='radio' name='fix_option' value='manual_assign' id='manual_assign'> <label for='manual_assign'>手动分配文件到文件夹</label></p>";
    echo "<br>";
    echo "<button type='submit' name='fix_files' style='padding: 10px 20px; background: #4CAF50; color: white; border: none; border-radius: 5px; cursor: pointer;'>🔧 执行修复</button>";
    echo "</form>";
    
    // 处理修复请求
    if (isset($_POST['fix_files'])) {
        $fix_option = $_POST['fix_option'] ?? '';
        
        try {
            switch ($fix_option) {
                case 'clear_all':
                    // 清空所有文件夹分配
                    $conn->query("UPDATE files SET folder_id = NULL");
                    echo "<div style='background: #4CAF50; color: white; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
                    echo "✅ 已清空所有文件的文件夹分配";
                    echo "</div>";
                    break;
                    
                case 'assign_default':
                    // 将未分配的文件分配到群组的第一个文件夹
                    $result = $conn->query("
                        UPDATE files f 
                        JOIN (
                            SELECT group_id, MIN(id) as first_folder_id 
                            FROM group_folders 
                            GROUP BY group_id
                        ) f ON f.group_id = f.group_id 
                        SET gf.folder_id = f.first_folder_id 
                        WHERE gf.folder_id IS NULL OR gf.folder_id = 0
                    ");
                    echo "<div style='background: #4CAF50; color: white; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
                    echo "✅ 已将未分配的文件分配到群组的第一个文件夹";
                    echo "</div>";
                    break;
                    
                case 'manual_assign':
                    // 显示手动分配界面
                    echo "<h3>5. 🎯 手动分配文件到文件夹</h3>";
                    echo "<p>请选择要分配的文件和目标文件夹：</p>";
                    
                    // 获取未分配的文件
                    $unassigned_files = $conn->query("SELECT * FROM files WHERE group_id IS NOT NULL AND folder_id IS NULL OR folder_id = 0 ORDER BY group_id");
                    
                    if ($unassigned_files->num_rows > 0) {
                        echo "<form method='post'>";
                        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
                        echo "<tr><th>选择</th><th>文件名</th><th>群组ID</th><th>目标文件夹</th></tr>";
                        
                        while ($file = $unassigned_files->fetch_assoc()) {
                            // 获取该群组的文件夹选项
                            $folder_options = $conn->query("SELECT id, name FROM group_folders WHERE group_id = {$file['group_id']} ORDER BY name");
                            
                            echo "<tr>";
                            echo "<td><input type='checkbox' name='selected_files[]' value='{$file['id']}'></td>";
                            echo "<td>{$file['file_name']}</td>";
                            echo "<td>{$file['group_id']}</td>";
                            echo "<td>";
                            echo "<select name='folder_{$file['id']}'>";
                            echo "<option value=''>保持未分配</option>";
                            
                            while ($folder = $folder_options->fetch_assoc()) {
                                echo "<option value='{$folder['id']}'>{$folder['name']}</option>";
                            }
                            echo "</select>";
                            echo "</td>";
                            echo "</tr>";
                        }
                        echo "</table>";
                        echo "<br>";
                        echo "<button type='submit' name='manual_assign' style='padding: 10px 20px; background: #4CAF50; color: white; border: none; border-radius: 5px; cursor: pointer;'>📁 分配选中的文件</button>";
                        echo "</form>";
                    } else {
                        echo "<p>✅ 所有文件都已分配到文件夹</p>";
                    }
                    break;
                    
                default:
                    echo "<div style='background: #ff9800; color: white; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
                    echo "⚠️ 请选择一个修复选项";
                    echo "</div>";
            }
            
            // 刷新页面显示新数据
            if (in_array($fix_option, ['clear_all', 'assign_default'])) {
                echo "<script>setTimeout(() => location.reload(), 2000);</script>";
            }
            
        } catch (Exception $e) {
            echo "<div style='background: #f44336; color: white; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
            echo "❌ 修复失败: " . $e->getMessage();
            echo "</div>";
        }
    }
    
    // 处理手动分配
    if (isset($_POST['manual_assign']) && isset($_POST['selected_files'])) {
        $selected_files = $_POST['selected_files'];
        $updated_count = 0;
        
        foreach ($selected_files as $file_id) {
            $folder_id = $_POST["folder_{$file_id}"] ?? '';
            if (!empty($folder_id)) {
                $update_stmt = $conn->prepare("UPDATE files SET folder_id = ? WHERE id = ?");
                $update_stmt->bind_param("ii", $folder_id, $file_id);
                if ($update_stmt->execute()) {
                    $updated_count++;
                }
                $update_stmt->close();
            }
        }
        
        echo "<div style='background: #4CAF50; color: white; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
        echo "✅ 成功分配 {$updated_count} 个文件到文件夹";
        echo "</div>";
        
        echo "<script>setTimeout(() => location.reload(), 2000);</script>";
    }
}

echo "<h3>🔗 相关链接</h3>";
echo "<ul>";
echo "<li><a href='check_group_files_structure.php' target='_blank'>🔍 检查表结构</a></li>";
echo "<li><a href='debug_group_folders.php' target='_blank'>🔍 调试群组文件夹</a></li>";
echo "<li><a href='test_folder_creation.php' target='_blank'>🧪 测试文件夹创建</a></li>";
echo "</ul>";

$conn->close();
?>
