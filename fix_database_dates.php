<?php
/**
 * 修复数据库中的异常日期值
 * 检查和修复可能导致 "Incorrect datetime value" 错误的日期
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
$user_role = $_SESSION['user']['role'];

echo "<h2>🔧 数据库日期修复工具 - 用户: {$username} ({$user_role})</h2>";

// 1. 检查异常日期值
echo "<h3>1. 检查异常日期值</h3>";

// 检查 folder_files 表中的异常日期
$abnormal_dates = $conn->query("
    SELECT id, folder_id, file_name, uploaded_at,
           CASE 
               WHEN uploaded_at IS NULL THEN 'NULL'
               WHEN uploaded_at = '' THEN '空字符串'
               WHEN LENGTH(uploaded_at) < 10 THEN '过短'
               WHEN uploaded_at NOT REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}' THEN '格式错误'
               ELSE '正常'
           END as date_status
    FROM folder_files 
    WHERE uploaded_at IS NULL 
       OR uploaded_at = '' 
       OR LENGTH(uploaded_at) < 10
       OR uploaded_at NOT REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}'
    ORDER BY date_status, uploaded_at
");

if ($abnormal_dates->num_rows > 0) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 8px; border-left: 4px solid #dc3545; margin: 15px 0;'>";
    echo "<h4>⚠️ 发现异常日期值：</h4>";
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>文件夹ID</th><th>文件名</th><th>uploaded_at 值</th><th>状态</th><th>操作</th></tr>";
    
    while ($row = $abnormal_dates->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['folder_id']}</td>";
        echo "<td>{$row['file_name']}</td>";
        echo "<td>" . ($row['uploaded_at'] ?: 'NULL') . "</td>";
        echo "<td style='color: red;'>{$row['date_status']}</td>";
        echo "<td><button onclick='fixDate({$row['id']})'>修复日期</button></td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "</div>";
} else {
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 8px; border-left: 4px solid #28a745; margin: 15px 0;'>";
    echo "<h4>✅ 没有发现异常日期值</h4>";
    echo "</div>";
}

// 2. 检查 files 表中的异常日期
echo "<h3>2. 检查 files 表中的异常日期</h3>";

$files_abnormal_dates = $conn->query("
    SELECT id, filename, uploaded_at,
           CASE 
               WHEN uploaded_at IS NULL THEN 'NULL'
               WHEN uploaded_at = '' THEN '空字符串'
               WHEN LENGTH(uploaded_at) < 10 THEN '过短'
               WHEN uploaded_at NOT REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}' THEN '格式错误'
               ELSE '正常'
           END as date_status
    FROM files 
    WHERE uploaded_at IS NULL 
       OR uploaded_at = '' 
       OR LENGTH(uploaded_at) < 10
       OR uploaded_at NOT REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}'
    ORDER BY date_status, uploaded_at
    LIMIT 10
");

if ($files_abnormal_dates->num_rows > 0) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 8px; border-left: 4px solid #dc3545; margin: 15px 0;'>";
    echo "<h4>⚠️ files 表中发现异常日期值：</h4>";
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>文件名</th><th>uploaded_at 值</th><th>状态</th><th>操作</th></tr>";
    
    while ($row = $files_abnormal_dates->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['filename']}</td>";
        echo "<td>" . ($row['uploaded_at'] ?: 'NULL') . "</td>";
        echo "<td style='color: red;'>{$row['date_status']}</td>";
        echo "<td><button onclick='fixFileDate({$row['id']})'>修复日期</button></td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "</div>";
} else {
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 8px; border-left: 4px solid #28a745; margin: 15px 0;'>";
    echo "<h4>✅ files 表中没有发现异常日期值</h4>";
    echo "</div>";
}

// 3. 批量修复功能
echo "<h3>3. 批量修复功能</h3>";
echo "<div style='background: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #ffc107; margin: 15px 0;'>";
echo "<h4>🔧 修复选项：</h4>";
echo "<button onclick='fixAllDates()' style='background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 5px;'>修复所有异常日期</button>";
echo "<button onclick='fixNullDates()' style='background: #17a2b8; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 5px;'>修复 NULL 日期</button>";
echo "<button onclick='fixEmptyDates()' style='background: #6f42c1; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 5px;'>修复空字符串日期</button>";
echo "</div>";

// 4. 修复说明
echo "<h3>4. 修复说明</h3>";
echo "<div style='background: #f0f8ff; padding: 15px; border-radius: 8px; margin: 15px 0;'>";
echo "<h4>📝 修复策略：</h4>";
echo "<ul>";
echo "<li><strong>NULL 日期：</strong>设置为当前时间</li>";
echo "<li><strong>空字符串：</strong>设置为当前时间</li>";
echo "<li><strong>格式错误：</strong>设置为当前时间</li>";
echo "<li><strong>过短日期：</strong>设置为当前时间</li>";
echo "</ul>";

echo "<h4>⚠️ 注意事项：</h4>";
echo "<ul>";
echo "<li>修复操作会更新数据库记录</li>";
echo "<li>建议在修复前备份数据库</li>";
echo "<li>修复后需要重新测试移动文件功能</li>";
echo "</ul>";
echo "</div>";

// 5. 导航链接
echo "<br><a href='dashboard.php'>返回仪表板</a> | ";
echo "<a href='test_move_fix_verification.php'>返回修复验证</a> | ";
echo "<a href='test_date_format_fix.php'>日期格式测试</a>";

// JavaScript 函数
echo "<script>
function fixDate(id) {
    if (confirm('确定要修复这个文件的日期吗？')) {
        fetch('fix_single_date.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                table: 'folder_files',
                id: id
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('日期修复成功！');
                location.reload();
            } else {
                alert('修复失败：' + data.error);
            }
        });
    }
}

function fixFileDate(id) {
    if (confirm('确定要修复这个文件的日期吗？')) {
        fetch('fix_single_date.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                table: 'files',
                id: id
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('日期修复成功！');
                location.reload();
            } else {
                alert('修复失败：' + data.error);
            }
        });
    }
}

function fixAllDates() {
    if (confirm('确定要修复所有异常日期吗？这将更新数据库记录。')) {
        fetch('fix_all_dates.php', {
            method: 'POST'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('批量修复完成！修复了 ' + data.fixed_count + ' 个记录。');
                location.reload();
            } else {
                alert('批量修复失败：' + data.error);
            }
        });
    }
}

function fixNullDates() {
    if (confirm('确定要修复所有 NULL 日期吗？')) {
        fetch('fix_null_dates.php', {
            method: 'POST'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('NULL 日期修复完成！修复了 ' + data.fixed_count + ' 个记录。');
                location.reload();
            } else {
                alert('修复失败：' + data.error);
            }
        });
    }
}

function fixEmptyDates() {
    if (confirm('确定要修复所有空字符串日期吗？')) {
        fetch('fix_empty_dates.php', {
            method: 'POST'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('空字符串日期修复完成！修复了 ' + data.fixed_count + ' 个记录。');
                location.reload();
            } else {
                alert('修复失败：' + data.error);
            }
        });
    }
}
</script>";
?>
