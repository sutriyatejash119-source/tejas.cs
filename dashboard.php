<?php
require_once 'auth.php';

function adminTableExists(mysqli $conn, string $table): bool
{
    $safeTable = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '{$safeTable}'");

    return $result !== false && $result->num_rows > 0;
}

function adminColumnExists(mysqli $conn, string $table, string $column): bool
{
    if (!adminTableExists($conn, $table)) {
        return false;
    }

    $safeColumn = $conn->real_escape_string($column);
    $result = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE '{$safeColumn}'");

    return $result !== false && $result->num_rows > 0;
}

function adminCount(mysqli $conn, string $table, ?string $where = null): int
{
    if (!adminTableExists($conn, $table)) {
        return 0;
    }

    $sql = "SELECT COUNT(*) AS count FROM `{$table}`";
    if ($where !== null) {
        $sql .= " WHERE {$where}";
    }

    $result = $conn->query($sql);

    return (int) ($result->fetch_assoc()['count'] ?? 0);
}

$currentAdmin = admin_require_login($conn);

// Get statistics
$total_users = adminCount($conn, 'register');
$total_hotels = adminCount($conn, 'hotels');
$total_bookings = adminCount($conn, 'bookings');
$total_offers = adminCount($conn, 'offers');
$total_reviews = adminTableExists($conn, 'reviews') ? adminCount($conn, 'reviews') : adminCount($conn, 'ratings');

$hasBookingStatus = adminColumnExists($conn, 'bookings', 'status');

// Get pending bookings
$pending_bookings = $hasBookingStatus ? adminCount($conn, 'bookings', "status = 'Pending'") : 0;
$confirmed_bookings = $hasBookingStatus ? adminCount($conn, 'bookings', "status = 'Confirmed'") : $total_bookings;

// Get recent bookings
$recent_bookings = adminTableExists($conn, 'bookings')
    ? $conn->query("SELECT * FROM bookings ORDER BY created_at DESC LIMIT 10")
    : false;

// Get recent users
$recent_users = adminTableExists($conn, 'register')
    ? $conn->query("SELECT * FROM register ORDER BY created_at DESC LIMIT 5")
    : false;

// Get total revenue (assuming average price per booking)
$revenueQuery = $hasBookingStatus
    ? "SELECT SUM(guests * 2000) AS revenue FROM bookings WHERE status = 'Confirmed'"
    : "SELECT SUM(guests * 2000) AS revenue FROM bookings";
$total_revenue = adminTableExists($conn, 'bookings')
    ? ($conn->query($revenueQuery)->fetch_assoc()['revenue'] ?? 0)
    : 0;

$adminUsername = $_SESSION['admin_username'] ?? ($_SESSION['admin_name'] ?? ($currentAdmin['name'] ?? 'Admin'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Hotel Management Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            background: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            width: 260px;
            z-index: 100;
            transition: all 0.3s;
        }
        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-header i {
            font-size: 50px;
            margin-bottom: 10px;
        }
        .sidebar-header h5 {
            font-weight: 600;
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
            font-size: 15px;
        }
        .sidebar-menu a:hover {
            background: rgba(255,255,255,0.1);
            padding-left: 35px;
        }
        .sidebar-menu a.active {
            background: rgba(255,255,255,0.2);
            border-left: 4px solid white;
        }
        .sidebar-menu i {
            margin-right: 12px;
            width: 20px;
        }
        .main-content {
            margin-left: 260px;
            padding: 20px;
        }
        .navbar-top {
            background: white;
            padding: 15px 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 25px;
        }
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            margin-bottom: 20px;
            border: none;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: white;
        }
        .stat-icon.primary { background: linear-gradient(135deg, #667eea, #764ba2); }
        .stat-icon.success { background: linear-gradient(135deg, #11998e, #38ef7d); }
        .stat-icon.warning { background: linear-gradient(135deg, #f093fb, #f5576c); }
        .stat-icon.info { background: linear-gradient(135deg, #4facfe, #00f2fe); }
        .stat-icon.danger { background: linear-gradient(135deg, #fa709a, #fee140); }
        .card-custom {
            border: none;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 25px;
        }
        .card-custom .card-header {
            background: white;
            border-bottom: 1px solid #eef2f7;
            padding: 15px 20px;
            font-weight: 600;
            border-radius: 15px 15px 0 0;
        }
        .table-custom {
            margin-bottom: 0;
        }
        .table-custom th {
            border-top: none;
            font-weight: 600;
            color: #555;
        }
        .badge-pending {
            background: #ffc107;
            color: #000;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
        }
        .badge-confirmed {
            background: #28a745;
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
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
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-hotel"></i>
            <h5>Hotel Admin</h5>
            <small>Management System</small>
        </div>
        <div class="sidebar-menu">
            <a href="dashboard.php" class="active">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="users.php">
                <i class="fas fa-users"></i> Users
            </a>
            <a href="hotels.php">
                <i class="fas fa-building"></i> Hotels
            </a>
            <a href="bookings.php">
                <i class="fas fa-calendar-check"></i> Bookings
            </a>
            <a href="offers.php">
                <i class="fas fa-tags"></i> Offers
            </a>
            <a href="reviews.php">
                <i class="fas fa-star"></i> Reviews
            </a>
            <a href="profile.php">
                <i class="fas fa-user-shield"></i> Profile
            </a>
            <a href="logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="navbar-top">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0">Welcome back, <?php echo htmlspecialchars($adminUsername); ?>!</h5>
                    <small class="text-muted"><?php echo date('l, F d, Y'); ?></small>
                </div>
                <div>
                    <span class="badge bg-success"><i class="fas fa-circle"></i> Online</span>
                </div>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Total Users</h6>
                            <h3 class="mb-0"><?php echo $total_users; ?></h3>
                        </div>
                        <div class="stat-icon primary">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Total Hotels</h6>
                            <h3 class="mb-0"><?php echo $total_hotels; ?></h3>
                        </div>
                        <div class="stat-icon success">
                            <i class="fas fa-hotel"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Total Bookings</h6>
                            <h3 class="mb-0"><?php echo $total_bookings; ?></h3>
                        </div>
                        <div class="stat-icon warning">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Total Revenue</h6>
                            <h3 class="mb-0">₹<?php echo number_format($total_revenue ?? 0); ?></h3>
                        </div>
                        <div class="stat-icon info">
                            <i class="fas fa-rupee-sign"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="text-muted mb-0">Booking Status</h6>
                    </div>
                    <canvas id="bookingChart" height="200"></canvas>
                    <div class="mt-3">
                        <div class="d-flex justify-content-between">
                            <span><i class="fas fa-clock text-warning"></i> Pending: <?php echo $pending_bookings; ?></span>
                            <span><i class="fas fa-check-circle text-success"></i> Confirmed: <?php echo $confirmed_bookings; ?></span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="text-muted mb-0">Quick Stats</h6>
                    </div>
                    <div class="row text-center">
                        <div class="col-4">
                            <h4><?php echo $total_offers; ?></h4>
                            <small class="text-muted">Active Offers</small>
                        </div>
                        <div class="col-4">
                            <h4><?php echo $total_reviews; ?></h4>
                            <small class="text-muted">Total Reviews</small>
                        </div>
                        <div class="col-4">
                            <h4><?php echo $confirmed_bookings; ?></h4>
                            <small class="text-muted">Confirmed Bookings</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recent Bookings -->
        <div class="card card-custom">
            <div class="card-header">
                <i class="fas fa-calendar-alt me-2"></i> Recent Bookings
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Hotel</th>
                                <th>Customer</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_bookings && $recent_bookings->num_rows > 0): ?>
                            <?php while($booking = $recent_bookings->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo $booking['id']; ?></td>
                                <td><?php echo htmlspecialchars($booking['hotel']); ?></td>
                                <td><?php echo htmlspecialchars($booking['full_name']); ?></td>
                                <td><?php echo date('d M Y', strtotime($booking['checkin'])); ?></td>
                                <td><?php echo date('d M Y', strtotime($booking['checkout'])); ?></td>
                                <td>
                                    <?php $bookingStatus = $booking['status'] ?? 'Confirmed'; ?>
                                    <span class="badge <?php echo $bookingStatus === 'Confirmed' ? 'badge-confirmed' : 'badge-pending'; ?>">
                                        <?php echo htmlspecialchars($bookingStatus); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="view-booking.php?id=<?php echo $booking['id']; ?>" class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No bookings found.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Recent Users -->
        <div class="card card-custom">
            <div class="card-header">
                <i class="fas fa-user-plus me-2"></i> Recent Registrations
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Registered On</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_users && $recent_users->num_rows > 0): ?>
                            <?php while($user = $recent_users->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['fullname']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo $user['phone']; ?></td>
                                <td><?php echo date('d M Y', strtotime($user['created_at'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">No users found.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Booking Status Chart
        const ctx = document.getElementById('bookingChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'Confirmed'],
                datasets: [{
                    data: [<?php echo $pending_bookings; ?>, <?php echo $confirmed_bookings; ?>],
                    backgroundColor: ['#ffc107', '#28a745'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    </script>
</body>
</html>
