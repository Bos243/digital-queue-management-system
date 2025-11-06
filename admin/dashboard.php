<?php
include('../config/db.php');
session_start();

// Redirect if not logged in or not an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../service_login.php");
    exit();
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: ../service_login.php");
    exit();
}

// Key Metrics
$today = date('Y-m-d');
$total_patients_today = $conn->query("SELECT COUNT(*) as count FROM queues WHERE DATE(queue_time) = '$today'")->fetch_assoc()['count'];
$waiting_patients = $conn->query("SELECT COUNT(*) as count FROM queues WHERE status = 'Waiting'")->fetch_assoc()['count'];
$served_patients = $conn->query("SELECT COUNT(*) as count FROM queue_records WHERE status = 'Served' AND DATE(time_out) = '$today'")->fetch_assoc()['count'];
$avg_wait_time_result = $conn->query("SELECT AVG(TIMESTAMPDIFF(MINUTE, time_in, time_out)) as avg_wait FROM queue_records WHERE DATE(time_in) = '$today'")->fetch_assoc();
$avg_wait_time = round($avg_wait_time_result['avg_wait'] ?? 0);

// Department Performance
$dept_performance_result = $conn->query("SELECT department, COUNT(*) as count FROM queue_records WHERE DATE(time_out) = '$today' GROUP BY department");
$dept_performance = [];
while ($row = $dept_performance_result->fetch_assoc()) {
    $dept_performance[$row['department']] = $row['count'];
}

// Chart.js data
$dept_labels = json_encode(array_keys($dept_performance));
$dept_data = json_encode(array_values($dept_performance));


// Handle single actions via GET (serve/miss/delete/skip/recall)
if (isset($_GET['action'], $_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];

    if (in_array($action, ['serve', 'miss'])) {
        $status = $action === 'serve' ? 'Served' : 'Missed';

        $stmt = $conn->prepare("SELECT q.patient_id, q.ticket_no, q.queue_time, p.full_name, p.fayda_id, p.department FROM queues q JOIN patients p ON q.patient_id = p.patient_id WHERE q.queue_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $served_by = $_SESSION['username'] ?? 'Admin';
            $time_in = $row['queue_time'];
            $time_out = date('Y-m-d H:i:s');

            $stmt = $conn->prepare("INSERT INTO queue_records (patient_id, full_name, fayda_id, department, ticket_no, served_by, status, time_in, time_out) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issssssss", $row['patient_id'], $row['full_name'], $row['fayda_id'], $row['department'], $row['ticket_no'], $served_by, $status, $time_in, $time_out);
            $stmt->execute();

            $stmt = $conn->prepare("DELETE FROM queues WHERE queue_id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
        }
    } elseif (in_array($action, ['skip', 'recall'])) {
        $status = $action === 'skip' ? 'Skipped' : 'Waiting'; // Recalling sets status back to Waiting
        $stmt = $conn->prepare("UPDATE queues SET status = ? WHERE queue_id = ?");
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
    } elseif ($action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM queues WHERE queue_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }
    header("Location: " . basename($_SERVER['PHP_SELF']));
    exit();
}

// Handle batch deletion via POST
if (isset($_POST['delete_selected']) && !empty($_POST['selected'])) {
    $ids = array_map('intval', $_POST['selected']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare("DELETE FROM queues WHERE queue_id IN ($placeholders)");
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    $stmt->execute();
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard - DQMS</title>
    <link rel="stylesheet" href="../styles/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="container">
    <div style="display:flex; justify-content:space-between; align-items:center;">
        <h1>Admin Dashboard</h1>
        <a href="?logout=1" class="btn btn-danger">Logout</a>
    </div>
    <div class="metrics-grid">
        <div class="metric-card">
            <h4>Total Patients Today</h4>
            <p><?php echo $total_patients_today; ?></p>
        </div>
        <div class="metric-card">
            <h4>Waiting vs Served</h4>
            <p><?php echo $waiting_patients; ?> / <?php echo $served_patients; ?></p>
        </div>
        <div class="metric-card">
            <h4>Average Wait Time</h4>
            <p><?php echo $avg_wait_time; ?> minutes</p>
        </div>
    </div>
    <div class="chart-container">
        <canvas id="deptPerformanceChart"></canvas>
    </div>
    <div style="margin-bottom:15px;">
        <a href="records.php" class="btn btn-secondary">View History / Records</a>
    </div>
    <div class="card">
        <form id="searchForm" method="get" style="display:flex; gap:10px; align-items:center;">
            <input type="text" id="searchInput" placeholder="Search..." style="flex:1;">
            <input type="date" id="visitDate" value="<?php echo date('Y-m-d'); ?>">
            <button type="button" id="btnSearch" class="btn">Search</button>
            <button type="button" id="btnRefresh" class="btn">Refresh</button>
        </form>
        <form id="batchForm" method="post" onsubmit="return confirm('Delete selected patients?');">
            <table id="adminTable">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="selectAll"></th>
                        <th>Ticket</th><th>Name</th><th>Dept</th><th>Status</th><th>Registered At</th><th>Appointment</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody id="adminTableBody"></tbody>
            </table>
            <button type="submit" name="delete_selected" class="btn btn-danger">Delete Selected</button>
        </form>
    </div>
</div>
<script>
    function loadAdminTable() {
        let search = $('#searchInput').val();
        let visit_date = $('#visitDate').val();
        $.get('fetch_queue_admin.php', { search: search, visit_date: visit_date }, function(data) {
            $('#adminTableBody').html(data);
        });
    }
    $(document).ready(function() {
        loadAdminTable();
        setInterval(loadAdminTable, 10000);
        $('#btnSearch').click(loadAdminTable);
        $('#btnRefresh').click(function() {
            $('#searchInput').val('');
            $('#visitDate').val('<?php echo date('Y-m-d'); ?>');
            loadAdminTable();
        });
        $('#selectAll').change(function() {
            $('.row-check').prop('checked', $(this).prop('checked'));
        });

        const ctx = document.getElementById('deptPerformanceChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?php echo $dept_labels; ?>,
                datasets: [{
                    label: 'Patients Served by Department',
                    data: <?php echo $dept_data; ?>,
                    backgroundColor: 'rgba(54, 162, 235, 0.2)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    });
</script>
</body>
</html>
