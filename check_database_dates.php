<?php
/**
 * 检查数据库中的日期值
 * 找出导致 "Incorrect datetime value" 错误的原因
 */

session_start();
include "db.php";

// 检查用户是否已登录
if (!isset($_SESSION['user'])) {
    echo "请先登录";
    exit();
}

$user_id = $_SESSION['user']['id'];
$username = $_SESSION['user']['username'];

echo "<h2>🔍 数据库日期值检查 - 用户: {$username}</h2>";

// 1. 检查 folder_files 表中的日期值
echo "<h3>1. 检查 folder_files 表中的日期值</h3>";

$folder_files_dates = $conn->query("
    SELECT id, folder_id, file_name, uploaded_at, 
           LENGTH(uploaded_at) as date_length,
           uploaded_at REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}' as is_valid_format
    FROM folder_files 
    ORDER BY id DESC 
    LIMIT 20
");

if ($folder_files_dates->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>文件夹ID</th><th>文件名</th><th>uploaded_at 值</th><th>长度</th><th>格式有效</th><th>分析</th></tr>";
    
    while ($row = $folder_files_dates->fetch_assoc()) {
        $date_value = $row['uploaded_at'];
        $date_length = $row['date_length'];
        $is_valid = $row['is_valid_format'];
        
        // 分析日期值
        $analysis = "";
        if (empty($date_value)) {
            $analysis = "⚠️ 空值";
        } elseif ($date_length < 10) {
            $analysis = "⚠️ 过短 ({$date_length} 字符)";
        } elseif ($date_length > 25) {
            $analysis = "⚠️ 过长 ({$date_length} 字符)";
        } elseif (!$is_valid) {
            $analysis = "❌ 格式无效";
        } else {
            $analysis = "✅ 正常";
        }
        
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['folder_id']}</td>";
        echo "<td>{$row['file_name']}</td>";
        echo "<td>" . htmlspecialchars($date_value) . "</td>";
        echo "<td>{$date_length}</td>";
        echo "<td>" . ($is_valid ? '是' : '否') . "</td>";
        echo "<td>{$analysis}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>folder_files 表中没有数据</p>";
}

// 2. 检查 files 表中的日期值
echo "<h3>2. 检查 files 表中的日期值</h3>";

$files_dates = $conn->query("
    SELECT id, filename, uploaded_at, 
           LENGTH(uploaded_at) as date_length,
           uploaded_at REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}' as is_valid_format
    FROM files 
    ORDER BY id DESC 
    LIMIT 20
");

if ($files_dates->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>文件名</th><th>uploaded_at 值</th><th>长度</th><th>格式有效</th><th>分析</th></tr>";
    
    while ($row = $files_dates->fetch_assoc()) {
        $date_value = $row['uploaded_at'];
        $date_length = $row['date_length'];
        $is_valid = $row['is_valid_format'];
        
        // 分析日期值
        $analysis = "";
        if (empty($date_value)) {
            $analysis = "⚠️ 空值";
        } elseif ($date_length < 10) {
            $analysis = "⚠️ 过短 ({$date_length} 字符)";
        } elseif ($date_length > 25) {
            $analysis = "⚠️ 过长 ({$date_length} 字符)";
        } elseif (!$is_valid) {
            $analysis = "❌ 格式无效";
        } else {
            $analysis = "✅ 正常";
        }
        
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['filename']}</td>";
        echo "<td>" . htmlspecialchars($date_value) . "</td>";
        echo "<td>{$date_length}</td>";
        echo "<td>" . ($is_valid ? '是' : '否') . "</td>";
        echo "<td>{$analysis}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>files 表中没有数据</p>";
}

// 3. 检查异常的日期值
echo "<h3>3. 检查异常的日期值</h3>";

$abnormal_dates = $conn->query("
    SELECT 'folder_files' as table_name, id, folder_id as ref_id, file_name as name, uploaded_at
    FROM folder_files 
    WHERE uploaded_at IS NULL 
       OR uploaded_at = '' 
       OR LENGTH(uploaded_at) < 10
       OR uploaded_at NOT REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}'
    UNION ALL
    SELECT 'files' as table_name, id, folder_id as ref_id, filename as name, uploaded_at
    FROM files 
    WHERE uploaded_at IS NULL 
       OR uploaded_at = '' 
       OR LENGTH(uploaded_at) < 10
       OR uploaded_at NOT REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}'
    ORDER BY table_name, id
");

if ($abnormal_dates->num_rows > 0) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 8px; border-left: 4px solid #dc3545; margin: 15px 0;'>";
    echo "<h4>⚠️ 发现异常日期值：</h4>";
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>表名</th><th>ID</th><th>引用ID</th><th>名称</th><th>uploaded_at 值</th></tr>";
    
    while ($row = $abnormal_dates->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['table_name']}</td>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['ref_id']}</td>";
        echo "<td>{$row['name']}</td>";
        echo "<td>" . htmlspecialchars($row['uploaded_at'] ?: 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "</div>";
} else {
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 8px; border-left: 4px solid #28a745; margin: 15px 0;'>";
    echo "<h4>✅ 没有发现异常日期值</h4>";
    echo "</div>";
}

// 4. 测试日期转换
echo "<h3>4. 测试日期转换</h3>";

$test_dates = [
    '2025-08-16 01:53:51',
    '2025',
    '2025-08-16',
    'invalid_date',
    '',
    null
];

echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
echo "<tr><th>测试日期</th><th>类型</th><th>strtotime 结果</th><th>DateTime 结果</th><th>最终结果</th></tr>";

foreach ($test_dates as $test_date) {
    $type = gettype($test_date);
    $strtotime_result = strtotime($test_date);
    $datetime_result = false;
    
    if (is_string($test_date) && !empty($test_date)) {
        $datetime_obj = DateTime::createFromFormat('Y-m-d H:i:s', $test_date);
        $datetime_result = $datetime_obj ? $datetime_obj->getTimestamp() : false;
    }
    
    $final_result = "使用当前时间";
    if ($strtotime_result !== false) {
        $final_result = date('Y-m-d H:i:s', $strtotime_result);
    } elseif ($datetime_result !== false) {
        $final_result = date('Y-m-d H:i:s', $datetime_result);
    }
    
    echo "<tr>";
    echo "<td>" . htmlspecialchars($test_date ?: 'NULL') . "</td>";
    echo "<td>{$type}</td>";
    echo "<td>" . ($strtotime_result ?: 'false') . "</td>";
    echo "<td>" . ($datetime_result ?: 'false') . "</td>";
    echo "<td>{$final_result}</td>";
    echo "</tr>";
}
echo "</table>";

// 5. 修复建议
echo "<h3>5. 🔧 修复建议</h3>";
echo "<div style='background: #fff3cd; padding: 15px; border-radius: 8px; margin: 15px 0;'>";
echo "<h4>如果发现异常日期值：</h4>";
echo "<ol>";
echo "<li><strong>使用快速修复</strong>：<a href='quick_fix_dates.php'>quick_fix_dates.php</a></li>";
echo "<li><strong>使用详细修复工具</strong>：<a href='fix_database_dates.php'>fix_database_dates.php</a></li>";
echo "<li><strong>手动修复</strong>：在数据库中直接更新异常日期值</li>";
echo "</ol>";

echo "<h4>测试移动文件功能：</h4>";
echo "<ol>";
echo "<li><strong>使用调试版本</strong>：<a href='debug_move_files.php'>debug_move_files.php</a></li>";
echo "<li><strong>检查错误日志</strong>：查看 PHP 错误日志获取详细信息</li>";
echo "<li><strong>验证修复效果</strong>：重新测试移动文件功能</li>";
echo "</ol>";
echo "</div>";

// 6. 导航链接
echo "<h3>6. 导航链接</h3>";
echo "<div style='background: #f0f8ff; padding: 15px; border-radius: 8px; margin: 15px 0;'>";
echo "<ul>";
echo "<li><a href='dashboard.php'>🏠 返回仪表板</a></li>";
echo "<li><a href='test_move_files_final.php'>🧪 移动文件测试</a></li>";
echo "<li><a href='quick_fix_dates.php'>⚡ 快速日期修复</a></li>";
echo "<li><a href='fix_database_dates.php'>🔧 详细日期修复工具</a></li>";
echo "</ul>";
echo "</div>";

echo "<br><p><strong>🔍 请仔细检查上面的日期值，找出导致错误的原因！</strong></p>";
?>
