<?php
include('config/db.php');
session_start();

if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = md5($_POST['password']);

    $res = $conn->query("SELECT * FROM users WHERE username='$username' AND password='$password' AND role IN ('doctor','nurse')");
    if ($res->num_rows == 1) {
        $user = $res->fetch_assoc();
        $_SESSION['service_user'] = $user['username'];
        $_SESSION['department'] = $user['department'];
        $_SESSION['role'] = $user['role'];
        header("Location: service_dashboard.php");
        exit();
    } else {
        $error = "Invalid credentials or access not allowed.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Service Giver Login - DQMS</title>
  <link rel="stylesheet" href="styles/style.css">
</head>
<body>
  <div class="login-box">
    <h2>Service Giver Login</h2>
    <?php if (isset($error)) echo "<div class='error'>$error</div>"; ?>
    <form method="post">
      <input type="text" name="username" placeholder="Username" required>
      <input type="password" name="password" placeholder="Password" required>
      <button type="submit" name="login">Login</button>
    </form>
  </div>
</body>
</html>
