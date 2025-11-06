<?php
include('../config/db.php');
session_start();

// Redirect if not logged in
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

// -- handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// -- handle single actions via GET (serve/miss/delete)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];

if ($action === 'serve' || $action === 'miss') {
    $status = $action === 'serve' ? 'Served' : 'Missed';

    // Fetch patient details
    $res = $conn->query("
        SELECT q.queue_id, q.patient_id, q.ticket_no, q.queue_time,
               p.full_name, p.fayda_id, p.department
        FROM queues q
        JOIN patients p ON q.patient_id = p.patient_id
        WHERE q.queue_id = $id
    ");

    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $served_by = isset($_SESSION['service_user']) ? $_SESSION['service_user'] : 'Admin';
        $time_in = $row['queue_time'];
        $time_out = date('Y-m-d H:i:s');

        // Move to records table
        $stmt = $conn->prepare("
            INSERT INTO queue_records (patient_id, full_name, fayda_id, department, ticket_no, served_by, status, time_in, time_out)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "issssssss",
            $row['patient_id'],
            $row['full_name'],
            $row['fayda_id'],
            $row['department'],
            $row['ticket_no'],
            $served_by,
            $status,
            $time_in,
            $time_out
        );
        $stmt->execute();

        // Remove from live queue
        $conn->query("DELETE FROM queues WHERE queue_id = $id");

        // Reorder queue positions
        $dept = $row['department'];
        $result = $conn->query("
            SELECT q.queue_id
            FROM queues q
            JOIN patients p ON q.patient_id = p.patient_id
            WHERE p.department = '$dept'
            ORDER BY q.queue_time ASC
        ");
        $pos = 1;
        while ($r = $result->fetch_assoc()) {
            $conn->query("UPDATE queues SET position_in_queue = $pos WHERE queue_id = {$r['queue_id']}");
            $pos++;
        }
    }

    header("Location: " . basename($_SERVER['PHP_SELF']));
    exit();
}

}

// -- handle batch deletion via POST
if (isset($_POST['delete_selected'])) {
    if (!empty($_POST['selected'])) {
        $idsArray = array_map('intval', $_POST['selected']);
        $ids = implode(',', $idsArray);
        $conn->query("DELETE FROM queues WHERE queue_id IN ($ids)");
    }
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard - DQMS</title>
    <div style="margin-bottom:15px;">
    <a href="records.php" class="btn btn-secondary">View History / Records</a>
</div>

     <link rel="stylesheet" href="../styles/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
<div class="container">
    <div style="display:flex; justify-content:space-between; align-items:center;">
        <h1>Admin Dashboard</h1>
        <a href="?logout=1" class="btn btn-danger" style="padding:6px 12px; font-size:14px;">Logout</a>
    </div>

    <div class="card">
        <form id="searchForm" method="get" style="display:flex; gap:10px; align-items:center;">
            <input type="text" name="search" id="searchInput" placeholder="Search by name, ticket, phone, department" style="flex:1; padding:8px; border-radius:6px; border:1px solid #ccc;">
            <input type="date" name="visit_date" id="visitDate" value="<?php echo isset($_GET['visit_date']) ? htmlspecialchars($_GET['visit_date']) : date('Y-m-d'); ?>" style="padding:8px; border-radius:6px; border:1px solid #ccc;">
            <button type="button" id="btnSearch" class="btn">Search</button>
            <button type="button" id="btnRefresh" class="btn">Refresh</button>
        </form>

        <form id="batchForm" method="post" onsubmit="return confirm('Delete selected patients? This action cannot be undone.');">
            <table id="adminTable">
                <thead>
                    <tr>
                        <th>Select</th><th>Ticket</th><th>Name</th><th>Dept</th><th>Status</th><th>Registered At</th><th>Appointment</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody id="adminTableBody">
                    <!-- rows loaded by AJAX -->
                    <tr><td colspan="8" class="text-center">Loading...</td></tr>
                </tbody>
            </table>

            <div style="margin-top:12px;">
                <button type="submit" name="delete_selected" class="btn btn-danger">Delete Selected Patients</button>
            </div>
        </form>
    </div>
</div>

<script>
// fetch and render table rows via AJAX
function loadAdminTable() {
    let search = $('#searchInput').val();
    let visit_date = $('#visitDate').val();
    $.get('fetch_queue_admin.php', { search: search, visit_date: visit_date }, function(data) {
        $('#adminTableBody').html(data);
    });
}

// initial load
loadAdminTable();

// auto refresh every 10 seconds
setInterval(loadAdminTable, 10000);

// search button handler
$('#btnSearch').on('click', function() {
    loadAdminTable();
});

// manual refresh
$('#btnRefresh').on('click', function() {
    $('#searchInput').val('');
    $('#visitDate').val('<?php echo date('Y-m-d'); ?>');
    loadAdminTable();
});

// select/deselect all support (optional): add a header checkbox later if desired
$(document).on('change', '.row-check', function() {
    // optional: can implement select all logic
});
</script>
</body>
</html>
