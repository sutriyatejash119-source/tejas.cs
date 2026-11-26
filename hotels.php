<?php
require_once 'auth.php';

admin_require_login($conn);

$tableCheck = $conn->query("SHOW TABLES LIKE 'hotels'");
$hasHotelsTable = $tableCheck !== false && $tableCheck->num_rows > 0;

$bookingsTableCheck = $conn->query("SHOW TABLES LIKE 'bookings'");
$hasBookingsTable = $bookingsTableCheck !== false && $bookingsTableCheck->num_rows > 0;
$statusColumnCheck = $hasBookingsTable ? $conn->query("SHOW COLUMNS FROM bookings LIKE 'status'") : false;
$hasBookingStatus = $statusColumnCheck !== false && $statusColumnCheck->num_rows > 0;

if ($hasHotelsTable) {
    $hotelQuery = "
        SELECT
            hotels.*,
            COUNT(bookings.id) AS total_bookings,
            COALESCE(SUM(bookings.guests), 0) AS total_booked_persons
        FROM hotels
    ";

    if ($hasBookingsTable) {
        $bookingJoinCondition = 'bookings.hotel COLLATE utf8mb4_general_ci = hotels.name COLLATE utf8mb4_general_ci';
        if ($hasBookingStatus) {
            $bookingJoinCondition .= " AND bookings.status <> 'Cancelled'";
        }

        $hotelQuery .= " LEFT JOIN bookings ON {$bookingJoinCondition}";
    }

    $hotelQuery .= "
        GROUP BY hotels.id
        ORDER BY hotels.created_at DESC
    ";

    $hotels = $conn->query($hotelQuery);
} else {
    $hotels = false;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotels Management - Hotel Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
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
        .navbar-top {
            background: white;
            padding: 15px 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 25px;
        }
        .card-custom {
            border: none;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .hotel-image {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }
        .btn-add {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            padding: 10px 20px;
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
            <a href="hotels.php" class="active"><i class="fas fa-building"></i> Hotels</a>
            <a href="bookings.php"><i class="fas fa-calendar-check"></i> Bookings</a>
            <a href="offers.php"><i class="fas fa-tags"></i> Offers</a>
            <a href="reviews.php"><i class="fas fa-star"></i> Reviews</a>
            <a href="profile.php"><i class="fas fa-user-shield"></i> Profile</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="navbar-top">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Hotels Management</h5>
                <a href="add-hotel.php" class="btn btn-primary btn-add">
                    <i class="fas fa-plus"></i> Add New Hotel
                </a>
            </div>
        </div>
        
        <div class="card card-custom">
            <div class="card-body">
                <div class="table-responsive">
                    <table id="hotelsTable" class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Image</th>
                                <th>Hotel Name</th>
                                <th>Location</th>
                                <th>Price/Night</th>
                                <th>Old Price</th>
                                <th>Discount</th>
                                <th>Booked Persons</th>
                                <th>Total Bookings</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($hotels && $hotels->num_rows > 0): ?>
                            <?php while($hotel = $hotels->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $hotel['id']; ?></td>
                                <td>
                                    <?php if($hotel['main_image']): ?>
                                        <img src="<?php echo $hotel['main_image']; ?>" class="hotel-image" alt="<?php echo $hotel['name']; ?>">
                                    <?php else: ?>
                                        <i class="fas fa-hotel fa-2x text-secondary"></i>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($hotel['name']); ?></td>
                                <td><?php echo htmlspecialchars($hotel['location']); ?></td>
                                <td>₹<?php echo number_format($hotel['price'], 2); ?></td>
                                <td>₹<?php echo number_format($hotel['old_price'], 2); ?></td>
                                <td><span class="badge bg-success"><?php echo $hotel['discount_percent']; ?>% OFF</span></td>
                                <td>
                                    <span class="badge bg-info text-dark">
                                        <?php echo (int) ($hotel['total_booked_persons'] ?? 0); ?> Person(s)
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-primary">
                                        <?php echo (int) ($hotel['total_bookings'] ?? 0); ?> Booking(s)
                                    </span>
                                </td>
                                <td>
                                    <a href="edit-hotel.php?id=<?php echo $hotel['id']; ?>" class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="delete-hotel.php?id=<?php echo $hotel['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center py-4 text-muted">No hotels found.</td>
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
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#hotelsTable').DataTable();
        });
    </script>
</body>
</html>
