<?php
include('../config/db.php');
session_start();

if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $result = $conn->query("SELECT * FROM admins WHERE username='$username'");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();

        // Simple password check (later upgrade to password_hash)
        if ($password === $row['password']) {
            $_SESSION['admin'] = $row['full_name'] ?? $row['username'];
            $_SESSION['admin_role'] = $row['role'];
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "❌ Invalid password!";
        }
    } else {
        $error = "⚠️ Username not found!";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Admin Login - DQMS</title>
 <link rel="stylesheet" href="../styles/style.css">
</head>
<body class="bg-light">
<div class="container mt-5">
  <div class="card p-4 shadow-sm col-md-5 mx-auto">
    <h3 class="text-center mb-3">DQMS Admin Login</h3>
    <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>

    <form method="post">
        <input type="text" name="username" class="form-control mb-3" placeholder="Username" required>
        <input type="password" name="password" class="form-control mb-3" placeholder="Password" required>
        <button type="submit" name="login" class="btn btn-primary w-100">Login</button>
    </form>
  </div>
</div>
</body>
</html>
