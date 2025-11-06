<?php
include('../config/db.php');
include('../includes/functions.php');

$registration_success = false;
$ticket = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate input
    $full_name = filter_input(INPUT_POST, 'full_name', FILTER_SANITIZE_STRING);
    $phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING);
    $fayda_id = filter_input(INPUT_POST, 'fayda_id', FILTER_SANITIZE_STRING);
    $department = filter_input(INPUT_POST, 'department', FILTER_SANITIZE_STRING);
    $password = $_POST['password'];

    // Secure password hashing
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

    // Prepare and execute the user creation query
    $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'patient')");
    $stmt->bind_param("ss", $phone, $hashed_password);
    if ($stmt->execute()) {
        $user_id = $stmt->insert_id;

        // Prepare and execute the patient creation query
        $stmt = $conn->prepare("INSERT INTO patients (patient_id, full_name, phone, fayda_id, department) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $user_id, $full_name, $phone, $fayda_id, $department);
        if ($stmt->execute()) {
            $patient_id = $stmt->insert_id;

            // Generate a unique ticket
            $ticket = generate_unique_ticket($conn, $department);

            // Insert into the queue
            $stmt = $conn->prepare("INSERT INTO queues (patient_id, ticket_no, queue_time, position_in_queue) VALUES (?, ?, NOW(), 1)");
            $stmt->bind_param("is", $patient_id, $ticket);
            if ($stmt->execute()) {
                $registration_success = true;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Patient Registration - DQMS</title>
    <link rel="stylesheet" href="../styles/style.css">
</head>
<body>
<div class="container mt-5">
    <h2 class="text-center mb-4">Hospital Visit Registration</h2>
    <?php if ($registration_success): ?>
        <div class="alert alert-success">
            Registration successful! Your ticket number is <strong><?php echo htmlspecialchars($ticket); ?></strong>.
            <a href="status.php?ticket=<?php echo urlencode($ticket); ?>">Check your status</a>.
        </div>
    <?php else: ?>
        <form method="post" class="card p-4 shadow-sm">
            <div class="mb-3">
                <label>Full Name</label>
                <input type="text" name="full_name" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Phone Number (will be your username)</label>
                <input type="text" name="phone" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Fayda ID</label>
                <input type="text" name="fayda_id" class="form-control">
            </div>
            <div class="mb-3">
                <label>Department</label>
                <select name="department" class="form-control" required>
                    <option>General</option>
                    <option>Cardiology</option>
                    <option>Gynecology</option>
                    <option>Pediatrics</option>
                    <option>Dental</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary w-100">Register</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
