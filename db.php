<?php
// 禁用错误输出
error_reporting(0);
ini_set('display_errors', 0);

$conn = new mysqli("localhost", "root", "", "drive");
if ($conn->connect_error) {
    // 不输出HTML，只记录错误日志
    error_log("数据库连接失败: " . $conn->connect_error);
    // 返回false而不是die，让调用者处理错误
    $conn = false;
}

// ===== 群组文件查询统一函数 =====

/**
 * 获取群组文件列表
 * @param int|null $group_id 群组ID，null表示所有群组
 * @param int|null $limit 限制数量
 * @param string $order_by 排序字段
 * @param string $order_dir 排序方向
 * @return mysqli_result|false
 */
function getGroupFiles($group_id = null, $limit = null, $order_by = 'uploaded_at', $order_dir = 'DESC') {
    global $conn;
    
    $sql = "SELECT id, filename as file_name, filepath as file_path, 
                   uploader as uploaded_by, uploaded_at, group_id,
                   file_size, is_public, user_id
            FROM files 
            WHERE group_id IS NOT NULL";
    
    if ($group_id) {
        $sql .= " AND group_id = " . intval($group_id);
    }
    
    $sql .= " ORDER BY $order_by $order_dir";
    
    if ($limit) {
        $sql .= " LIMIT " . intval($limit);
    }
    
    return $conn->query($sql);
}

/**
 * 获取群组文件数量
 * @param int|null $group_id 群组ID，null表示所有群组
 * @return int
 */
function getGroupFilesCount($group_id = null) {
    global $conn;
    
    $sql = "SELECT COUNT(*) as count FROM files WHERE group_id IS NOT NULL";
    if ($group_id) {
        $sql .= " AND group_id = " . intval($group_id);
    }
    
    $result = $conn->query($sql);
    return $result ? $result->fetch_assoc()['count'] : 0;
}

/**
 * 检查文件是否属于群组
 * @param int $file_id 文件ID
 * @param int $group_id 群组ID
 * @return bool
 */
function isFileInGroup($file_id, $group_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM files WHERE id = ? AND group_id = ?");
    $stmt->bind_param("ii", $file_id, $group_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result && $result->fetch_assoc()['count'] > 0;
}

/**
 * 获取群组文件统计信息
 * @return array
 */
function getGroupFilesStats() {
    global $conn;
    
    $stats = [];
    
    // 总群组文件数
    $result = $conn->query("SELECT COUNT(*) as count FROM files WHERE group_id IS NOT NULL");
    $stats['total'] = $result ? $result->fetch_assoc()['count'] : 0;
    
    // 按群组统计
    $result = $conn->query("
        SELECT group_id, COUNT(*) as count 
        FROM files 
        WHERE group_id IS NOT NULL 
        GROUP BY group_id
    ");
    
    $stats['by_group'] = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $stats['by_group'][$row['group_id']] = $row['count'];
        }
    }
    
    return $stats;
}
?>
