<?php
session_start();
include "db.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    echo "权限不足";
    exit();
}

if (!isset($_GET['user_id'])) {
    echo "缺少参数 user_id";
    exit();
}

$user_id = intval($_GET['user_id']);

$stmt = $conn->prepare("SELECT filename, filepath, uploaded_at FROM files WHERE uploader = ? ORDER BY uploaded_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<p style='text-align:center;color:#888;font-style:italic;'>暂无上传文件</p>";
} else {
    echo <<<STYLE
    <style>
    .file-card {
        background: rgba(255, 255, 255, 0.85);
        border-radius: 12px;
        padding: 16px;
        margin-bottom: 18px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        transition: transform 0.2s ease;
    }
    .file-card:hover {
        transform: translateY(-3px);
    }
    .file-image {
        max-width: 100%;
        max-height: 160px;
        object-fit: cover;
        border-radius: 8px;
        margin-top: 10px;
        cursor: pointer;
    }
    .file-meta {
        font-size: 13px;
        color: #666;
        margin-top: 6px;
    }
    .file-icon {
        font-size: 36px;
        color: #888;
        margin-top: 10px;
    }
    </style>
    STYLE;

    echo "<div style='padding: 10px;'>";

    while ($file = $result->fetch_assoc()) {
        $filename = htmlspecialchars($file['filename']);
        $filepath = htmlspecialchars($file['filepath']);
        $time = date("Y-m-d H:i", strtotime($file['uploaded_at']));
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        echo "<div class='file-card'>";
        echo "<strong style='font-size:16px;color:#333;'>$filename</strong>";
        echo "<div class='file-meta'>上传时间: <time>$time</time></div>";

        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
            echo "<a href='$filepath' target='_blank'><img class='file-image' src='$filepath' alt='$filename'></a>";
        } else {
            echo "<div class='file-icon'>📄</div>";
        }

        echo "</div>";
    }

    echo "</div>";
}
?>
