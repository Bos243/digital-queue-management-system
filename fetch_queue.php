<?php
include('../config/db.php');

// Sanitize and validate input
$search = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_STRING);
$visit_date = filter_input(INPUT_GET, 'visit_date', FILTER_SANITIZE_STRING) ?: date('Y-m-d');

$params = [];
$types = '';

$sql = "SELECT q.queue_id, q.ticket_no, q.status, q.queue_time, q.appointment_time, q.position_in_queue, p.full_name, p.department
        FROM queues q
        JOIN patients p ON q.patient_id = p.patient_id";

$where = " WHERE DATE(q.queue_time) = ?";
$types .= 's';
$params[] = &$visit_date;

if ($search) {
    $where .= " AND (q.ticket_no LIKE ? OR p.full_name LIKE ? OR p.phone LIKE ? OR p.department LIKE ?)";
    $search_param = "%{$search}%";
    for ($i = 0; $i < 4; $i++) {
        $types .= 's';
        $params[] = &$search_param;
    }
}

$sql .= $where . " ORDER BY q.position_in_queue ASC, q.queue_id ASC LIMIT 500";

$stmt = $conn->prepare($sql);
if ($stmt) {
    if ($search) {
        $stmt->bind_param($types, $visit_date, $search_param, $search_param, $search_param, $search_param);
    } else {
        $stmt->bind_param($types, $visit_date);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            // Output HTML table rows
            echo "<tr>
                    <td><input type='checkbox' class='row-check' name='selected[]' value='" . intval($row['queue_id']) . "'></td>
                    <td>" . htmlspecialchars($row['ticket_no']) . "</td>
                    <td>" . htmlspecialchars($row['full_name']) . "</td>
                    <td>" . htmlspecialchars($row['department']) . "</td>
                    <td>" . htmlspecialchars($row['status']) . "</td>
                    <td>" . date('Y-m-d H:i', strtotime($row['queue_time'])) . "</td>
                    <td>" . htmlspecialchars($row['appointment_time'] ? date('Y-m-d H:i', strtotime($row['appointment_time'])) : 'N/A') . "</td>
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
    $stmt->close();
}
?>
