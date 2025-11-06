<?php
include('../config/db.php');

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$visit_date = isset($_GET['visit_date']) ? $_GET['visit_date'] : date('Y-m-d');

$query = "SELECT q.queue_id, q.ticket_no, q.status, q.queue_time, q.appointment_time, q.queue_date,
                 p.full_name, p.department
          FROM queues q
          JOIN patients p ON q.patient_id = p.patient_id
          WHERE q.queue_date = '$visit_date'";

if (!empty($search)) {
    $query .= " AND (p.full_name LIKE '%$search%' OR p.phone LIKE '%$search%' 
                 OR p.department LIKE '%$search%' OR q.ticket_no LIKE '%$search%')";
}

$query .= " ORDER BY q.queue_id ASC";
$res = $conn->query($query);

if ($res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        // ✅ Format date and time for display
        $formattedDate = date("D, M j", strtotime($row['queue_date']));
        $formattedTime = ($row['appointment_time'] && $row['appointment_time'] !== '00:00:00')
            ? date("h:i A", strtotime($row['appointment_time']))
            : "—";

        $statusColor = match($row['status']) {
            'Served' => 'style="color:green;font-weight:bold;"',
            'Missed' => 'style="color:red;font-weight:bold;"',
            default  => 'style="color:orange;font-weight:bold;"'
        };

        echo "<tr>
                <td><input type='checkbox' name='selected[]' value='{$row['queue_id']}' class='row-check'></td>
                <td>{$row['ticket_no']}</td>
                <td>{$row['full_name']}</td>
                <td>{$row['department']}</td>
                <td $statusColor>{$row['status']}</td>
                <td>" . date("M j, Y h:i A", strtotime($row['queue_time'])) . "</td>
                <td>{$formattedDate} — {$formattedTime}</td>
                <td>
                    <a href='dashboard.php?action=serve&id={$row['queue_id']}' class='btn btn-success btn-sm'>Serve</a>
                    <a href='dashboard.php?action=miss&id={$row['queue_id']}' class='btn btn-warning btn-sm'>Miss</a>
                    <a href='dashboard.php?action=delete&id={$row['queue_id']}' class='btn btn-danger btn-sm' onclick='return confirm(\"Delete this record?\")'>Delete</a>
                </td>
              </tr>";
    }
} else {
    echo "<tr><td colspan='8' class='text-center'>No patients found for this date.</td></tr>";
}
?>
