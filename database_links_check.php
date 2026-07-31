<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

include "db.php";

echo "<h1>🔍 数据库表与页面链接检查工具</h1>";
echo "<hr>";

// 1. 检查所有PHP文件
echo "<h2>1. 扫描所有PHP文件</h2>";
$php_files = glob("*.php");
echo "发现 " . count($php_files) . " 个PHP文件<br><br>";

// 2. 检查group_files表的使用情况
echo "<h2>2. group_files表使用情况检查</h2>";

$group_files_usage = [];
$group_files_queries = [];

foreach ($php_files as $file) {
    $content = file_get_contents($file);
    
    // 检查是否包含group_files表引用
    if (strpos($content, 'group_files') !== false) {
        $group_files_usage[] = $file;
        
        // 提取包含group_files的查询语句
        preg_match_all('/(\$.*?=.*?query\s*\(\s*["\'](.*?files.*?)["\']\s*\))/', $content, $matches);
        if (!empty($matches[0])) {
            foreach ($matches[0] as $match) {
                $group_files_queries[$file][] = $match;
            }
        }
        
        // 检查其他可能的引用方式
        if (preg_match_all('/(group_files\s+[a-zA-Z_][a-zA-Z0-9_]*)/', $content, $matches)) {
            foreach ($matches[0] as $match) {
                if (!isset($group_files_queries[$file])) {
                    $group_files_queries[$file] = [];
                }
                $group_files_queries[$file][] = "引用: " . $match;
            }
        }
    }
}

if (empty($group_files_usage)) {
    echo "❌ 没有找到使用group_files表的PHP文件<br>";
} else {
    echo "✅ 发现 " . count($group_files_usage) . " 个文件使用group_files表：<br>";
    foreach ($group_files_usage as $file) {
        echo "- <a href='$file' target='_blank'>$file</a><br>";
        
        if (isset($group_files_queries[$file])) {
            echo "  <div style='margin-left: 20px; margin-bottom: 10px;'>";
            echo "  <strong>使用方式：</strong><br>";
            foreach ($group_files_queries[$file] as $query) {
                echo "  • " . htmlspecialchars($query) . "<br>";
            }
            echo "  </div>";
        }
    }
}

echo "<hr>";

// 3. 检查files表的使用情况
echo "<h2>3. files表使用情况检查</h2>";

$files_usage = [];
$files_queries = [];

foreach ($php_files as $file) {
    $content = file_get_contents($file);
    
    // 检查是否包含files表引用
    if (strpos($content, 'files') !== false && !in_array($file, ['admin_dashboard.php', 'principal_dashboard.php'])) {
        $files_usage[] = $file;
        
        // 提取包含files的查询语句
        preg_match_all('/(\$.*?=.*?query\s*\(\s*["\'](.*?files.*?)["\']\s*\))/', $content, $matches);
        if (!empty($matches[0])) {
            foreach ($matches[0] as $match) {
                $files_queries[$file][] = $match;
            }
        }
    }
}

if (empty($files_usage)) {
    echo "❌ 没有找到使用files表的PHP文件<br>";
} else {
    echo "✅ 发现 " . count($files_usage) . " 个文件使用files表：<br>";
    foreach ($files_usage as $file) {
        echo "- <a href='$file' target='_blank'>$file</a><br>";
        
        if (isset($files_queries[$file])) {
            echo "  <div style='margin-left: 20px; margin-bottom: 10px;'>";
            echo "  <strong>使用方式：</strong><br>";
            foreach ($files_queries[$file] as $query) {
                echo "  • " . htmlspecialchars($query) . "<br>";
            }
            echo "  </div>";
        }
    }
}

echo "<hr>";

// 4. 检查folder_files表的使用情况
echo "<h2>4. folder_files表使用情况检查</h2>";

$folder_files_usage = [];
$folder_files_queries = [];

foreach ($php_files as $file) {
    $content = file_get_contents($file);
    
    // 检查是否包含folder_files表引用
    if (strpos($content, 'folder_files') !== false) {
        $folder_files_usage[] = $file;
        
        // 提取包含folder_files的查询语句
        preg_match_all('/(\$.*?=.*?query\s*\(\s*["\'](.*?folder_files.*?)["\']\s*\))/', $content, $matches);
        if (!empty($matches[0])) {
            foreach ($matches[0] as $match) {
                $folder_files_queries[$file][] = $match;
            }
        }
    }
}

if (empty($folder_files_usage)) {
    echo "❌ 没有找到使用folder_files表的PHP文件<br>";
} else {
    echo "✅ 发现 " . count($folder_files_usage) . " 个文件使用folder_files表：<br>";
    foreach ($folder_files_usage as $file) {
        echo "- <a href='$file' target='_blank'>$file</a><br>";
        
        if (isset($folder_files_queries[$file])) {
            echo "  <div style='margin-left: 20px; margin-bottom: 10px;'>";
            echo "  <strong>使用方式：</strong><br>";
            foreach ($folder_files_queries[$file] as $query) {
                echo "  • " . htmlspecialchars($query) . "<br>";
            }
            echo "  </div>";
        }
    }
}

echo "<hr>";

// 5. 检查数据库表结构
echo "<h2>5. 数据库表结构检查</h2>";

$tables_to_check = ['group_files', 'files', 'folder_files', 'group_folders', 'folders', 'groups'];

foreach ($tables_to_check as $table) {
    echo "<h3>$table 表结构：</h3>";
    try {
        $result = $conn->query("DESCRIBE $table");
        if ($result && $result->num_rows > 0) {
            echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-bottom: 20px;'>";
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
            echo "❌ 无法获取$table表结构<br>";
        }
    } catch (Exception $e) {
        echo "❌ 查询$table表结构失败: " . $e->getMessage() . "<br>";
    }
}

echo "<hr>";

// 6. 检查实际数据
echo "<h2>6. 实际数据检查</h2>";

// 检查group_files表数据
echo "<h3>group_files表数据：</h3>";
try {
    $result = $conn->query("SELECT COUNT(*) as count FROM files WHERE group_id IS NOT NULL");
    if ($result) {
        $count = $result->fetch_assoc()['count'];
        echo "总记录数：$count<br>";
        
        if ($count > 0) {
            $data = $conn->query("SELECT * FROM files WHERE group_id IS NOT NULL LIMIT 5");
            echo "前5条记录：<br>";
            while ($row = $data->fetch_assoc()) {
                echo "- ID: {$row['id']}, 文件名: {$row['file_name']}, 群组ID: {$row['group_id']}<br>";
            }
        }
    }
} catch (Exception $e) {
    echo "❌ 查询group_files表失败: " . $e->getMessage() . "<br>";
}

// 检查files表中群组文件
echo "<h3>files表中群组文件：</h3>";
try {
    $result = $conn->query("SELECT COUNT(*) as count FROM files WHERE group_id IS NOT NULL");
    if ($result) {
        $count = $result->fetch_assoc()['count'];
        echo "总记录数：$count<br>";
        
        if ($count > 0) {
            $data = $conn->query("SELECT * FROM files WHERE group_id IS NOT NULL LIMIT 5");
            echo "前5条记录：<br>";
            while ($row = $data->fetch_assoc()) {
                echo "- ID: {$row['id']}, 文件名: {$row['filename']}, 群组ID: {$row['group_id']}<br>";
            }
        }
    }
} catch (Exception $e) {
    echo "❌ 查询files表群组文件失败: " . $e->getMessage() . "<br>";
}

echo "<hr>";

// 7. 总结和建议
echo "<h2>7. 总结和建议</h2>";
echo "<div style='background: #e3f2fd; padding: 15px; border-radius: 10px; border-left: 4px solid #2196f3;'>";
echo "<h4 style='margin: 0 0 10px 0; color: #1976d2;'>📊 发现的问题：</h4>";
echo "<ul style='margin: 0; padding-left: 20px; color: #1976d2;'>";

if (empty($group_files_usage)) {
    echo "<li>❌ group_files表没有被任何页面使用</li>";
} else {
    echo "<li>✅ group_files表被 " . count($group_files_usage) . " 个页面使用</li>";
}

if (empty($files_usage)) {
    echo "<li>❌ files表没有被其他页面使用</li>";
} else {
    echo "<li>✅ files表被 " . count($files_usage) . " 个页面使用</li>";
}

echo "</ul>";
echo "</div>";

echo "<div style='background: #fff3e0; padding: 15px; border-radius: 10px; border-left: 4px solid #ff9800; margin-top: 15px;'>";
echo "<h4 style='margin: 0 0 10px 0; color: #f57c00;'>💡 建议：</h4>";
echo "<ul style='margin: 0; padding-left: 20px; color: #f57c00;'>";
echo "<li>检查group_files表是否真的需要，如果不需要可以考虑删除</li>";
echo "<li>统一文件存储逻辑，避免在多个表中存储相同信息</li>";
echo "<li>确保所有页面使用一致的文件查询方式</li>";
echo "</ul>";
echo "</div>";

echo "<hr>";
echo "<h2>🎯 下一步操作</h2>";
echo "<p><a href='admin_dashboard.php'>返回管理员仪表板</a></p>";
echo "<p><a href='index.php'>返回首页</a></p>";
?>
