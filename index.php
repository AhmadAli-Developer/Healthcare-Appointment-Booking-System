<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$msg = '';

// Handle New Appointment Creation (Client Action)
if (isset($_POST['book_appointment'])) {
    $service_id = $_POST['service_id'];
    $app_date = $_POST['appointment_date'];
    $app_time = $_POST['appointment_time'];
    $notes = trim($_POST['notes']);

    $stmt = $conn->prepare("INSERT INTO appointments (user_id, service_id, appointment_date, appointment_time, notes) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iisss", $user_id, $service_id, $app_date, $app_time, $notes);
    if ($stmt->execute()) {
        $msg = "Appointment booked successfully!";
    }
    $stmt->close();
}

// Handle Status Change (Admin Action)
if ($role === 'admin' && isset($_POST['update_status'])) {
    $app_id = $_POST['appointment_id'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE appointments SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $app_id);
    $stmt->execute();
    $stmt->close();
    $msg = "Status updated!";
}

// Handle Delete (Client/Admin Action)
if (isset($_GET['delete'])) {
    $del_id = $_GET['delete'];
    if ($role === 'admin') {
        $stmt = $conn->prepare("DELETE FROM appointments WHERE id = ?");
        $stmt->bind_param("i", $del_id);
    } else {
        $stmt = $conn->prepare("DELETE FROM appointments WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $del_id, $user_id);
    }
    $stmt->execute();
    $stmt->close();
    header("Location: index.php");
    exit();
}

// Fetch Services List
$services = $conn->query("SELECT * FROM services WHERE status = 'active'");

// Fetch Appointments
if ($role === 'admin') {
    $appointments = $conn->query("SELECT a.*, u.username, s.title as service_name, s.price FROM appointments a JOIN users u ON a.user_id = u.id JOIN services s ON a.service_id = s.id ORDER BY a.id DESC");
} else {
    $appointments = $conn->query("SELECT a.*, s.title as service_name, s.price FROM appointments a JOIN services s ON a.service_id = s.id WHERE a.user_id = $user_id ORDER BY a.id DESC");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Appointments</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand fw-bold" href="../dashboard.php">← Back to Dashboard</a>
        <span class="text-white"><?php echo ucfirst($role); ?> Portal</span>
    </div>
</nav>

<div class="container my-4">
    <?php if ($msg): ?><div class="alert alert-success"><?php echo $msg; ?></div><?php endif; ?>

    <div class="row g-4">
        <!-- FORM SECTION (Functional Action) -->
        <?php if ($role === 'client'): ?>
        <div class="col-md-4">
            <div class="card p-3 shadow-sm">
                <h5 class="fw-bold mb-3">Book New Appointment</h5>
                <form action="" method="POST">
                    <div class="mb-3">
                        <label class="form-label">Select Service</label>
                        <select name="service_id" class="form-select" required>
                            <?php while($s = $services->fetch_assoc()): ?>
                                <option value="<?php echo $s['id']; ?>"><?php echo $s['title']; ?> (Rs. <?php echo $s['price']; ?>)</option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date</label>
                        <input type="date" name="appointment_date" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Time Slot</label>
                        <input type="time" name="appointment_time" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes (Optional)</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                    <button type="submit" name="book_appointment" class="btn btn-primary w-100">Submit Booking</button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- TABLE SECTION (View + Update/Delete Action) -->
        <div class="<?php echo ($role === 'client') ? 'col-md-8' : 'col-md-12'; ?>">
            <div class="card p-3 shadow-sm">
                <h5 class="fw-bold mb-3"><?php echo ($role === 'admin') ? 'All Client Appointments' : 'My Bookings History'; ?></h5>
                <table class="table table-bordered table-striped align-middle">
                    <thead class="table-dark">
                        <tr>
                            <?php if ($role === 'admin'): ?><th>Client</th><?php endif; ?>
                            <th>Service</th>
                            <th>Date & Time</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($appointments->num_rows > 0): ?>
                            <?php while($row = $appointments->fetch_assoc()): ?>
                            <tr>
                                <?php if ($role === 'admin'): ?><td><strong><?php echo htmlspecialchars($row['username']); ?></strong></td><?php endif; ?>
                                <td><?php echo htmlspecialchars($row['service_name']); ?> <br><small class="text-muted">Rs. <?php echo $row['price']; ?></small></td>
                                <td><?php echo $row['appointment_date'] . ' at ' . $row['appointment_time']; ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo ($row['status'] == 'confirmed') ? 'success' : (($row['status'] == 'pending') ? 'warning' : 'danger'); 
                                    ?>"><?php echo ucfirst($row['status']); ?></span>
                                </td>
                                <td>
                                    <?php if ($role === 'admin'): ?>
                                        <form action="" method="POST" class="d-inline-flex gap-1">
                                            <input type="hidden" name="appointment_id" value="<?php echo $row['id']; ?>">
                                            <select name="status" class="form-select form-select-sm">
                                                <option value="pending" <?php if($row['status']=='pending') echo 'selected'; ?>>Pending</option>
                                                <option value="confirmed" <?php if($row['status']=='confirmed') echo 'selected'; ?>>Confirm</option>
                                                <option value="cancelled" <?php if($row['status']=='cancelled') echo 'selected'; ?>>Cancel</option>
                                            </select>
                                            <button type="submit" name="update_status" class="btn btn-sm btn-dark">Save</button>
                                        </form>
                                    <?php endif; ?>
                                    <a href="index.php?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this record?')">Delete</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center text-muted">No appointments found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

</body>
</html>