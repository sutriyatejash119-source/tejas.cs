<?php
require_once 'auth.php';

admin_require_login($conn);

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$tableCheck = $conn->query("SHOW TABLES LIKE 'bookings'");
$hasBookingsTable = $tableCheck !== false && $tableCheck->num_rows > 0;
$statusColumnCheck = $hasBookingsTable ? $conn->query("SHOW COLUMNS FROM bookings LIKE 'status'") : false;
$hasStatusColumn = $statusColumnCheck !== false && $statusColumnCheck->num_rows > 0;
$error = '';
$booking = null;

if ($hasBookingsTable && $id > 0) {
    $stmt = $conn->prepare('SELECT * FROM bookings WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $booking = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if (!$booking) {
    $error = 'Booking not found.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Booking - Hotel Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            width: 260px;
        }
        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-menu {
            padding: 20px 0;
        }
        .sidebar-menu a {
            color: white;
            text-decoration: none;
            padding: 12px 25px;
            display: block;
            transition: all 0.3s;
        }
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background: rgba(255,255,255,0.1);
            padding-left: 35px;
        }
        .sidebar-menu i {
            margin-right: 12px;
        }
        .main-content {
            margin-left: 260px;
            padding: 20px;
        }
        .status-pill {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            background: #6c757d;
            color: white;
        }
        @media (max-width: 768px) {
            .sidebar {
                margin-left: -260px;
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-hotel fa-2x"></i>
            <h5 class="mt-2">Hotel Admin</h5>
        </div>
        <div class="sidebar-menu">
            <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="users.php"><i class="fas fa-users"></i> Users</a>
            <a href="hotels.php"><i class="fas fa-building"></i> Hotels</a>
            <a href="bookings.php" class="active"><i class="fas fa-calendar-check"></i> Bookings</a>
            <a href="offers.php"><i class="fas fa-tags"></i> Offers</a>
            <a href="reviews.php"><i class="fas fa-star"></i> Reviews</a>
            <a href="profile.php"><i class="fas fa-user-shield"></i> Profile</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3>Booking Details</h3>
            <a href="bookings.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Bookings</a>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php else: ?>
            <?php $bookingStatus = $hasStatusColumn ? ($booking['status'] ?? 'Pending') : 'Booked'; ?>
            <div class="card">
                <div class="card-body">
                    <table class="table table-striped">
                        <tr><th>Booking ID</th><td>#<?php echo $booking['id']; ?></td></tr>
                        <tr><th>Hotel</th><td><?php echo htmlspecialchars($booking['hotel']); ?></td></tr>
                        <tr><th>Full Name</th><td><?php echo htmlspecialchars($booking['full_name']); ?></td></tr>
                        <tr><th>Email</th><td><?php echo htmlspecialchars($booking['email']); ?></td></tr>
                        <tr><th>Phone</th><td><?php echo htmlspecialchars($booking['phone']); ?></td></tr>
                        <tr><th>Check In</th><td><?php echo htmlspecialchars($booking['checkin']); ?></td></tr>
                        <tr><th>Check Out</th><td><?php echo htmlspecialchars($booking['checkout']); ?></td></tr>
                        <tr><th>Guests</th><td><?php echo htmlspecialchars((string) $booking['guests']); ?></td></tr>
                        <tr><th>Room Type</th><td><?php echo htmlspecialchars($booking['room_type']); ?></td></tr>
                        <tr><th>Promo Code</th><td><?php echo htmlspecialchars($booking['promo_code'] ?? ''); ?></td></tr>
                        <tr><th>Status</th><td><span class="status-pill"><?php echo htmlspecialchars($bookingStatus); ?></span></td></tr>
                        <tr><th>Created At</th><td><?php echo htmlspecialchars($booking['created_at']); ?></td></tr>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
