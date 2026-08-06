<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$username = $_SESSION['username'];
$msg = '';
$edit_data = null;

// --- 1. CLIENT ONLY: CREATE APPOINTMENT ---
if ($role === 'client' && isset($_POST['book_appointment'])) {
    $service_id = $_POST['service_id'];
    $app_date = $_POST['appointment_date'];
    $app_time = $_POST['appointment_time'];
    $notes = trim($_POST['notes']);

    $stmt = $conn->prepare("INSERT INTO appointments (user_id, service_id, appointment_date, appointment_time, notes) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iisss", $user_id, $service_id, $app_date, $app_time, $notes);
    if ($stmt->execute()) {
        $msg = "Appointment request submitted! Waiting for Admin approval.";
    }
    $stmt->close();
}

// --- 2. CLIENT ONLY: EDIT OWN APPOINTMENT ---
if ($role === 'client' && isset($_GET['edit_id'])) {
    $edit_id = $_GET['edit_id'];
    $stmt = $conn->prepare("SELECT * FROM appointments WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $edit_id, $user_id);
    $stmt->execute();
    $edit_data = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if ($role === 'client' && isset($_POST['update_appointment'])) {
    $app_id = $_POST['appointment_id'];
    $service_id = $_POST['service_id'];
    $app_date = $_POST['appointment_date'];
    $app_time = $_POST['appointment_time'];
    $notes = trim($_POST['notes']);

    $stmt = $conn->prepare("UPDATE appointments SET service_id = ?, appointment_date = ?, appointment_time = ?, notes = ? WHERE id = ? AND user_id = ?");
    $stmt->bind_param("isssii", $service_id, $app_date, $app_time, $notes, $app_id, $user_id);
    if ($stmt->execute()) {
        $msg = "Appointment details updated successfully!";
    }
    $stmt->close();
    $edit_data = null;
}

// --- 3. ADMIN ONLY: APPROVE / STATUS CHANGE ---
if ($role === 'admin' && isset($_POST['update_status'])) {
    $app_id = $_POST['appointment_id'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE appointments SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $app_id);
    $stmt->execute();
    $stmt->close();
    $msg = "Appointment status updated!";
}

// --- 4. ADMIN ONLY: ADD SERVICES ---
if ($role === 'admin' && isset($_POST['add_service'])) {
    $stitle = trim($_POST['service_title']);
    $sdesc = trim($_POST['service_desc']);
    $sduration = $_POST['service_duration'];
    $sprice = $_POST['service_price'];

    $stmt = $conn->prepare("INSERT INTO services (title, description, duration_mins, price) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssid", $stitle, $sdesc, $sduration, $sprice);
    if ($stmt->execute()) {
        $msg = "New Service added to the system!";
    }
    $stmt->close();
}

// --- 5. DELETE APPOINTMENT ---
if (isset($_GET['delete_id'])) {
    $del_id = $_GET['delete_id'];
    if ($role === 'admin') {
        $stmt = $conn->prepare("DELETE FROM appointments WHERE id = ?");
        $stmt->bind_param("i", $del_id);
    } else {
        $stmt = $conn->prepare("DELETE FROM appointments WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $del_id, $user_id);
    }
    $stmt->execute();
    $stmt->close();
    header("Location: dashboard.php");
    exit();
}

// --- FETCH DATA ---
$services = $conn->query("SELECT * FROM services WHERE status = 'active'");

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Healthcare Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php"><i class="fa-solid fa-hospital-user text-primary me-2"></i>AppointmentHub</a>
        <div class="d-flex align-items-center">
            <span class="text-light me-3">Welcome, <strong><?php echo htmlspecialchars($username); ?></strong> (<span class="text-warning fw-bold"><?php echo ucfirst($role); ?></span>)</span>
            <a href="auth/logout.php" class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-right-from-bracket me-1"></i>Logout</a>
        </div>
    </div>
</nav>

<div class="container my-4">
    <?php if ($msg): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        
        <!-- LEFT COLUMN: CLIENT FORM OR ADMIN SERVICE FORM -->
        <div class="col-md-4">
            
            <!-- CLIENT FORM -->
            <?php if ($role === 'client'): ?>
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-primary text-white fw-bold">
                    <i class="fa-solid <?php echo $edit_data ? 'fa-pen-to-square' : 'fa-plus-circle'; ?> me-2"></i>
                    <?php echo $edit_data ? 'Edit Request' : 'Request Appointment'; ?>
                </div>
                <div class="card-body">
                    <form action="dashboard.php" method="POST">
                        <?php if ($edit_data): ?>
                            <input type="hidden" name="appointment_id" value="<?php echo $edit_data['id']; ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Select Medical Service</label>
                            <select name="service_id" class="form-select" required>
                                <?php 
                                $services->data_seek(0);
                                while($s = $services->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo $s['id']; ?>" <?php if($edit_data && $edit_data['service_id'] == $s['id']) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($s['title']); ?> (Rs. <?php echo number_format($s['price']); ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Preferred Date</label>
                            <input type="date" name="appointment_date" class="form-control" value="<?php echo $edit_data ? $edit_data['appointment_date'] : ''; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Preferred Time</label>
                            <input type="time" name="appointment_time" class="form-control" value="<?php echo $edit_data ? $edit_data['appointment_time'] : ''; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Patient Notes / Reason</label>
                            <textarea name="notes" class="form-control" rows="3" placeholder="Describe your health symptoms or reason for visit..." required><?php echo $edit_data ? htmlspecialchars($edit_data['notes']) : ''; ?></textarea>
                        </div>

                        <?php if ($edit_data): ?>
                            <button type="submit" name="update_appointment" class="btn btn-warning w-100 fw-bold">Update Request</button>
                            <a href="dashboard.php" class="btn btn-secondary w-100 mt-2">Cancel Edit</a>
                        <?php else: ?>
                            <button type="submit" name="book_appointment" class="btn btn-primary w-100 fw-bold">Submit Booking Request</button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            <?php endif; ?>

            <!-- ADMIN FORM -->
            <?php if ($role === 'admin'): ?>
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-dark text-white fw-bold">
                    <i class="fa-solid fa-list-plus me-2"></i>Add Medical Service
                </div>
                <div class="card-body">
                    <form action="dashboard.php" method="POST">
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Service Name</label>
                            <input type="text" name="service_title" class="form-control" placeholder="e.g. General Consultation" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Description</label>
                            <input type="text" name="service_desc" class="form-control" placeholder="Short service scope">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Duration (Mins)</label>
                                <input type="number" name="service_duration" class="form-control" value="30" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Price (PKR)</label>
                                <input type="number" step="0.01" name="service_price" class="form-control" placeholder="1500" required>
                            </div>
                        </div>
                        <button type="submit" name="add_service" class="btn btn-dark w-100 fw-bold">Add Service Option</button>
                    </form>
                </div>
            </div>
            <?php endif; ?>

        </div>

        <!-- RIGHT COLUMN: APPOINTMENTS TABLE -->
        <div class="col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center py-3">
                    <span><i class="fa-solid fa-list-check text-primary me-2"></i><?php echo ($role === 'admin') ? 'Incoming Patient Requests' : 'My Submitted Requests'; ?></span>
                    <span class="badge bg-secondary"><?php echo $appointments->num_rows; ?> Total</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <?php if ($role === 'admin'): ?><th>Patient</th><?php endif; ?>
                                <th>Service</th>
                                <th>Patient Notes</th>
                                <th>Date & Time</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($appointments->num_rows > 0): ?>
                                <?php while($row = $appointments->fetch_assoc()): ?>
                                <tr>
                                    <?php if ($role === 'admin'): ?>
                                        <td><strong><?php echo htmlspecialchars($row['username']); ?></strong></td>
                                    <?php endif; ?>

                                    <td>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($row['service_name']); ?></div>
                                        <small class="text-muted">Rs. <?php echo number_format($row['price']); ?></small>
                                    </td>

                                    <td>
                                        <small class="text-secondary"><?php echo htmlspecialchars($row['notes'] ?: 'N/A'); ?></small>
                                    </td>

                                    <td>
                                        <div class="small fw-semibold"><?php echo date('d M, Y', strtotime($row['appointment_date'])); ?></div>
                                        <small class="text-muted"><?php echo date('h:i A', strtotime($row['appointment_time'])); ?></small>
                                    </td>

                                    <td>
                                        <span class="badge bg-<?php 
                                            echo ($row['status'] == 'confirmed') ? 'success' : (($row['status'] == 'pending') ? 'warning text-dark' : (($row['status'] == 'completed') ? 'info' : 'danger')); 
                                        ?>"><?php echo ucfirst($row['status']); ?></span>
                                    </td>

                                    <td>
                                        <div class="d-flex align-items-center gap-1">
                                            <?php if ($role === 'admin'): ?>
                                                <form action="dashboard.php" method="POST" class="d-flex gap-1">
                                                    <input type="hidden" name="appointment_id" value="<?php echo $row['id']; ?>">
                                                    <select name="status" class="form-select form-select-sm" style="width: 110px;">
                                                        <option value="pending" <?php if($row['status']=='pending') echo 'selected'; ?>>Pending</option>
                                                        <option value="confirmed" <?php if($row['status']=='confirmed') echo 'selected'; ?>>Approve</option>
                                                        <option value="cancelled" <?php if($row['status']=='cancelled') echo 'selected'; ?>>Reject</option>
                                                        <option value="completed" <?php if($row['status']=='completed') echo 'selected'; ?>>Done</option>
                                                    </select>
                                                    <button type="submit" name="update_status" class="btn btn-sm btn-dark" title="Save Approval"><i class="fa-solid fa-check"></i></button>
                                                </form>
                                            <?php endif; ?>

                                            <?php if ($role === 'client'): ?>
                                                <a href="dashboard.php?edit_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-warning" title="Edit Request"><i class="fa-solid fa-pen"></i></a>
                                            <?php endif; ?>

                                            <a href="dashboard.php?delete_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this record?')" title="Delete"><i class="fa-solid fa-trash"></i></a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No appointment requests found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>