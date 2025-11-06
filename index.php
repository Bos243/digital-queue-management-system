<!DOCTYPE html>
<html>
<head>
<title>Digital Queue Management System (DQMS)</title>
<link rel="stylesheet" href="styles/style.css">
</head>
<body class="bg-light">
<div class="container text-center mt-5">
    <h1 class="mb-4 text-primary">Digital Queue Management System</h1>
    <p class="lead text-muted">Welcome to the Hospital Queue & Appointment Booking System</p>

    <div class="row mt-5">
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm p-4">
                <h4>Register as Patient</h4>
                <p>Book your visit and get your queue number.</p>
                <a href="patient/register.php" class="btn btn-primary w-100">Register Now</a>
            </div>
        </div>

        <div class="col-md-4 mb-4">
            <div class="card shadow-sm p-4">
                <h4>Check Queue Status</h4>
                <p>Track your position in the queue.</p>
                <a href="patient/status.php" class="btn btn-success w-100">Check Status</a>
            </div>
        </div>

        <div class="col-md-4 mb-4">
            <div class="card shadow-sm p-4">
                <h4>Admin Login</h4>
                <p>For hospital staff only.</p>
                <a href="admin/login.php" class="btn btn-secondary w-100">Go to Admin</a>
            </div>
        </div>

        <div class="col-md-4 mb-4">
            <div class="card shadow-sm p-4">
                <h4>Service Giver Login</h4>
                <p>Doctors and nurses can manage patient queues.</p>
                <a href="service_login.php" class="btn btn-warning w-100">Go to Dashboard</a>
            </div>
        </div>

        <div class="col-md-4 mb-4">
            <div class="card shadow-sm p-4">
                <h4>Display Board</h4>
                <p>View the live hospital queue updates.</p>
                <a href="display.php" class="btn btn-info w-100">Open Display</a>
            </div>
        </div>
    </div>

    <footer class="mt-5 text-muted">
        <small>© 2025 Digital Queue Management System - Ethiopia</small>
    </footer>
</div>
</body>
</html>
