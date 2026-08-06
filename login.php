<?php
session_start();
require_once '../config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                header("Location: ../dashboard.php");
                exit();
            } else {
                $error = "Invalid password.";
            }
        } else {
            $error = "Account not found.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Appointment System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #0f172a; font-family: 'Inter', sans-serif; }
        .auth-card { background: #ffffff; border-radius: 16px; max-width: 400px; width: 100%; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">

<div class="auth-card p-4 shadow-lg">
    <h4 class="fw-bold text-center text-dark mb-1">Welcome Back</h4>
    <p class="text-center text-muted small mb-4">Sign in to your account</p>

    <?php if ($error): ?>
        <div class="alert alert-danger p-2 small"><?php echo $error; ?></div>
    <?php endif; ?>

    <form action="" method="POST" autocomplete="off">
        <!-- Hidden fields to trick browser autofill -->
        <input type="text" style="display:none">
        <input type="password" style="display:none">

        <div class="mb-3">
            <label class="form-label small fw-semibold">Username or Email</label>
            <input type="text" name="username" class="form-control" placeholder="Enter username or email" autocomplete="off" required>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Password</label>
            <input type="password" name="password" class="form-control" placeholder="••••••••" autocomplete="new-password" required>
        </div>
        <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">Sign In</button>
    </form>
    <div class="text-center mt-3">
        <a href="register.php" class="small text-decoration-none">Don't have an account? Register</a>
    </div>
</div>

</body>
</html>