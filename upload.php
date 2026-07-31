<?php
session_start();
include 'db.php';
include_once 'languages.php';

// 获取当前主题设置
$current_theme = "light"; // 默认主题
$res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'theme_mode'");
if ($res && $row = $res->fetch_assoc()) {
    $current_theme = $row['setting_value'];
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES['files']['name'][0])) {
    $user_id      = $_SESSION['user']['id'];
    $uploaderName = $_SESSION['user']['username'];
    $upload_dir   = "uploads/" . $uploaderName . "/";

    // 创建上传目录（如不存在）
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0777, true) && !is_dir($upload_dir)) {
            die("❌ " . Language::get('upload_directory_creation_failed') . "：{$upload_dir}");
        }
    }

    // 获取上传类型
    $upload_type = $_POST['upload_type'] ?? 'normal';
    $group_id = null;

    // 如果是群组上传，取第一个群组 ID
    if ($upload_type === 'group' && isset($_POST['group_ids']) && is_array($_POST['group_ids'])) {
        foreach ($_POST['group_ids'] as $gid_raw) {
            $gid = (int) $gid_raw;
            if ($gid > 0) {
                $group_id = $gid;
                break;
            }
        }
    }

    $file_count     = count($_FILES['files']['name']);
    $upload_success = 0;
    $errors         = [];

    for ($i = 0; $i < $file_count; $i++) {
        if ($_FILES['files']['error'][$i] === UPLOAD_ERR_OK) {
            $originalName = basename($_FILES['files']['name'][$i]);
            $newFilename  = time() . "_" . uniqid() . "_" . $originalName;
            $filepath     = $upload_dir . $newFilename;

            if (move_uploaded_file($_FILES['files']['tmp_name'][$i], $filepath)) {
                // 插入 files 表（带 group_id 字段）
                $stmt = $conn->prepare("
                    INSERT INTO files (filename, filepath, uploader, uploader_name, group_id, uploaded_at)
                    VALUES (?, ?, ?, ?, ?, NOW())
                ");

                if (!$stmt) {
                    $errors[] = "❌ " . Language::get('database_prepare_failed') . "：" . $conn->error;
                    continue;
                }

                $stmt->bind_param("ssisi", $originalName, $filepath, $user_id, $uploaderName, $group_id);
                if ($stmt->execute()) {
                    $upload_success++;
                } else {
                    $errors[] = "❌ " . Language::get('database_execution_failed') . "：" . $stmt->error;
                }

                $stmt->close();
            } else {
                $errors[] = "❌ " . Language::get('file_save_failed') . "：{$originalName}";
            }
        } else {
            $errors[] = "❌ " . Language::get('upload_failed') . "（索引 {$i}）：错误码 " . $_FILES['files']['error'][$i];
        }
    }

    if ($upload_success > 0) {
        $msg = Language::get('files_uploaded_successfully') . " {$upload_success} " . Language::get('files');
        // 根据角色设置正确的仪表板链接
        switch ($_SESSION['user']['role']) {
            case 'admin':
                $target = 'admin_dashboard.php';
                break;
            case 'teacher':
                $target = 'teacher_dashboard.php';
                break;
            case 'principal':
                $target = 'principal_dashboard.php';
                break;
            default:
                $target = 'dashboard.php';
                break;
        }
        header("Location: {$target}?msg=" . urlencode($msg));
        exit();
    } else {
        $error = "❌ " . Language::get('all_files_upload_failed') . "：" . implode("; ", $errors);
    }
} else {
    $error = "❌ " . Language::get('invalid_request_or_no_file');
}

// 输出错误信息
// 根据角色设置正确的仪表板链接
switch ($_SESSION['user']['role']) {
    case 'admin':
        $back = 'admin_dashboard.php';
        break;
    case 'teacher':
        $back = 'teacher_dashboard.php';
        break;
    case 'principal':
        $back = 'principal_dashboard.php';
        break;
    default:
        $back = 'dashboard.php';
        break;
}
?>
<!DOCTYPE html>
<html lang="<?php echo Language::getCurrentLang(); ?>">
<head>
    <meta charset="UTF-8">
    <title><?php echo Language::get('upload_result'); ?> - <?php echo Language::get('cloud_system'); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet">
    <link href="theme.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            padding: 20px;
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        
        .result-container {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 8px 25px var(--shadow-color);
            max-width: 600px;
            width: 100%;
            text-align: center;
        }
        
        .error-message {
            color: var(--danger-color);
            background: var(--bg-gradient-danger);
            border: 1px solid var(--danger-color);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .back-link {
            color: var(--link-color);
            text-decoration: none;
            font-weight: 500;
            padding: 10px 20px;
            border: 1px solid var(--link-color);
            border-radius: 6px;
            transition: all 0.3s ease;
        }
        
        .back-link:hover {
            background: var(--link-color);
            color: var(--button-text);
        }
    </style>
</head>
<body data-theme="<?php echo $current_theme; ?>">
    <div class="result-container">
        <h2><?php echo Language::get('upload_result'); ?></h2>
        
        <?php if (isset($error)): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <p><a href="<?php echo $back; ?>" class="back-link">« <?php echo Language::get('back'); ?></a></p>
    </div>
    
    <!-- 引入主题切换器 -->
    <script src="theme_switcher.js"></script>
</body>
</html>
