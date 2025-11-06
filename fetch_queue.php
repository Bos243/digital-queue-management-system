<?php
include('../config/db.php');

// accept optional search and visit_date via GET
$search = isset($_GET['search']) ? $conn->real_escape_string(trim($_GET['search'])) : '';
$visit_date = isset($_GET['visit_date']) ? $conn->real_escape_string($_GET['visit_date']) : date('Y-m-d');

$where = "WHERE q.queue_date = '$visit_date'";

if ($search !== '') {
    // search by ticket, name, phone, department
    $where .= " AND (q.ticket_no LIKE '%$search%' OR p.full_name LIKE '%$search%' OR p.phone LIKE '%$search%' OR p.department LIKE '%$search%')";
}

$sql = "SELECT q.queue_id, q.ticket_no, q.status, q.queue_time, q.appointment_time, q.position_in_queue, p.full_name, p.department
        FROM queues q
        JOIN patients p ON q.patient_id = p.patient_id
        $where
        ORDER BY q.position_in_queue ASC, q.queue_id ASC
        LIMIT 500";

$res = $conn->query($sql);

// build table rows
if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        echo "<tr>
                <td><input type='checkbox' class='row-check' name='selected[]' value='" . intval($row['queue_id']) . "'></td>
                <td>" . htmlspecialchars($row['ticket_no']) . "</td>
                <td>" . htmlspecialchars($row['full_name']) . "</td>
                <td>" . htmlspecialchars($row['department']) . "</td>
                <td>" . htmlspecialchars($row['status']) . "</td>
                <td>" . date('Y-m-d H:i', strtotime($row['queue_time'])) . "</td>
                <td>" . date('Y-m-d H:i', strtotime($row['appointment_time'])) . "</td>
                <td>
                  <a href='dashboard.php?action=serve&id=" . intval($row['queue_id']) . "' class='btn btn-success btn-sm' onclick=\"return confirm('Mark this patient as Served?');\">Serve</a>
                  <a href='dashboard.php?action=miss&id=" . intval($row['queue_id']) . "' class='btn btn-warning btn-sm' onclick=\"return confirm('Mark this patient as Missed?');\">Missed</a>
                  <a href='dashboard.php?action=delete&id=" . intval($row['queue_id']) . "' class='btn btn-danger btn-sm' onclick=\"return confirm('Delete this patient from queue?');\">Delete</a>
                </td>
              </tr>";
    }
} else {
    echo "<tr><td colspan='8' class='text-center'>No patients in queue for selected date/search.</td></tr>";
}
?>
