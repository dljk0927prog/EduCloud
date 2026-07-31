<?php
session_start();
include 'db.php';

// 返回 JSON 并退出
function json_response($success, $message, $uploaded = []) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['success' => $success, 'message' => $message, 'uploaded' => $uploaded]);
    exit;
}

// 必须为 POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, '❌ 请求方式错误，必须 POST');
}

// 用户登录检测
if (!isset($_SESSION['user'])) {
    json_response(false, '❌ 未登录');
}
$user_id = $_SESSION['user']['id'];

// 参数校验
$group_id  = intval($_POST['group_id']  ?? 0);
$folder_id = intval($_POST['folder_id'] ?? 0);
if (!$group_id || !$folder_id) {
    json_response(false, '❌ 参数缺失');
}
if (!isset($_FILES['files'])) {
    json_response(false, '❌ 未选择文件');
}

$uploaded = [];
$upload_dir = __DIR__ . '/uploads/group_files/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

foreach ($_FILES['files']['error'] as $idx => $err) {
    if ($err !== UPLOAD_ERR_OK) continue;
    $origName = basename($_FILES['files']['name'][$idx]);
    $tmpPath  = $_FILES['files']['tmp_name'][$idx];
    $saveName = uniqid('file_') . '_' . $origName;
    $fullPath = $upload_dir . $saveName;
    if (move_uploaded_file($tmpPath, $fullPath)) {
        // 写入数据库
        $stmt = $conn->prepare("
            INSERT INTO files (filename, filepath, group_id, folder_id, uploader_id, uploaded_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $relPath = 'uploads/group_files/' . $saveName; // 用于前端访问的相对路径
        $stmt->bind_param("ssiii", $origName, $relPath, $group_id, $folder_id, $user_id);
        if ($stmt->execute()) {
            $insertId = $stmt->insert_id;
            $uploaded[] = [
                'id'       => $insertId,
                'filename' => $origName,
                'filepath' => $relPath
            ];
        }
        $stmt->close();
    }
}

if (empty($uploaded)) {
    json_response(false, '⚠️ 没有文件被上传');
}

json_response(true, '✅ 文件上传成功', $uploaded);
