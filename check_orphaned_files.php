<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
include "db.php";
include_once "languages.php";

// 获取当前主题设置
$current_theme = "light"; // 默认主题
$res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'theme_mode'");
if ($res && $row = $res->fetch_assoc()) {
    $current_theme = $row['setting_value'];
}

if (!isset($_SESSION['user']['id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user']['id'];
$user_role = $_SESSION['user']['role'] ?? '';

// 检查权限
if ($user_role !== 'admin') {
    echo '❌ ' . Language::get('admin_only_page');
    exit();
}

// 执行清理操作
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    switch ($action) {
        case 'cleanup_orphaned_files':
            cleanupOrphanedFiles($conn);
            break;
        case 'cleanup_orphaned_records':
            cleanupOrphanedRecords($conn);
            break;
        case 'cleanup_physical_files':
            cleanupPhysicalFiles($conn);
            break;
    }
}

function cleanupOrphanedFiles($conn) {
    echo "<div class='alert success'>🧹 " . Language::get('cleanup_started_orphaned_files') . "</div>";
    
    // 查找folder_files表中存在但files表中不存在的记录
    $orphaned_files = $conn->query("
        SELECT ff.* FROM folder_files ff 
        LEFT JOIN files f ON ff.file_name = f.filename 
        WHERE f.id IS NULL
    ");
    
    $deleted_count = 0;
    while ($file = $orphaned_files->fetch_assoc()) {
        // 删除物理文件
        if (file_exists($file['file_path'])) {
            @unlink($file['file_path']);
        }
        
        // 删除记录
        $stmt = $conn->prepare("DELETE FROM folder_files WHERE id = ?");
        $stmt->bind_param("i", $file['id']);
        if ($stmt->execute()) {
            $deleted_count++;
        }
    }
    
    echo "<div class='alert success'>✅ " . sprintf(Language::get('cleanup_done_orphaned_records'), $deleted_count) . "</div>";
}

function cleanupOrphanedRecords($conn) {
    echo "<div class='alert success'>🧹 " . Language::get('cleanup_started_orphaned_records') . "</div>";
    
    // 查找files表中存在但folder_files表中不存在的记录
    $orphaned_records = $conn->query("
        SELECT f.* FROM files f 
        LEFT JOIN folder_files ff ON f.filename = ff.file_name 
        WHERE ff.id IS NULL
    ");
    
    $deleted_count = 0;
    while ($file = $orphaned_records->fetch_assoc()) {
        // 删除物理文件
        if (file_exists($file['filepath'])) {
            @unlink($file['filepath']);
        }
        
        // 删除记录
        $stmt = $conn->prepare("DELETE FROM files WHERE id = ?");
        $stmt->bind_param("i", $file['id']);
        if ($stmt->execute()) {
            $deleted_count++;
        }
    }
    
    echo "<div class='alert success'>✅ " . sprintf(Language::get('cleanup_done_orphaned_records'), $deleted_count) . "</div>";
}

function cleanupPhysicalFiles($conn) {
    echo "<div class='alert success'>🧹 " . Language::get('cleanup_started_physical_files') . "</div>";
    
    $uploads_dir = __DIR__ . "/uploads/";
    $deleted_count = 0;
    
    if (is_dir($uploads_dir)) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($uploads_dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $file_path = $file->getRealPath();
                $relative_path = str_replace($uploads_dir, '', $file_path);
                
                // 检查文件是否在数据库中有记录
                $stmt = $conn->prepare("
                    SELECT COUNT(*) as count FROM (
                        SELECT filename as name FROM files WHERE filepath LIKE ?
                        UNION
                        SELECT file_name as name FROM folder_files WHERE file_path LIKE ?
                    ) as combined
                ");
                $search_pattern = "%" . $relative_path . "%";
                $stmt->bind_param("ss", $search_pattern, $search_pattern);
                $stmt->execute();
                $result = $stmt->get_result();
                $count = $result->fetch_assoc()['count'];
                
                if ($count == 0) {
                    // 文件在数据库中没有记录，可以删除
                    if (@unlink($file_path)) {
                        $deleted_count++;
                    }
                }
            }
        }
    }
    
    echo "<div class='alert success'>✅ " . sprintf(Language::get('cleanup_done_physical_files'), $deleted_count) . "</div>";
}

// 获取统计信息
function getOrphanedFilesCount($conn) {
    $result = $conn->query("
        SELECT COUNT(*) as count FROM folder_files ff 
        LEFT JOIN files f ON ff.file_name = f.filename 
        WHERE f.id IS NULL
    ");
    return $result->fetch_assoc()['count'];
}

function getOrphanedRecordsCount($conn) {
    $result = $conn->query("
        SELECT COUNT(*) as count FROM files f 
        LEFT JOIN folder_files ff ON f.filename = ff.file_name 
        WHERE ff.id IS NULL
    ");
    return $result->fetch_assoc()['count'];
}

function getPhysicalFilesCount($conn) {
    $uploads_dir = __DIR__ . "/uploads/";
    $count = 0;
    
    if (is_dir($uploads_dir)) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($uploads_dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $count++;
            }
        }
    }
    
    return $count;
}

function getDatabaseFilesCount($conn) {
    $files_count = $conn->query("SELECT COUNT(*) as count FROM files")->fetch_assoc()['count'];
    $folder_files_count = $conn->query("SELECT COUNT(*) as count FROM folder_files")->fetch_assoc()['count'];
    return $files_count + $folder_files_count;
}

$orphaned_files_count = getOrphanedFilesCount($conn);
$orphaned_records_count = getOrphanedRecordsCount($conn);
$physical_files_count = getPhysicalFilesCount($conn);
$database_files_count = getDatabaseFilesCount($conn);
?>

<!DOCTYPE html>
<html lang="<?php echo Language::getCurrentLang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🔍 <?php echo Language::get('filesystem_integrity_check'); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet">
    <link href="theme.css" rel="stylesheet">
    <style>
        * { 
            box-sizing: border-box; 
            margin: 0; 
            padding: 0; 
            font-family: 'Poppins', sans-serif; 
        }
        
        body { 
            background: linear-gradient(to right, #e0f0ff, #ffffff); 
            padding: 40px; 
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .header h1 {
            color: #2c3e50;
            font-size: 2.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #4e9af1, #6fcbff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 16px;
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1);
            text-align: center;
            transition: 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.15);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: #666;
            font-size: 14px;
        }
        
        .warning .stat-number {
            color: #ff6b6b;
        }
        
        .success .stat-number {
            color: #28a745;
        }
        
        .info .stat-number {
            color: #17a2b8;
        }
        
        .actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .action-btn {
            background: linear-gradient(135deg, #4e9af1, #6fcbff);
            color: white;
            border: none;
            padding: 15px 20px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: 0.3s;
            text-align: center;
        }
        
        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
        }
        
        .danger {
            background: linear-gradient(135deg, #ff6b6b, #ee5a24);
        }
        
        .success {
            background: linear-gradient(135deg, #28a745, #20c997);
        }
        
        .warning {
            background: linear-gradient(135deg, #ffc107, #fd7e14);
        }
        
        .back-btn {
            background: linear-gradient(135deg, #6c757d, #495057);
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            border-radius: 8px;
            display: inline-block;
            margin-bottom: 20px;
            transition: 0.3s;
        }
        
        .back-btn:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            font-weight: 600;
        }
        
        .alert.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert.warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        .alert.danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .details-section {
            background: white;
            padding: 20px;
            border-radius: 16px;
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        .details-section h3 {
            color: #2c3e50;
            margin-bottom: 15px;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 10px;
        }
        
        .file-list {
            max-height: 300px;
            overflow-y: auto;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 10px;
        }
        
        .file-item {
            padding: 8px;
            border-bottom: 1px solid #f8f9fa;
            font-family: monospace;
            font-size: 12px;
        }
        
        .file-item:last-child {
            border-bottom: none;
        }
        
        /* 深色模式样式 */
        [data-theme="dark"] body {
            background: linear-gradient(135deg, #1a1a1a, #2a2a2a);
        }
        
        [data-theme="dark"] .stat-card {
            background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
            border: 2px solid #404040;
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .details-section {
            background: linear-gradient(135deg, #2a2a2a, #1f1f1f);
            border: 2px solid #404040;
            color: var(--text-primary);
        }
        
        [data-theme="dark"] .file-list {
            background: #1a1a1a;
            border-color: #404040;
            color: #cccccc;
        }
        
        [data-theme="dark"] .file-item {
            border-color: #333;
        }
    </style>
</head>
<body data-theme="<?php echo $current_theme; ?>">

<div class="container">
    <a href="admin_dashboard.php" class="back-btn">← <?php echo Language::get('back_to_dashboard'); ?></a>
    
    <div class="header">
        <h1>🔍 <?php echo Language::get('filesystem_integrity_check'); ?></h1>
        <p><?php echo Language::get('filesystem_integrity_desc'); ?></p>
    </div>
    
    <!-- 统计信息 -->
    <div class="stats-grid">
        <div class="stat-card <?php echo $orphaned_files_count > 0 ? 'warning' : 'success'; ?>">
            <div class="stat-number"><?php echo $orphaned_files_count; ?></div>
            <div class="stat-label"><?php echo Language::get('orphaned_folder_file_records'); ?></div>
        </div>
        
        <div class="stat-card <?php echo $orphaned_records_count > 0 ? 'warning' : 'success'; ?>">
            <div class="stat-number"><?php echo $orphaned_records_count; ?></div>
            <div class="stat-label"><?php echo Language::get('orphaned_file_records'); ?></div>
        </div>
        
        <div class="stat-card info">
            <div class="stat-number"><?php echo $physical_files_count; ?></div>
            <div class="stat-label"><?php echo Language::get('total_physical_files'); ?></div>
        </div>
        
        <div class="stat-card info">
            <div class="stat-number"><?php echo $database_files_count; ?></div>
            <div class="stat-label"><?php echo Language::get('total_database_file_records'); ?></div>
        </div>
    </div>
    
    <!-- 操作按钮 -->
    <div class="actions">
        <button class="action-btn warning" onclick="confirmAction('cleanup_orphaned_files', '<?php echo addslashes(Language::get('cleanup_orphaned_records_btn')); ?>')">
            🧹 <?php echo Language::get('cleanup_orphaned_records_btn'); ?>
        </button>
        
        <button class="action-btn danger" onclick="confirmAction('cleanup_orphaned_records', '<?php echo addslashes(Language::get('cleanup_orphaned_files_btn')); ?>')">
            🗑️ <?php echo Language::get('cleanup_orphaned_files_btn'); ?>
        </button>
        
        <button class="action-btn success" onclick="confirmAction('cleanup_physical_files', '<?php echo addslashes(Language::get('cleanup_physical_files_btn')); ?>')">
            📁 <?php echo Language::get('cleanup_physical_files_btn'); ?>
        </button>
        
        <button class="action-btn" onclick="location.reload()">
            🔄 <?php echo Language::get('refresh_stats'); ?>
        </button>
    </div>
    
    <!-- 详细信息 -->
    <div class="details-section">
        <h3>📋 <?php echo Language::get('detailed_information'); ?></h3>
        
        <h4><?php echo Language::get('orphaned_folder_files_desc'); ?></h4>
        <div class="file-list">
            <?php
            $orphaned_files = $conn->query("
                SELECT ff.* FROM folder_files ff 
                LEFT JOIN files f ON ff.file_name = f.filename 
                WHERE f.id IS NULL
                LIMIT 20
            ");
            
            if ($orphaned_files->num_rows > 0) {
                while ($file = $orphaned_files->fetch_assoc()) {
                    echo "<div class='file-item'>📄 {$file['file_name']} (ID: {$file['id']})</div>";
                }
                if ($orphaned_files->num_rows >= 20) {
                    echo "<div class='file-item'>" . Language::get('more_records') . "</div>";
                }
            } else {
                echo "<div class='file-item'>✅ " . Language::get('no_orphaned_records') . "</div>";
            }
            ?>
        </div>
        
        <h4><?php echo Language::get('orphaned_files_records_desc'); ?></h4>
        <div class="file-list">
            <?php
            $orphaned_records = $conn->query("
                SELECT f.* FROM files f 
                LEFT JOIN folder_files ff ON f.filename = ff.file_name 
                WHERE ff.id IS NULL
                LIMIT 20
            ");
            
            if ($orphaned_records->num_rows > 0) {
                while ($file = $orphaned_records->fetch_assoc()) {
                    echo "<div class='file-item'>📄 {$file['filename']} (ID: {$file['id']})</div>";
                }
                if ($orphaned_records->num_rows >= 20) {
                    echo "<div class='file-item'>" . Language::get('more_records') . "</div>";
                }
            } else {
                echo "<div class='file-item'>✅ " . Language::get('no_orphaned_records') . "</div>";
            }
            ?>
        </div>
    </div>
    
    <!-- 操作表单 -->
    <form id="actionForm" method="post" style="display: none;">
        <input type="hidden" name="action" id="actionInput">
    </form>
</div>

<script>
function confirmAction(action, description) {
    const msg = '<?php echo addslashes(Language::get('confirm_action_irreversible')); ?>'.replace('%s', description);
    if (confirm(msg)) {
        document.getElementById('actionInput').value = action;
        document.getElementById('actionForm').submit();
    }
}

// 自动刷新页面以显示清理结果
<?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
setTimeout(() => {
    location.reload();
}, 3000);
<?php endif; ?>
</script>

<script src="theme_switcher.js"></script>

</body>
</html>
