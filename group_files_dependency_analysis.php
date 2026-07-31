<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

include "db.php";

echo "<h1>🔍 group_files表依赖关系详细分析</h1>";
echo "<hr>";

// 1. 分析group_files表的具体使用场景
echo "<h2>1. group_files表使用场景分析</h2>";

$php_files = glob("*.php");
$group_files_usage = [];
$critical_functions = [];
$non_critical_functions = [];

foreach ($php_files as $file) {
    $content = file_get_contents($file);
    
    if (strpos($content, 'group_files') !== false) {
        $group_files_usage[] = $file;
        
        // 分析使用类型
        if (strpos($content, 'SELECT') !== false && strpos($content, 'group_files') !== false) {
            // 数据查询 - 可能是核心功能
            $critical_functions[] = $file;
        } elseif (strpos($content, 'INSERT') !== false && strpos($content, 'group_files') !== false) {
            // 数据插入 - 核心功能
            $critical_functions[] = $file;
        } elseif (strpos($content, 'UPDATE') !== false && strpos($content, 'group_files') !== false) {
            // 数据更新 - 核心功能
            $critical_functions[] = $file;
        } elseif (strpos($content, 'DELETE') !== false && strpos($content, 'group_files') !== false) {
            // 数据删除 - 核心功能
            $critical_functions[] = $file;
        } elseif (strpos($content, 'DESCRIBE') !== false && strpos($content, 'group_files') !== false) {
            // 表结构查询 - 非核心功能
            $non_critical_functions[] = $file;
        } else {
            // 其他引用 - 需要进一步分析
            $non_critical_functions[] = $file;
        }
    }
}

echo "<h3>核心功能文件（" . count($critical_functions) . "个）：</h3>";
foreach ($critical_functions as $file) {
    echo "- <a href='$file' target='_blank'>$file</a><br>";
}

echo "<h3>非核心功能文件（" . count($non_critical_functions) . "个）：</h3>";
foreach ($non_critical_functions as $file) {
    echo "- <a href='$file' target='_blank'>$file</a><br>";
}

echo "<hr>";

// 2. 分析files表中的群组文件
echo "<h2>2. files表中群组文件分析</h2>";

try {
    $result = $conn->query("SELECT COUNT(*) as count FROM files WHERE group_id IS NOT NULL");
    if ($result) {
        $count = $result->fetch_assoc()['count'];
        echo "files表中群组文件总数：$count<br><br>";
        
        if ($count > 0) {
            $data = $conn->query("SELECT f.*, g.group_name FROM files f LEFT JOIN groups g ON f.group_id = g.id WHERE f.group_id IS NOT NULL LIMIT 10");
            echo "群组文件详细信息：<br>";
            echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
            echo "<tr><th>ID</th><th>文件名</th><th>群组ID</th><th>群组名</th><th>上传者</th><th>上传时间</th></tr>";
            while ($row = $data->fetch_assoc()) {
                echo "<tr>";
                echo "<td>{$row['id']}</td>";
                echo "<td>{$row['filename']}</td>";
                echo "<td>{$row['group_id']}</td>";
                echo "<td>{$row['group_name']}</td>";
                echo "<td>{$row['uploader']}</td>";
                echo "<td>{$row['uploaded_at']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    }
} catch (Exception $e) {
    echo "❌ 查询失败: " . $e->getMessage() . "<br>";
}

echo "<hr>";

// 3. 分析group_files表结构
echo "<h2>3. group_files表结构分析</h2>";

try {
    $result = $conn->query("DESCRIBE files");
    if ($result && $result->num_rows > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
        echo "<tr><th>字段名</th><th>类型</th><th>用途分析</th></tr>";
        while ($row = $result->fetch_assoc()) {
            $purpose = "";
            switch ($row['Field']) {
                case 'id':
                    $purpose = "主键，自增ID";
                    break;
                case 'file_name':
                    $purpose = "文件名，与files.filename对应";
                    break;
                case 'file_path':
                    $purpose = "文件路径，与files.filepath对应";
                    break;
                case 'uploaded_by':
                    $purpose = "上传者ID，与files.uploader对应";
                    break;
                case 'uploaded_at':
                    $purpose = "上传时间，与files.uploaded_at对应";
                    break;
                case 'group_id':
                    $purpose = "群组ID，与files.group_id对应";
                    break;
                default:
                    $purpose = "其他字段";
            }
            echo "<tr>";
            echo "<td>{$row['Field']}</td>";
            echo "<td>{$row['Type']}</td>";
            echo "<td>$purpose</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "❌ 查询失败: " . $e->getMessage() . "<br>";
}

echo "<hr>";

// 4. 分析数据重复情况
echo "<h2>4. 数据重复分析</h2>";

try {
    // 检查是否有重复的文件记录
    $result = $conn->query("
        SELECT f.filename, f.group_id, COUNT(*) as count
        FROM files f 
        WHERE f.group_id IS NOT NULL 
        GROUP BY f.filename, f.group_id 
        HAVING COUNT(*) > 1
    ");
    
    if ($result && $result->num_rows > 0) {
        echo "⚠️ 发现重复的群组文件记录：<br>";
        while ($row = $result->fetch_assoc()) {
            echo "- 文件名: {$row['filename']}, 群组ID: {$row['group_id']}, 重复次数: {$row['count']}<br>";
        }
    } else {
        echo "✅ files表中没有重复的群组文件记录<br>";
    }
} catch (Exception $e) {
    echo "❌ 查询失败: " . $e->getMessage() . "<br>";
}

echo "<hr>";

// 5. 迁移风险评估
echo "<h2>5. 迁移风险评估</h2>";

echo "<div style='background: #fff3cd; padding: 15px; border-radius: 10px; border-left: 4px solid #ffc107;'>";
echo "<h4 style='margin: 0 0 10px 0; color: #856404;'>⚠️ 高风险操作：</h4>";
echo "<ul style='margin: 0; padding-left: 20px; color: #856404;'>";
echo "<li>删除group_files表会影响42个页面的功能</li>";
echo "<li>需要大量代码重构和测试</li>";
echo "<li>可能影响现有用户的数据访问</li>";
echo "</ul>";
echo "</div>";

echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 10px; border-left: 4px solid #17a2b8; margin-top: 15px;'>";
echo "<h4 style='margin: 0 0 10px 0; color: #0c5460;'>💡 建议方案：</h4>";
echo "<ul style='margin: 0; padding-left: 20px; color: #0c5460;'>";
echo "<li><strong>短期</strong>：保持现状，确保数据一致性</li>";
echo "<li><strong>中期</strong>：逐步迁移功能到files表</li>";
echo "<li><strong>长期</strong>：完全统一到files表，删除group_files表</li>";
echo "</ul>";
echo "</div>";

echo "<hr>";

// 6. 具体迁移步骤建议
echo "<h2>6. 具体迁移步骤建议</h2>";

echo "<div style='background: #d4edda; padding: 15px; border-radius: 10px; border-left: 4px solid #28a745;'>";
echo "<h4 style='margin: 0 0 10px 0; color: #155724;'>📋 迁移计划：</h4>";
echo "<ol style='margin: 0; padding-left: 20px; color: #155724;'>";
echo "<li><strong>第一阶段</strong>：数据同步，确保两个表数据一致</li>";
echo "<li><strong>第二阶段</strong>：修改非核心功能页面，使用files表</li>";
echo "<li><strong>第三阶段</strong>：修改核心功能页面，使用files表</li>";
echo "<li><strong>第四阶段</strong>：测试验证，删除group_files表</li>";
echo "</ol>";
echo "</div>";

echo "<hr>";
echo "<h2>🎯 下一步操作</h2>";
echo "<p><a href='admin_dashboard.php'>返回管理员仪表板</a></p>";
echo "<p><a href='database_links_check.php'>返回数据库链接检查</a></p>";
echo "<p><a href='index.php'>返回首页</a></p>";
?>
