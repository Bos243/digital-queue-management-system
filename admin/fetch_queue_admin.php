<?php
include('../config/db.php');

// Sanitize and validate input
$search = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_STRING);
$visit_date = filter_input(INPUT_GET, 'visit_date', FILTER_SANITIZE_STRING) ?: date('Y-m-d');

$params = [];
$types = '';

$sql = "SELECT q.queue_id, q.ticket_no, q.status, q.queue_time, q.appointment_time, p.full_name, p.department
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

$sql .= $where . " ORDER BY q.queue_id ASC";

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
            $formattedDate = date("D, M j", strtotime($row['queue_time']));
            $formattedTime = ($row['appointment_time'] && $row['appointment_time'] !== '00:00:00')
                ? date("h:i A", strtotime($row['appointment_time']))
                : "—";

            $statusColor = match ($row['status']) {
                'Served' => 'style="color:green;font-weight:bold;"',
                'Missed' => 'style="color:red;font-weight:bold;"',
                'Skipped' => 'style="color:gray;font-weight:bold;"',
                default  => 'style="color:orange;font-weight:bold;"'
            };

            $actions = "<a href='dashboard.php?action=serve&id={$row['queue_id']}' class='btn btn-success btn-sm'>Serve</a>
                        <a href='dashboard.php?action=miss&id={$row['queue_id']}' class='btn btn-warning btn-sm'>Miss</a>";

            if ($row['status'] === 'Waiting') {
                $actions .= " <a href='dashboard.php?action=skip&id={$row['queue_id']}' class='btn btn-secondary btn-sm'>Skip</a>";
            } elseif ($row['status'] === 'Skipped') {
                $actions .= " <a href='dashboard.php?action=recall&id={$row['queue_id']}' class='btn btn-info btn-sm'>Recall</a>";
            }

            $actions .= " <a href='dashboard.php?action=delete&id={$row['queue_id']}' class='btn btn-danger btn-sm' onclick='return confirm(\"Delete this record?\")'>Delete</a>";


            echo "<tr>
                    <td><input type='checkbox' name='selected[]' value='{$row['queue_id']}' class='row-check'></td>
                    <td>" . htmlspecialchars($row['ticket_no']) . "</td>
                    <td>" . htmlspecialchars($row['full_name']) . "</td>
                    <td>" . htmlspecialchars($row['department']) . "</td>
                    <td {$statusColor}>" . htmlspecialchars($row['status']) . "</td>
                    <td>" . date("M j, Y h:i A", strtotime($row['queue_time'])) . "</td>
                    <td>{$formattedDate} — {$formattedTime}</td>
                    <td>{$actions}</td>
                  </tr>";
        }
    } else {
        echo "<tr><td colspan='8' class='text-center'>No patients found for this date.</td></tr>";
    }
    $stmt->close();
}
?>
