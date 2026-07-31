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

$user_id = $_SESSION['user']['id'];
$username = $_SESSION['user']['username'];
$role = $_SESSION['user']['role'];

// 发送共享请求逻辑
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['receiver_id'])) {
    $receiver_id = intval($_POST['receiver_id']);

    $stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->bind_param("i", $receiver_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $receiver = $res->fetch_assoc();
    if ($receiver && ($receiver['role'] === 'admin' || $receiver['role'] === 'principal')) {
        $role_name = $receiver['role'] === 'admin' ? '管理员' : '校长';
        echo "❌ 不能与{$role_name}共享文件<br><a href='share.php'>" . Language::get('back') . "</a>";
        exit();
    }

    $check = $conn->prepare("SELECT * FROM share_requests WHERE sender_id = ? AND receiver_id = ?");
    $check->bind_param("ii", $user_id, $receiver_id);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        echo "⚠️ " . Language::get('share_request_already_sent') . "<br><a href='share.php'>" . Language::get('back') . "</a>";
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO share_requests (sender_id, receiver_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $user_id, $receiver_id);
    if ($stmt->execute()) {
        echo "✅ " . Language::get('share_request_sent_successfully') . "<br><a href='share.php'>" . Language::get('back') . "</a>";
        exit();
    } else {
        echo "❌ " . Language::get('share_request_failed') . "：" . $stmt->error;
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo Language::getCurrentLang(); ?>">
<head>
    <meta charset="UTF-8">
    <title><?php echo Language::get('share_request'); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="theme.css" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --danger-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            --warning-gradient: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
            --card-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
            --card-border: 1px solid rgba(255, 255, 255, 0.18);
            --glass-bg: rgba(255, 255, 255, 0.25);
            --glass-border: 1px solid rgba(255, 255, 255, 0.18);
        }

        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            background: var(--bg-gradient-primary);
            color: var(--text-primary);
            transition: all 0.3s ease;
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(120, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(120, 219, 255, 0.3) 0%, transparent 50%);
            z-index: -1;
            animation: float 20s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            33% { transform: translateY(-20px) rotate(1deg); }
            66% { transform: translateY(20px) rotate(-1deg); }
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 0;
            margin-bottom: 40px;
            position: relative;
        }

        .header-left, .header-right {
            position: relative;
            z-index: 10;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn:hover { 
            transform: translateY(-2px) scale(1.02);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .btn:active {
            transform: translateY(0) scale(0.98);
        }

        .btn-primary {
            background: var(--primary-gradient);
            color: white;
        }

        .btn-accept {
            background: var(--success-gradient);
            color: white;
        }

        .btn-reject {
            background: var(--danger-gradient);
            color: white;
        }

        .btn-disconnect {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 400;
        }

        .page-title {
            text-align: center;
            font-size: 2.5rem;
            font-weight: 700;
            margin: 40px 0;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .section-title {
            font-size: 1.8rem;
            font-weight: 600;
            margin: 30px 0 20px 0;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .card {
            background: var(--glass-bg);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-radius: 24px;
            box-shadow: var(--card-shadow);
            padding: 30px;
            margin-bottom: 30px;
            border: var(--glass-border);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .card:hover::before {
            transform: scaleX(1);
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 16px 40px rgba(31, 38, 135, 0.4);
        }

        .user-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            margin: 15px 0;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .user-item:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateX(5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .username {
            font-size: 16px;
            font-weight: 500;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .status {
            font-weight: 600;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status.accepted { 
            background: var(--success-gradient);
            color: white;
            box-shadow: 0 4px 15px rgba(79, 172, 254, 0.4);
        }
        
        .status.rejected { 
            background: var(--danger-gradient);
            color: white;
            box-shadow: 0 4px 15px rgba(250, 112, 154, 0.4);
        }
        
        .status.pending { 
            background: var(--warning-gradient);
            color: #8B4513;
            box-shadow: 0 4px 15px rgba(255, 236, 210, 0.4);
        }

        .request-item {
            background: rgba(255, 255, 255, 0.08);
            padding: 20px;
            margin: 15px 0;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .request-item:hover {
            background: rgba(255, 255, 255, 0.12);
            transform: translateX(5px);
        }

        .request-info {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0; 
            top: 0;
            width: 100%; 
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(8px);
            padding-top: 60px;
            animation: fadeIn 0.3s ease-out;
        }

        .modal-content {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            margin: auto;
            padding: 30px;
            border-radius: 24px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            border: var(--glass-border);
            position: relative;
            animation: slideUp 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .close {
            position: absolute;
            top: 20px;
            right: 25px;
            font-size: 28px;
            cursor: pointer;
            color: var(--text-primary);
            transition: all 0.3s ease;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }

        .close:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: rotate(90deg);
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideUp {
            from { 
                transform: translateY(50px) scale(0.9);
                opacity: 0;
            }
            to { 
                transform: translateY(0) scale(1);
                opacity: 1;
            }
        }

        .shared-item {
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
        }

        .shared-item:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateX(5px);
        }

        .fade-out {
            animation: fadeOut 0.5s forwards;
        }

        @keyframes fadeOut {
            to {
                opacity: 0;
                transform: scale(0.8) translateY(-20px);
                height: 0;
                margin: 0;
                padding: 0;
            }
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-secondary);
            font-style: italic;
        }

        .empty-state::before {
            content: '✨';
            font-size: 3rem;
            display: block;
            margin-bottom: 20px;
            opacity: 0.7;
        }

        /* 深色模式样式增强 */
        [data-theme="dark"] body {
            background: linear-gradient(135deg, #0f0f23 0%, #1a1a2e 50%, #16213e 100%);
        }
        
        [data-theme="dark"] .card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.5);
        }
        
        [data-theme="dark"] .modal-content {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        [data-theme="dark"] .user-item,
        [data-theme="dark"] .request-item,
        [data-theme="dark"] .shared-item {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        [data-theme="dark"] .user-item:hover,
        [data-theme="dark"] .request-item:hover,
        [data-theme="dark"] .shared-item:hover {
            background: rgba(255, 255, 255, 0.08);
        }

        /* 响应式设计 */
        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }
            
            .header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .page-title {
                font-size: 2rem;
                margin: 30px 0;
            }
            
            .section-title {
                font-size: 1.5rem;
            }
            
            .card {
                padding: 20px;
            }
            
            .user-item,
            .request-item {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .modal-content {
                width: 95%;
                padding: 20px;
            }
        }

        /* 加载动画 */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body data-theme="<?php echo $current_theme; ?>">

<div class="container">
    <div class="header">
        <div class="header-left">
            <a href="dashboard.php" class="btn btn-primary">
                <span>⬅</span>
                <span><?php echo Language::get('back_to_dashboard'); ?></span>
            </a>
        </div>
        <div class="header-right">
            <button class="btn btn-primary" onclick="openModal()">
                <span>👥</span>
                <span><?php echo Language::get('currently_sharing'); ?></span>
            </button>
        </div>
    </div>

    <!-- 当前共享弹窗 -->
    <div id="sharedModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h3 class="section-title"><?php echo Language::get('current_sharing'); ?></h3>
            <div id="sharedList">
                <?php
                $stmt = $conn->prepare("
                    SELECT sr.id, u.username
                    FROM share_requests sr
                    JOIN users u ON (u.id = IF(sr.sender_id = ?, sr.receiver_id, sr.sender_id))
                    WHERE (sr.sender_id = ? OR sr.receiver_id = ?) AND sr.status = 'accepted' AND u.role NOT IN ('admin', 'principal')
                ");
                $stmt->bind_param("iii", $user_id, $user_id, $user_id);
                $stmt->execute();
                $res = $stmt->get_result();
                if ($res->num_rows === 0) {
                    echo "<div class='empty-state'>" . Language::get('no_users_sharing') . "</div>";
                }
                while ($row = $res->fetch_assoc()) {
                    $safeUsername = htmlspecialchars($row['username']);
                    echo "<div class='shared-item' id='shared-item-{$row['id']}'>";
                    echo "<span class='username'>👤 {$safeUsername}</span>";
                    echo "<button class='btn-disconnect' onclick='breakShare({$row['id']})'>" . Language::get('disconnect') . "</button>";
                    echo "</div>";
                }
                ?>
            </div>
        </div>
    </div>

    <h1 class="page-title">📤 <?php echo Language::get('send_share_request'); ?></h1>
    
    <div class="card">
        <h2 class="section-title">👥 <?php echo Language::get('available_users'); ?></h2>
        <?php
        // 1. 获取所有已有共享记录（不管状态）
        $blocked_ids = [];

        $blockedStmt = $conn->prepare("
            SELECT sender_id, receiver_id 
            FROM share_requests 
            WHERE sender_id = ? OR receiver_id = ?
        ");
        $blockedStmt->bind_param("ii", $user_id, $user_id);
        $blockedStmt->execute();
        $blockedResult = $blockedStmt->get_result();

        while ($row = $blockedResult->fetch_assoc()) {
            $other_id = ($row['sender_id'] == $user_id) ? $row['receiver_id'] : $row['sender_id'];
            $blocked_ids[] = $other_id;
        }

        // 2. 查询所有非管理员、非校长、非当前用户
        $stmt = $conn->prepare("SELECT id, username FROM users WHERE id != ? AND role NOT IN ('admin', 'principal')");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $res = $stmt->get_result();

        $has_requestable = false;

        while ($row = $res->fetch_assoc()) {
            $target_id = $row['id'];
            if (in_array($target_id, $blocked_ids)) continue; // 跳过已有共享关系的用户

            $has_requestable = true;
            echo "<div class='user-item'>";
            echo "<span class='username'>👤 " . htmlspecialchars($row['username']) . "</span>";
            echo "<form method='POST' style='margin:0'>";
            echo "<input type='hidden' name='receiver_id' value='{$target_id}'>";
            echo "<button type='submit' class='btn btn-primary'>" . Language::get('send_share_request') . "</button>";
            echo "</form>";
            echo "</div>";
        }

        if (!$has_requestable) {
            echo "<div class='empty-state'>✅ " . Language::get('all_users_shared') . "</div>";
        }
        ?>
    </div>

    <h2 class="section-title">📩 <?php echo Language::get('my_sent_requests'); ?></h2>
    <div class="card">
        <?php
        $stmt = $conn->prepare("SELECT sr.*, u.username AS receiver_name FROM share_requests sr JOIN users u ON sr.receiver_id = u.id WHERE sr.sender_id = ? AND u.role NOT IN ('admin', 'principal')");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows === 0) {
            echo "<div class='empty-state'>" . Language::get('no_requests') . "</div>";
        }
        while ($row = $res->fetch_assoc()) {
            echo "<div class='request-item'>";
            echo "<div class='request-info'>";
            echo "<span>📤 " . Language::get('sent_to') . " " . htmlspecialchars($row['receiver_name']) . "</span>";
            echo "</div>";
            echo "<span class='status " . htmlspecialchars($row['status']) . "'>" . htmlspecialchars($row['status']) . "</span>";
            echo "</div>";
        }
        ?>
    </div>

    <h2 class="section-title">📨 <?php echo Language::get('received_requests'); ?></h2>
    <div class="card">
        <?php
        $stmt = $conn->prepare("SELECT sr.*, u.username AS sender_name FROM share_requests sr JOIN users u ON sr.sender_id = u.id WHERE sr.receiver_id = ? AND u.role NOT IN ('admin', 'principal')");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows === 0) {
            echo "<div class='empty-state'>" . Language::get('no_received_requests') . "</div>";
        }
        while ($row = $res->fetch_assoc()) {
            echo "<div class='request-item'>";
            echo "<div class='request-info'>";
            echo "<span>📥 " . Language::get('from') . " " . htmlspecialchars($row['sender_name']) . "</span>";
            echo "</div>";
            if ($row['status'] == 'pending') {
                echo "<div style='display:flex; gap:10px;'>";
                echo "<button class='btn btn-accept' onclick='acceptShare({$row['id']})'>✅ " . Language::get('accept') . "</button>";
                echo "<a class='btn btn-reject' href='accept.share.php?action=reject&request_id={$row['id']}'>❌ " . Language::get('reject') . "</a>";
                echo "</div>";
            } elseif ($row['status'] == 'accepted') {
                echo "<span class='status accepted'>✅ " . Language::get('accepted') . "</span>";
            } elseif ($row['status'] == 'rejected') {
                echo "<span class='status rejected'>❌ " . Language::get('rejected') . "</span>";
            }
            echo "</div>";
        }
        ?>
    </div>
</div>

<script>
function openModal() {
    document.getElementById("sharedModal").style.display = "block";
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    document.getElementById("sharedModal").style.display = "none";
    document.body.style.overflow = 'auto';
}

// 点击模态框外部关闭
window.onclick = function(event) {
    const modal = document.getElementById("sharedModal");
    if (event.target == modal) {
        closeModal();
    }
}

function acceptShare(id) {
    if (!confirm("<?php echo Language::get('confirm_accept_share'); ?>")) return;
    
    const button = event.target;
    const originalText = button.innerHTML;
    button.innerHTML = '<span class="loading"></span>';
    button.disabled = true;
    
    fetch('accept_share_ajax.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'request_id=' + id
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            // 显示成功动画
            button.innerHTML = '✅ 成功';
            button.style.background = 'var(--success-gradient)';
            setTimeout(() => {
                location.reload();
            }, 1000);
        } else {
            button.innerHTML = originalText;
            button.disabled = false;
            alert("❌ <?php echo Language::get('accept_failed'); ?>" + data.message);
        }
    })
    .catch(error => {
        button.innerHTML = originalText;
        button.disabled = false;
        alert("❌ 网络错误，请重试");
    });
}

function breakShare(id) {
    if (!confirm("<?php echo Language::get('confirm_disconnect_share'); ?>")) return;
    
    const item = document.getElementById("shared-item-" + id);
    item.classList.add("fade-out");
    
    setTimeout(() => {
        fetch('break_share_ajax.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + id
        }).then(res => res.text()).then(data => {
            if (data === 'success') {
                item.remove();
            } else {
                alert("❌ <?php echo Language::get('disconnect_failed'); ?>");
                item.classList.remove("fade-out");
            }
        });
    }, 400);
}

// 页面加载动画
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 200);
    });
});
</script>
<script src="theme_switcher.js"></script>

</body>
</html>   