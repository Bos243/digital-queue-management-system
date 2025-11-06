<?php
include('config/db.php');
session_start();

$dept = $_SESSION['department'];
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$query = "
    SELECT 
        q.queue_id,
        q.ticket_no,
        q.status,
        q.appointment_time,
        q.served_by,
        p.full_name
    FROM queues q
    JOIN patients p ON q.patient_id = p.patient_id
    WHERE p.department = '$dept'
";

// If a search term was provided, filter by patient name or ticket number
if ($search !== '') {
    $search = $conn->real_escape_string($search);
    $query .= " AND (p.full_name LIKE '%$search%' OR q.ticket_no LIKE '%$search%')";
}

// Optional: if you want to show only today’s queue, uncomment this line
// $query .= " AND q.queue_date = CURDATE()";

$query .= " ORDER BY q.queue_id ASC";

$res = $conn->query($query);

if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        $time = date("h:i A", strtotime($row['appointment_time']));
        $badgeClass = strtolower($row['status']);
        $badgeClass = ($badgeClass === 'waiting') ? 'waiting' :
                      (($badgeClass === 'served') ? 'served' : 'missed');

        echo "<tr>
                <td>{$row['ticket_no']}</td>
                <td>{$row['full_name']}</td>
                <td><span class='badge $badgeClass'>{$row['status']}</span></td>
                <td>$time</td>
                <td>".($row['served_by'] ?: '-')."</td>
                <td>
                  <a href='service_dashboard.php?action=serve&id={$row['queue_id']}' class='btn btn-success action-btn'>Served</a>
                  <a href='service_dashboard.php?action=miss&id={$row['queue_id']}' class='btn btn-warning action-btn'>Missed</a>
                </td>
              </tr>";
    }
} else {
    echo "<tr><td colspan='6'>No patients in queue.</td></tr>";
}
?>
