<?php
// admin/admin_actions.php
include('../config/db.php');
session_start();
if (!isset($_SESSION['admin'])) {
    http_response_code(403);
    echo "Not authorized";
    exit;
}

$action = isset($_POST['action']) ? $_POST['action'] : (isset($_GET['action']) ? $_GET['action'] : '');

if ($action === 'serve' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $conn->query("UPDATE queues SET status='Served' WHERE queue_id = $id");
    echo "ok";
    exit;
}

if ($action === 'miss' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $conn->query("UPDATE queues SET status='Missed' WHERE queue_id = $id");
    echo "ok";
    exit;
}

if ($action === 'delete' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $conn->query("DELETE FROM queues WHERE queue_id = $id");
    echo "ok";
    exit;
}

if ($action === 'delete_selected' && isset($_POST['ids'])) {
    $ids = $_POST['ids']; // array from AJAX
    if (is_array($ids) && count($ids) > 0) {
        $safe_ids = array_map('intval', $ids);
        $list = implode(',', $safe_ids);
        $conn->query("DELETE FROM queues WHERE queue_id IN ($list)");
    }
    echo "ok";
    exit;
}

http_response_code(400);
echo "Invalid action";
exit;
?>
