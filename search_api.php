<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include_once 'db.php';

// 检查用户是否已登录
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user']['id'];
$user_role = $_SESSION['user']['role'];

// 设置响应头
header('Content-Type: application/json');

// 处理GET请求
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $query = trim($_GET['q'] ?? '');
    $type = $_GET['type'] ?? 'all'; // all, files, groups, users, folders
    $limit = intval($_GET['limit'] ?? 20);
    
    if (empty($query)) {
        echo json_encode(['results' => []]);
        exit();
    }
    
    $results = [];
    $search_pattern = "%{$query}%";
    
    try {
        // 搜索文件
        if ($type === 'all' || $type === 'files') {
            $file_results = searchFiles($conn, $user_id, $user_role, $search_pattern, $limit);
            $results = array_merge($results, $file_results);
        }
        
        // 搜索群组
        if ($type === 'all' || $type === 'groups') {
            $group_results = searchGroups($conn, $user_id, $user_role, $search_pattern, $limit);
            $results = array_merge($results, $group_results);
        }
        
        // 搜索用户（仅管理员）
        if (($type === 'all' || $type === 'users') && $user_role === 'admin') {
            $user_results = searchUsers($conn, $search_pattern, $limit);
            $results = array_merge($results, $user_results);
        }
        
        // 搜索文件夹
        if ($type === 'all' || $type === 'folders') {
            $folder_results = searchFolders($conn, $user_id, $user_role, $search_pattern, $limit);
            $results = array_merge($results, $folder_results);
        }
        
        // 按相关性排序（简单的评分系统）
        usort($results, function($a, $b) use ($query) {
            $scoreA = calculateRelevanceScore($a['title'], $query);
            $scoreB = calculateRelevanceScore($b['title'], $query);
            return $scoreB - $scoreA;
        });
        
        // 限制结果数量
        $results = array_slice($results, 0, $limit);
        
        echo json_encode(['results' => $results]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Search failed: ' . $e->getMessage()]);
    }
    
    exit();
}

// 其他HTTP方法
http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);

/**
 * 搜索文件
 */
function searchFiles($conn, $user_id, $user_role, $search_pattern, $limit) {
    $results = [];
    
    if ($user_role === 'admin') {
        // 管理员可以搜索所有文件
        $stmt = $conn->prepare("
            SELECT f.id, f.filename, f.filepath, f.upload_time, u.username as uploader_name,
                   'file' as type, f.filename as title, f.filepath as url
            FROM files f
            JOIN users u ON f.uploader = u.id
            WHERE f.filename LIKE ?
            ORDER BY f.upload_time DESC
            LIMIT ?
        ");
        $stmt->bind_param("si", $search_pattern, $limit);
    } else {
        // 普通用户只能搜索自己的文件和群组文件
        $stmt = $conn->prepare("
            SELECT DISTINCT f.id, f.filename, f.filepath, f.upload_time, u.username as uploader_name,
                   'file' as type, f.filename as title, f.filepath as url
            FROM files f
            JOIN users u ON f.uploader = u.id
            LEFT JOIN group_members gm ON f.group_id = gm.group_id
            WHERE f.filename LIKE ? AND (
                f.uploader = ? OR 
                (f.group_id IS NOT NULL AND gm.user_id = ?)
            )
            ORDER BY f.upload_time DESC
            LIMIT ?
        ");
        $stmt->bind_param("siii", $search_pattern, $user_id, $user_id, $limit);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $results[] = [
            'id' => $row['id'],
            'type' => 'file',
            'title' => $row['filename'],
            'description' => "文件 • 上传者: {$row['uploader_name']} • " . date('Y-m-d', strtotime($row['upload_time'])),
            'url' => $row['filepath'],
            'icon' => '📁',
            'action_url' => "view_files.php?search=" . urlencode(basename($row['filename'], '.' . pathinfo($row['filename'], PATHINFO_EXTENSION)))
        ];
    }
    
    return $results;
}

/**
 * 搜索群组
 */
function searchGroups($conn, $user_id, $user_role, $search_pattern, $limit) {
    $results = [];
    
    if ($user_role === 'admin') {
        // 管理员可以搜索所有群组
        $stmt = $conn->prepare("
            SELECT g.id, g.group_name, g.created_at, u.username as creator_name,
                   COUNT(gm.user_id) as member_count
            FROM `groups` g
            JOIN users u ON g.creator_id = u.id
            LEFT JOIN group_members gm ON g.id = gm.group_id
            WHERE g.group_name LIKE ?
            GROUP BY g.id
            ORDER BY g.created_at DESC
            LIMIT ?
        ");
        $stmt->bind_param("si", $search_pattern, $limit);
    } else {
        // 普通用户只能搜索自己参与的群组
        $stmt = $conn->prepare("
            SELECT g.id, g.group_name, g.created_at, u.username as creator_name,
                   COUNT(gm2.user_id) as member_count
            FROM `groups` g
            JOIN users u ON g.creator_id = u.id
            JOIN group_members gm ON g.id = gm.group_id
            LEFT JOIN group_members gm2 ON g.id = gm2.group_id
            WHERE g.group_name LIKE ? AND gm.user_id = ?
            GROUP BY g.id
            ORDER BY g.created_at DESC
            LIMIT ?
        ");
        $stmt->bind_param("sii", $search_pattern, $user_id, $limit);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $results[] = [
            'id' => $row['id'],
            'type' => 'group',
            'title' => $row['group_name'],
            'description' => "群组 • 创建者: {$row['creator_name']} • {$row['member_count']} 成员",
            'url' => "group_view.php?group_id={$row['id']}",
            'icon' => '👥',
            'action_url' => "group_view.php?group_id={$row['id']}"
        ];
    }
    
    return $results;
}

/**
 * 搜索用户（仅管理员）
 */
function searchUsers($conn, $search_pattern, $limit) {
    $results = [];
    
    $stmt = $conn->prepare("
        SELECT id, username, email, role, created_at
        FROM users
        WHERE username LIKE ? OR email LIKE ?
        ORDER BY username ASC
        LIMIT ?
    ");
    $stmt->bind_param("ssi", $search_pattern, $search_pattern, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $role_text = $row['role'] === 'admin' ? '管理员' : '用户';
        $results[] = [
            'id' => $row['id'],
            'type' => 'user',
            'title' => $row['username'],
            'description' => "用户 • {$role_text} • " . ($row['email'] ?: '未设置邮箱'),
            'url' => "#",
            'icon' => $row['role'] === 'admin' ? '👑' : '👤',
            'action_url' => "all_users.php?search=" . urlencode($row['username'])
        ];
    }
    
    return $results;
}

/**
 * 搜索文件夹
 */
function searchFolders($conn, $user_id, $user_role, $search_pattern, $limit) {
    $results = [];
    
    if ($user_role === 'admin') {
        // 管理员可以搜索所有文件夹
        $stmt = $conn->prepare("
            SELECT f.id, f.folder_name, f.created_at, u.username as creator_name
            FROM folders f
            JOIN users u ON f.creator_id = u.id
            WHERE f.folder_name LIKE ?
            ORDER BY f.created_at DESC
            LIMIT ?
        ");
        $stmt->bind_param("si", $search_pattern, $limit);
    } else {
        // 普通用户只能搜索自己的文件夹
        $stmt = $conn->prepare("
            SELECT f.id, f.folder_name, f.created_at, u.username as creator_name
            FROM folders f
            JOIN users u ON f.creator_id = u.id
            WHERE f.folder_name LIKE ? AND f.creator_id = ?
            ORDER BY f.created_at DESC
            LIMIT ?
        ");
        $stmt->bind_param("sii", $search_pattern, $user_id, $limit);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $results[] = [
            'id' => $row['id'],
            'type' => 'folder',
            'title' => $row['folder_name'],
            'description' => "文件夹 • 创建者: {$row['creator_name']} • " . date('Y-m-d', strtotime($row['created_at'])),
            'url' => "folder_view.php?folder_id={$row['id']}",
            'icon' => '📂',
            'action_url' => "folder_view.php?folder_id={$row['id']}"
        ];
    }
    
    return $results;
}

/**
 * 计算相关性评分
 */
function calculateRelevanceScore($title, $query) {
    $title_lower = strtolower($title);
    $query_lower = strtolower($query);
    
    $score = 0;
    
    // 完全匹配得分最高
    if ($title_lower === $query_lower) {
        $score += 100;
    }
    
    // 开头匹配得分较高
    if (strpos($title_lower, $query_lower) === 0) {
        $score += 50;
    }
    
    // 包含匹配得分中等
    if (strpos($title_lower, $query_lower) !== false) {
        $score += 25;
    }
    
    // 根据匹配长度调整得分
    $score += (strlen($query) / strlen($title)) * 10;
    
    return $score;
}
?>
