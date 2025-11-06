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

?>
<!DOCTYPE html>
<html>
<head>
    <title>Queue History - Admin</title>
    <link rel="stylesheet" href="../styles/style.css">
</head>
<body>
<div class="container">
    <h1>Patient History / Records</h1>
    <a href="dashboard.php">Back to Dashboard</a>

    <form method="get" class="row mb-2" style="gap:10px;">
        <select name="department" class="input">
            <option value="">All Departments</option>
            <option value="General">General</option>
            <option value="Cardiology">Cardiology</option>
            <option value="Gynecology">Gynecology</option>
            <option value="Pediatrics">Pediatrics</option>
            <option value="Dental">Dental</option>
        </select>
        <input type="text" name="served_by" placeholder="Served By" class="input" value="<?php echo htmlspecialchars($_GET['served_by'] ?? ''); ?>">
        <input type="date" name="date" class="input" value="<?php echo htmlspecialchars($_GET['date'] ?? ''); ?>">
        <button type="submit" class="btn">Filter</button>
        <a href="export.php?format=csv&<?php echo http_build_query($_GET); ?>" class="btn btn-secondary">Export CSV</a>
    </form>

    <table class="dashboard-table">
        <thead>
        <tr>
            <th>Ticket</th>
            <th>Patient</th>
            <th>Fayda ID</th>
            <th>Dept</th>
            <th>Served By</th>
            <th>Status</th>
            <th>Time In</th>
            <th>Time Out</th>
        </tr>
        </thead>
        <tbody>
        <?php
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo "<tr>
                      <td>" . htmlspecialchars($row['ticket_no']) . "</td>
                      <td>" . htmlspecialchars($row['full_name']) . "</td>
                      <td>" . htmlspecialchars($row['fayda_id']) . "</td>
                      <td>" . htmlspecialchars($row['department']) . "</td>
                      <td>" . htmlspecialchars($row['served_by']) . "</td>
                      <td>" . htmlspecialchars($row['status']) . "</td>
                      <td>" . date("M d, h:i A", strtotime($row['time_in'])) . "</td>
                      <td>" . date("M d, h:i A", strtotime($row['time_out'])) . "</td>
                    </tr>";
            }
        } else {
            echo "<tr><td colspan='8' class='text-center'>No records found.</td></tr>";
        }
        ?>
        </tbody>
    </table>
</div>
</body>
</html>
