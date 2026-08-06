<?php
session_start();
require_once '../config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'] ?? 'client';

    if (empty($username) || empty($email) || empty($password)) {
        $error = "All fields are required!";
    } else {
        // Check if username or email already exists BEFORE inserting
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check_stmt->bind_param("ss", $username, $email);
        $check_stmt->execute();
        $check_stmt->store_result();

        if ($check_stmt->num_rows > 0) {
            $error = "Username or Email already taken. Please choose another.";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

            $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $username, $email, $hashedPassword, $role);

            if ($stmt->execute()) {
                $success = "Account created successfully! <a href='login.php' class='text-warning fw-bold'>Login here</a>";
            } else {
                $error = "Something went wrong. Try again.";
            }
            $stmt->close();
        }
        $check_stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Appointment System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-light d-flex align-items-center min-vh-100">
<div class="container" style="max-width: 450px;">
    <div class="card bg-secondary text-white p-4 shadow">
        <h3 class="text-center mb-3">Register Account</h3>

        <?php if ($error): ?><div class="alert alert-danger p-2 small"><?php echo $error; ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success p-2 small"><?php echo $success; ?></div><?php endif; ?>

        <form action="" method="POST" autocomplete="off">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" autocomplete="off" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" autocomplete="off" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" autocomplete="new-password" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Register As</label>
                <select name="role" class="form-select">
                    <option value="client">Client (Customer)</option>
                    <option value="admin">Admin (Manager)</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary w-100">Create Account</button>
        </form>
        <div class="text-center mt-3">
            <a href="login.php" class="text-info text-decoration-none">Already registered? Login</a>
        </div>
    </div>
</div>
</body>
</html>