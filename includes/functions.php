<?php
/**
 * Generates a unique ticket number for a given department.
 *
 * @param mysqli $conn The database connection.
 * @param string $department The department to generate a ticket for.
 * @return string The unique ticket number.
 */
function generate_unique_ticket($conn, $department) {
    do {
        $ticket = strtoupper(substr($department, 0, 2)) . rand(100, 999);
        $result = $conn->query("SELECT ticket_no FROM queues WHERE ticket_no = '$ticket'");
    } while ($result && $result->num_rows > 0);
    return $ticket;
}
?>