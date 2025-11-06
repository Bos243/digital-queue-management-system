<?php
include('../config/db.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../service_login.php");
    exit();
}

// Filters
$where_clauses = [];
$params = [];
$types = '';

if (!empty($_GET['department'])) {
    $where_clauses[] = 'department = ?';
    $params[] = $_GET['department'];
    $types .= 's';
}
if (!empty($_GET['served_by'])) {
    $where_clauses[] = 'served_by = ?';
    $params[] = $_GET['served_by'];
    $types .= 's';
}
if (!empty($_GET['date'])) {
    $where_clauses[] = 'DATE(time_out) = ?';
    $params[] = $_GET['date'];
    $types .= 's';
}

$sql = "SELECT * FROM queue_records";
if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(' AND ', $where_clauses);
}
$sql .= " ORDER BY time_out DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$format = $_GET['format'] ?? 'csv';

if ($format === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="records.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Ticket', 'Patient', 'Fayda ID', 'Department', 'Served By', 'Status', 'Time In', 'Time Out']);
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, $row);
    }
    fclose($output);
}
// PDF and Excel exports can be added here as else if blocks.
exit();
?>
