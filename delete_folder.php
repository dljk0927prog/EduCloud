<?php
session_start();
header('Content-Type: application/json');
include "db.php";

if (!isset($_SESSION['user'])) {
    echo json_encode(["success" => false, "message" => "未登录"]);
    exit();
}

$user = $_SESSION['user'];
$user_id = $user['id'];
$user_role = $user['role'];

// 只接受 POST 请求
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['folder_id'])) {
    echo json_encode(["success" => false, "message" => "无效请求"]);
    exit();
}

$folder_id = intval($_POST['folder_id']);
if ($folder_id <= 0) {
    echo json_encode(["success" => false, "message" => "无效的文件夹 ID"]);
    exit();
}

// 获取文件夹数据（包括文件夹名和创建者）
$stmt = $conn->prepare("SELECT id, folder_name, creator_id FROM folders WHERE id = ?");
$stmt->bind_param("i", $folder_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(["success" => false, "message" => "文件夹不存在"]);
    exit();
}

$folder = $result->fetch_assoc();
$folder_name = basename($folder['folder_name']); // 防止目录穿越
$folder_path = __DIR__ . "/uploads/" . $folder_name;

// 权限检查
if ($user_role !== 'admin' && $folder['creator_id'] != $user_id) {
    echo json_encode(["success" => false, "message" => "没有权限删除该文件夹"]);
    exit();
}

try {
    // 开始事务
    $conn->begin_transaction();
    
    // 1. 获取文件夹中的所有文件信息（包括files表中的记录）
    $get_files_stmt = $conn->prepare("
        SELECT ff.file_name, ff.file_path, f.id as file_id, f.filepath as main_file_path 
        FROM folder_files ff 
        LEFT JOIN files f ON ff.file_name = f.filename 
        WHERE ff.folder_id = ?
    ");
    $get_files_stmt->bind_param("i", $folder_id);
    $get_files_stmt->execute();
    $files_result = $get_files_stmt->get_result();
    
    $files_to_delete = [];
    while ($file_row = $files_result->fetch_assoc()) {
        $files_to_delete[] = $file_row;
    }
    
    // 2. 删除文件夹中的所有文件记录
    $del_files_stmt = $conn->prepare("DELETE FROM folder_files WHERE folder_id = ?");
    $del_files_stmt->bind_param("i", $folder_id);
    $del_files_stmt->execute();
    
    // 3. 删除files表中的相关文件记录
    foreach ($files_to_delete as $file) {
        if ($file['file_id']) {
            // 删除files表中的记录
            $del_main_file_stmt = $conn->prepare("DELETE FROM files WHERE id = ?");
            $del_main_file_stmt->bind_param("i", $file['file_id']);
            $del_main_file_stmt->execute();
            
            // 删除物理文件（如果存在）
            if ($file['main_file_path'] && file_exists($file['main_file_path'])) {
                @unlink($file['main_file_path']);
            }
        }
        
        // 删除folder_files中引用的物理文件（如果存在）
        if ($file['file_path'] && file_exists($file['file_path'])) {
            @unlink($file['file_path']);
        }
    }
    
    // 4. 删除文件夹记录
    $del_folder_stmt = $conn->prepare("DELETE FROM folders WHERE id = ?");
    $del_folder_stmt->bind_param("i", $folder_id);
    $del_folder_stmt->execute();
    
    // 5. 删除物理文件夹（如果存在）
    if (is_dir($folder_path)) {
        $files = glob($folder_path . '/*');
        foreach ($files as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        // 删除空文件夹
        if (is_dir($folder_path)) {
            @rmdir($folder_path);
        }
    }
    
    // 提交事务
    $conn->commit();
    
    echo json_encode([
        "success" => true, 
        "message" => "文件夹删除成功",
        "deleted_files_count" => count($files_to_delete)
    ]);
    
} catch (Exception $e) {
    // 回滚事务
    $conn->rollback();
    echo json_encode(["success" => false, "message" => "删除失败: " . $e->getMessage()]);
}
?>
