
<?php
// 启用错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// 检查用户登录状态
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

// 尝试连接数据库
$conn = null;
try {
    include "db.php";
    if (!$conn || $conn->connect_error) {
        throw new Exception("数据库连接失败");
    }
} catch (Exception $e) {
    die("数据库错误: " . $e->getMessage());
}

// 尝试加载语言文件
try {
    include_once "languages.php";
    if (!class_exists('Language')) {
        throw new Exception("语言类加载失败");
    }
} catch (Exception $e) {
    // 如果语言文件加载失败，使用默认文本
    $welcome_text = "群组申请管理";
    $back_text = "返回群组";
}

$user = $_SESSION['user'];
$user_id = $user['id'];
$group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;

if ($group_id <= 0) {
    die(Language::get('group_not_found'));
}

// 检查用户是否为群主或管理员
try {
    $check_stmt = $conn->prepare("SELECT is_admin FROM group_members WHERE group_id = ? AND user_id = ?");
    if (!$check_stmt) {
        throw new Exception("准备语句失败: " . $conn->error);
    }
    
    $check_stmt->bind_param("ii", $group_id, $user_id);
    $check_stmt->execute();
    $member_result = $check_stmt->get_result();

    if ($member_result->num_rows === 0) {
        die(Language::get('not_group_member'));
    }

    $member = $member_result->fetch_assoc();
    $is_admin = intval($member['is_admin']) === 1;

    // 检查是否为群主
    $owner_stmt = $conn->prepare("SELECT creator_id FROM `groups` WHERE id = ?");
    if (!$owner_stmt) {
        throw new Exception("准备语句失败: " . $conn->error);
    }
    
    $owner_stmt->bind_param("i", $group_id);
    $owner_stmt->execute();
    $owner_result = $owner_stmt->get_result()->fetch_assoc();
    $is_owner = ($owner_result && $owner_result['creator_id'] == $user_id);

    if (!$is_admin && !$is_owner) {
        die(Language::get('no_permission_manage_requests'));
    }
} catch (Exception $e) {
    die("权限检查失败: " . $e->getMessage());
}

// 处理审核操作
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = isset($_POST['request_id']) ? intval($_POST['request_id']) : 0;
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';
    
    if ($request_id > 0 && in_array($action, ['approve', 'reject'])) {
        if ($action === 'approve') {
            // 批准申请：将用户添加到群组
            $conn->begin_transaction();
            
            try {
                // 获取申请信息
                $req_stmt = $conn->prepare("SELECT user_id, guest_name, guest_email FROM group_requests WHERE id = ? AND status = 'pending'");
                $req_stmt->bind_param("i", $request_id);
                $req_stmt->execute();
                $req_result = $req_stmt->get_result();
                
                if ($req_result->num_rows === 0) {
                    throw new Exception("申请不存在或已处理");
                }
                
                $request = $req_result->fetch_assoc();
                $applicant_id = $request['user_id'];
                $guest_name = $request['guest_name'];
                $guest_email = $request['guest_email'];
                
                // 如果是访客申请，需要先创建用户账户
                if (empty($applicant_id) && !empty($guest_name)) {
                    // 检查用户名是否已存在
                    $check_user_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
                    $check_user_stmt->bind_param("s", $guest_name);
                    $check_user_stmt->execute();
                    $existing_user = $check_user_stmt->get_result()->fetch_assoc();
                    
                    if ($existing_user) {
                        // 用户名已存在，使用现有用户
                        $applicant_id = $existing_user['id'];
                        // 更新申请记录中的user_id
                        $update_user_id_stmt = $conn->prepare("UPDATE group_requests SET user_id = ? WHERE id = ?");
                        $update_user_id_stmt->bind_param("ii", $applicant_id, $request_id);
                        $update_user_id_stmt->execute();
                    } else {
                        // 为访客创建用户账户
                        $create_user_stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'user')");
                        $default_password = password_hash('guest123', PASSWORD_DEFAULT); // 默认密码
                        $create_user_stmt->bind_param("sss", $guest_name, $guest_email, $default_password);
                        
                        if ($create_user_stmt->execute()) {
                            $applicant_id = $conn->insert_id;
                            // 更新申请记录中的user_id
                            $update_user_id_stmt = $conn->prepare("UPDATE group_requests SET user_id = ? WHERE id = ?");
                            $update_user_id_stmt->bind_param("ii", $applicant_id, $request_id);
                            $update_user_id_stmt->execute();
                        } else {
                            throw new Exception("创建用户账户失败");
                        }
                    }
                }
                
                if (empty($applicant_id)) {
                    throw new Exception("无法确定申请人身份");
                }
                
                // 检查用户是否已经是群组成员
                $check_member_stmt = $conn->prepare("SELECT id FROM group_members WHERE group_id = ? AND user_id = ?");
                $check_member_stmt->bind_param("ii", $group_id, $applicant_id);
                $check_member_stmt->execute();
                $existing_member = $check_member_stmt->get_result()->fetch_assoc();
                
                if (!$existing_member) {
                    // 添加到群组成员
                    $insert_stmt = $conn->prepare("INSERT INTO group_members (group_id, user_id, is_admin, can_invite, can_edit_files) VALUES (?, ?, 0, 0, 0)");
                    $insert_stmt->bind_param("ii", $group_id, $applicant_id);
                    $insert_stmt->execute();
                }
                
                // 更新申请状态
                $update_stmt = $conn->prepare("UPDATE group_requests SET status = 'approved', response_time = NOW(), response_by = ?, message = ? WHERE id = ?");
                $update_stmt->bind_param("isi", $user_id, $message, $request_id);
                $update_stmt->execute();
                
                $conn->commit();
                $success_message = Language::get('request_approved_success');
                
            } catch (Exception $e) {
                $conn->rollback();
                $error_message = "操作失败：" . $e->getMessage();
            }
            
        } elseif ($action === 'reject') {
            // 拒绝申请
            $update_stmt = $conn->prepare("UPDATE group_requests SET status = 'rejected', response_time = NOW(), response_by = ?, message = ? WHERE id = ?");
            $update_stmt->bind_param("isi", $user_id, $message, $request_id);
            
            if ($update_stmt->execute()) {
                $success_message = Language::get('request_rejected_success');
            } else {
                $error_message = "拒绝申请失败";
            }
        }
    }
}

// 获取群组信息
try {
    $group_stmt = $conn->prepare("SELECT group_name FROM `groups` WHERE id = ?");
    if (!$group_stmt) {
        throw new Exception("准备语句失败: " . $conn->error);
    }
    
    $group_stmt->bind_param("i", $group_id);
    $group_stmt->execute();
    $group = $group_stmt->get_result()->fetch_assoc();
    
    if (!$group) {
        die(Language::get('group_not_found'));
    }
} catch (Exception $e) {
    die("获取群组信息失败: " . $e->getMessage());
}

// 获取待处理的申请
try {
    $requests_stmt = $conn->prepare("
        SELECT gr.*, 
               COALESCE(u.username, gr.guest_name) as applicant_name,
               CASE WHEN gr.user_id IS NOT NULL THEN 'user' ELSE 'guest' END as applicant_type,
               gr.request_time, gr.message as request_message
        FROM group_requests gr
        LEFT JOIN users u ON gr.user_id = u.id
        WHERE gr.group_id = ? AND gr.status = 'pending'
        ORDER BY gr.request_time ASC
    ");
    if (!$requests_stmt) {
        throw new Exception("准备语句失败: " . $conn->error);
    }
    
    $requests_stmt->bind_param("i", $group_id);
    $requests_stmt->execute();
    $requests = $requests_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $requests = [];
    $error_message = "获取申请列表失败: " . $e->getMessage();
}

// 获取已处理的申请
try {
    $processed_stmt = $conn->prepare("
        SELECT gr.*, 
               COALESCE(u.username, gr.guest_name) as applicant_name,
               CASE WHEN gr.user_id IS NOT NULL THEN 'user' ELSE 'guest' END as applicant_type,
               gr.request_time, gr.response_time, gr.message as response_message,
               r.username as responder_name
        FROM group_requests gr
        LEFT JOIN users u ON gr.user_id = u.id
        LEFT JOIN users r ON gr.response_by = r.id
        WHERE gr.group_id = ? AND gr.status != 'pending'
        ORDER BY gr.response_time DESC
        LIMIT 20
    ");
    if (!$processed_stmt) {
        throw new Exception("准备语句失败: " . $conn->error);
    }
    
    $processed_stmt->bind_param("i", $group_id);
    $processed_stmt->execute();
    $processed_requests = $processed_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $processed_requests = [];
    $error_message = "获取已处理申请失败: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="<?php echo (class_exists('Language') ? Language::getCurrentLang() : 'zh-CN'); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo Language::get('group_request_management'); ?> - <?= htmlspecialchars($group['group_name'] ?? Language::get('unknown_group')) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="theme.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--bg-gradient-primary);
            color: var(--text-primary);
            margin: 0;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .back-btn {
            background: var(--gradient-secondary);
            color: var(--button-text);
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
        }
        
        .section {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: var(--shadow-card);
            border: 1px solid var(--border-color);
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--text-primary);
        }
        
        .request-item {
            background: var(--gradient-card);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            border: 1px solid var(--border-color);
        }
        
        .request-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .applicant-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .applicant-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }
        
        .request-time {
            color: var(--text-secondary);
            font-size: 14px;
        }
        
        .request-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-approve {
            background: #4CAF50;
            color: white;
        }
        
        .btn-reject {
            background: #f44336;
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-approved {
            background: #e8f5e8;
            color: #2e7d32;
        }
        
        .status-rejected {
            background: #ffebee;
            color: #c62828;
        }
        
        .message-input {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            margin-top: 10px;
            resize: vertical;
        }
        
        .success-message {
            background: #e8f5e8;
            color: #2e7d32;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .error-message {
            background: #ffebee;
            color: #c62828;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><?php echo Language::get('group_request_management'); ?> - <?= htmlspecialchars($group['group_name']) ?></h1>
            <a href="group_view.php?group_id=<?= $group_id ?>" class="back-btn">← <?php echo Language::get('back_to_group'); ?></a>
        </div>
        
        <?php if (isset($success_message)): ?>
            <div class="success-message">✅ <?= htmlspecialchars($success_message) ?></div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="error-message">❌ <?= htmlspecialchars($error_message) ?></div>
        <?php endif; ?>
        
        <!-- 待处理的申请 -->
        <div class="section">
            <h2 class="section-title">📝 <?php echo Language::get('pending_requests_title'); ?> (<?= count($requests) ?>)</h2>
            
            <?php if (empty($requests)): ?>
                <p style="color: var(--text-secondary); text-align: center; padding: 20px;">
                    <?php echo Language::get('no_pending_requests'); ?>
                </p>
            <?php else: ?>
                <?php foreach ($requests as $request): ?>
                    <div class="request-item">
                        <div class="request-header">
                            <div class="applicant-info">
                                <div class="applicant-avatar">
                                    <?= mb_substr(htmlspecialchars($request['applicant_name']), 0, 1) ?>
                                </div>
                                <div>
                                    <div style="font-weight: 600;">
                                        <?= htmlspecialchars($request['applicant_name']) ?>
                                        <?php if ($request['applicant_type'] === 'guest'): ?>
                                            <span style="background: #ff9800; color: white; padding: 2px 6px; border-radius: 4px; font-size: 12px; margin-left: 8px;"><?php echo Language::get('guest_badge'); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="request-time">
                                        <?php echo Language::get('request_time_label'); ?>：<?= date('Y-m-d H:i:s', strtotime($request['request_time'])) ?>
                                    </div>
                                    <?php if ($request['applicant_type'] === 'guest' && !empty($request['guest_email'])): ?>
                                        <div class="request-time">
                                            <?php echo Language::get('email_label'); ?>：<?= htmlspecialchars($request['guest_email']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="request-actions">
                                <button class="btn btn-approve" onclick="approveRequest(<?= $request['id'] ?>)">
                                    <?php echo Language::get('accept'); ?>
                                </button>
                                <button class="btn btn-reject" onclick="rejectRequest(<?= $request['id'] ?>)">
                                    <?php echo Language::get('reject'); ?>
                                </button>
                            </div>
                        </div>
                        
                        <?php if (!empty($request['request_message'])): ?>
                            <div style="margin-top: 10px; padding: 10px; background: rgba(0,0,0,0.05); border-radius: 6px;">
                                <strong><?php echo Language::get('request_message_label'); ?>：</strong><?= htmlspecialchars($request['request_message']) ?>
                            </div>
                        <?php endif; ?>
                        
                        <textarea class="message-input" id="message_<?= $request['id'] ?>" 
                                  placeholder="<?php echo Language::get('response_message_placeholder'); ?>"></textarea>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- 已处理的申请 -->
        <div class="section">
            <h2 class="section-title">📋 <?php echo Language::get('processed_requests_title'); ?> (<?= count($processed_requests) ?>)</h2>
            
            <?php if (empty($processed_requests)): ?>
                <p style="color: var(--text-secondary); text-align: center; padding: 20px;">
                    <?php echo Language::get('no_processed_requests'); ?>
                </p>
            <?php else: ?>
                <?php foreach ($processed_requests as $request): ?>
                    <div class="request-item">
                        <div class="request-header">
                            <div class="applicant-info">
                                <div class="applicant-avatar">
                                    <?= mb_substr(htmlspecialchars($request['applicant_name']), 0, 1) ?>
                                </div>
                                <div>
                                    <div style="font-weight: 600;">
                                        <?= htmlspecialchars($request['applicant_name']) ?>
                                        <?php if ($request['applicant_type'] === 'guest'): ?>
                                            <span style="background: #ff9800; color: white; padding: 2px 6px; border-radius: 4px; font-size: 12px; margin-left: 8px;"><?php echo Language::get('guest_badge'); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="request-time">
                                        <?php echo Language::get('request_time_label'); ?>：<?= date('Y-m-d H:i:s', strtotime($request['request_time'])) ?>
                                    </div>
                                    <div class="request-time">
                                        <?php echo Language::get('response_time_label'); ?>：<?= date('Y-m-d H:i:s', strtotime($request['response_time'])) ?>
                                    </div>
                                    <?php if ($request['applicant_type'] === 'guest' && !empty($request['guest_email'])): ?>
                                        <div class="request-time">
                                            <?php echo Language::get('email_label'); ?>：<?= htmlspecialchars($request['guest_email']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div>
                                <span class="status-badge status-<?= $request['status'] ?>">
                                    <?= $request['status'] === 'approved' ? Language::get('status_approved') : Language::get('status_rejected') ?>
                                </span>
                            </div>
                        </div>
                        
                        <?php if (!empty($request['response_message'])): ?>
                            <div style="margin-top: 10px; padding: 10px; background: rgba(0,0,0,0.05); border-radius: 6px;">
                                <strong><?php echo Language::get('response_message_label'); ?>：</strong><?= htmlspecialchars($request['response_message']) ?>
                                <br><small><?php echo Language::get('responder_label'); ?>：<?= htmlspecialchars($request['responder_name']) ?></small>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function approveRequest(requestId) {
            const message = document.getElementById('message_' + requestId).value;
            submitRequest(requestId, 'approve', message);
        }
        
        function rejectRequest(requestId) {
            const message = document.getElementById('message_' + requestId).value;
            submitRequest(requestId, 'reject', message);
        }
        
        function submitRequest(requestId, action, message) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="request_id" value="${requestId}">
                <input type="hidden" name="action" value="${action}">
                <input type="hidden" name="message" value="${message}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    </script>
</body>
</html>

