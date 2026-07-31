<?php
session_start();
include "db.php";
include_once "languages.php";

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$user = $_SESSION['user'];
$user_id = $user['id'];

$group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
$folder_name = isset($_GET['folder_name']) ? trim($_GET['folder_name']) : '';

if ($group_id <= 0 || $folder_name === '') {
    die("非法访问");
}

// 检查权限：只有群主或文件夹主人可以设置权限
$isGroupOwner = false;
$isFolderOwner = false;

// 检查是否为群主
$ownerCheck = $conn->prepare("SELECT creator_id FROM `groups` WHERE id = ?");
$ownerCheck->bind_param("i", $group_id);
$ownerCheck->execute();
$ownerResult = $ownerCheck->get_result()->fetch_assoc();
if ($ownerResult && $ownerResult['creator_id'] == $user_id) {
    $isGroupOwner = true;
}

// 检查是否为文件夹主人（这里假设文件夹主人是群主，可以根据实际需求修改）
$folderCheck = $conn->prepare("SELECT creator_id FROM group_folders WHERE group_id = ? AND name = ?");
$folderCheck->bind_param("is", $group_id, $folder_name);
$folderCheck->execute();
$folderResult = $folderCheck->get_result()->fetch_assoc();

if (!$isGroupOwner) {
    die("只有群主可以设置文件夹权限");
}

// 处理权限设置
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $guest_visible = isset($_POST['guest_visible']) ? intval($_POST['guest_visible']) : 0;
    
    $updateStmt = $conn->prepare("UPDATE group_folders SET guest_visible = ? WHERE group_id = ? AND name = ?");
    $updateStmt->bind_param("iis", $guest_visible, $group_id, $folder_name);
    
    if ($updateStmt->execute()) {
        $success_message = "权限设置成功！";
    } else {
        $error_message = "权限设置失败：" . $conn->error;
    }
}

// 获取当前权限设置
$currentPermission = $conn->prepare("SELECT guest_visible FROM group_folders WHERE group_id = ? AND name = ?");
$currentPermission->bind_param("is", $group_id, $folder_name);
$currentPermission->execute();
$permissionResult = $currentPermission->get_result()->fetch_assoc();
$current_guest_visible = $permissionResult ? $permissionResult['guest_visible'] : 0;
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>设置文件夹访客权限</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            text-align: center;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #555;
        }
        .radio-group {
            display: flex;
            gap: 20px;
        }
        .radio-option {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn {
            background: #007bff;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-right: 10px;
        }
        .btn:hover {
            background: #0056b3;
        }
        .btn-secondary {
            background: #6c757d;
        }
        .btn-secondary:hover {
            background: #545b62;
        }
        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 设置文件夹访客权限</h1>
        
        <div class="info">
            <strong>文件夹信息：</strong><br>
            群组ID: <?= $group_id ?><br>
            文件夹名称: <?= htmlspecialchars($folder_name) ?>
        </div>
        
        <?php if (isset($success_message)): ?>
            <div class="message success">✅ <?= $success_message ?></div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="message error">❌ <?= $error_message ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>访客查看权限：</label>
                <div class="radio-group">
                    <div class="radio-option">
                        <input type="radio" id="guest_visible_1" name="guest_visible" value="1" <?= $current_guest_visible == 1 ? 'checked' : '' ?>>
                        <label for="guest_visible_1">允许访客查看</label>
                    </div>
                    <div class="radio-option">
                        <input type="radio" id="guest_visible_0" name="guest_visible" value="0" <?= $current_guest_visible == 0 ? 'checked' : '' ?>>
                        <label for="guest_visible_0">仅群组成员可查看</label>
                    </div>
                </div>
            </div>
            
            <div class="form-group">
                <button type="submit" class="btn">💾 保存设置</button>
                <a href="group_folder_view.php?group_id=<?= $group_id ?>&folder_name=<?= urlencode($folder_name) ?>" class="btn btn-secondary">← 返回文件夹</a>
            </div>
        </form>
        
        <div class="info">
            <strong>说明：</strong><br>
            • <strong>允许访客查看</strong>：非群组成员可以浏览文件夹内容，但不能上传、删除或修改文件<br>
            • <strong>仅群组成员可查看</strong>：只有群组成员才能访问文件夹
        </div>
    </div>
</body>
</html>
