<?php
session_start();
include "db.php";

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

if (isset($_GET['action']) && $_GET['action'] === 'reject' && isset($_GET['request_id'])) {
    $user_id = $_SESSION['user']['id'];
    $request_id = intval($_GET['request_id']);

    $stmt = $conn->prepare("UPDATE share_requests SET status = 'rejected' WHERE id = ? AND receiver_id = ?");
    $stmt->bind_param("ii", $request_id, $user_id);
    $stmt->execute();
}

header("Location: share.php");
exit();
