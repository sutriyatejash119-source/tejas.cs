<?php
require_once __DIR__ . '/auth.php';

admin_require_login($conn);

function booking_table_exists(mysqli $conn, string $table): bool
{
    $safeTable = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '{$safeTable}'");

    return $result !== false && $result->num_rows > 0;
}

function booking_format_date(?string $value, string $format = 'd M Y'): string
{
    $trimmed = trim((string) $value);
    if ($trimmed === '') {
        return 'N/A';
    }

    $timestamp = strtotime($trimmed);

    return $timestamp !== false ? date($format, $timestamp) : $trimmed;
}

function booking_status_class(string $status): string
{
    $normalized = strtolower(trim($status));
    $allowed = ['pending', 'confirmed', 'cancelled'];

    return in_array($normalized, $allowed, true) ? 'status-' . $normalized : 'badge bg-secondary';
}

$hasBookingsTable = booking_table_exists($conn, 'bookings');
$statusColumnCheck = $hasBookingsTable ? $conn->query("SHOW COLUMNS FROM bookings LIKE 'status'") : false;
$hasStatusColumn = $statusColumnCheck !== false && $statusColumnCheck->num_rows > 0;
$bookingRows = [];

if ($hasBookingsTable && isset($_POST['update_status']) && $hasStatusColumn) {
    $bookingId = (int) ($_POST['booking_id'] ?? 0);
    $status = trim((string) ($_POST['status'] ?? ''));
    $allowedStatuses = ['Pending', 'Confirmed', 'Cancelled'];

    if ($bookingId > 0 && in_array($status, $allowedStatuses, true)) {
        $stmt = $conn->prepare('UPDATE bookings SET status = ? WHERE id = ?');
        if ($stmt) {
            $stmt->bind_param('si', $status, $bookingId);
            $stmt->execute();
            $stmt->close();
        }
    }

    header('Location: bookings.php');
    exit();
}

$bookings = $hasBookingsTable
    ? $conn->query('SELECT * FROM bookings ORDER BY created_at DESC, id DESC')
    : false;

if ($bookings !== false) {
    while ($row = $bookings->fetch_assoc()) {
        $bookingRows[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookings Management - Hotel Admin</title>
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
        .status-pending,
        .status-confirmed,
        .status-cancelled {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            display: inline-block;
        }
        .status-pending { background: #ffc107; color: #000; }
        .status-confirmed { background: #28a745; color: white; }
        .status-cancelled { background: #dc3545; color: white; }
        .action-buttons {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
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
        <div class="sidebar-header text-center p-4">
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
        <div class="navbar-top">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Bookings Management</h5>
                <span class="badge bg-primary">Total: <?php echo count($bookingRows); ?> Bookings</span>
            </div>
        </div>
        
        <div class="card card-custom">
            <div class="card-body">
                <div class="table-responsive">
                    <table id="bookingsTable" class="table table-bordered table-hover align-middle">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Hotel</th>
                                <th>Customer</th>
                                <th>Email</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Guests</th>
                                <th>Room Type</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($bookingRows)): ?>
                            <?php foreach ($bookingRows as $booking): ?>
                            <?php
                                $bookingId = (int) ($booking['id'] ?? 0);
                                $bookingStatus = trim((string) ($booking['status'] ?? '')) ?: 'Booked';
                                $statusClass = booking_status_class($bookingStatus);
                                $promoCode = trim((string) ($booking['promo_code'] ?? ''));
                            ?>
                            <tr>
                                <td><?php echo $bookingId; ?></td>
                                <td><?php echo htmlspecialchars($booking['hotel'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($booking['full_name'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($booking['email'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars(booking_format_date($booking['checkin'] ?? null)); ?></td>
                                <td><?php echo htmlspecialchars(booking_format_date($booking['checkout'] ?? null)); ?></td>
                                <td><?php echo (int) ($booking['guests'] ?? 0); ?></td>
                                <td><?php echo htmlspecialchars($booking['room_type'] ?? ''); ?></td>
                                <td>
                                    <span class="<?php echo htmlspecialchars($statusClass); ?>">
                                        <?php echo htmlspecialchars($bookingStatus); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-info view-booking-btn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#viewBookingModal"
                                            data-booking-id="<?php echo $bookingId; ?>"
                                            data-hotel="<?php echo htmlspecialchars($booking['hotel'] ?? '', ENT_QUOTES); ?>"
                                            data-full-name="<?php echo htmlspecialchars($booking['full_name'] ?? '', ENT_QUOTES); ?>"
                                            data-email="<?php echo htmlspecialchars($booking['email'] ?? '', ENT_QUOTES); ?>"
                                            data-phone="<?php echo htmlspecialchars($booking['phone'] ?? '', ENT_QUOTES); ?>"
                                            data-checkin="<?php echo htmlspecialchars(booking_format_date($booking['checkin'] ?? null), ENT_QUOTES); ?>"
                                            data-checkout="<?php echo htmlspecialchars(booking_format_date($booking['checkout'] ?? null), ENT_QUOTES); ?>"
                                            data-guests="<?php echo (int) ($booking['guests'] ?? 0); ?>"
                                            data-room-type="<?php echo htmlspecialchars($booking['room_type'] ?? '', ENT_QUOTES); ?>"
                                            data-promo-code="<?php echo htmlspecialchars($promoCode, ENT_QUOTES); ?>"
                                            data-status="<?php echo htmlspecialchars($bookingStatus, ENT_QUOTES); ?>"
                                            data-status-class="<?php echo htmlspecialchars($statusClass, ENT_QUOTES); ?>"
                                            data-created-at="<?php echo htmlspecialchars(booking_format_date($booking['created_at'] ?? null, 'd M Y H:i'), ENT_QUOTES); ?>"
                                            title="View Booking"
                                        >
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if ($hasStatusColumn): ?>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-warning update-booking-btn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#updateStatusModal"
                                            data-booking-id="<?php echo $bookingId; ?>"
                                            data-status="<?php echo htmlspecialchars($bookingStatus, ENT_QUOTES); ?>"
                                            title="Update Status"
                                        >
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center py-4 text-muted">
                                    <?php echo $hasBookingsTable ? 'No bookings found.' : 'Bookings table was not found in the database.'; ?>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="viewBookingModal" tabindex="-1" aria-labelledby="viewBookingModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewBookingModalLabel">Booking Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <table class="table">
                        <tr><th>Booking ID:</th><td id="viewBookingId">N/A</td></tr>
                        <tr><th>Hotel:</th><td id="viewBookingHotel">N/A</td></tr>
                        <tr><th>Full Name:</th><td id="viewBookingName">N/A</td></tr>
                        <tr><th>Email:</th><td id="viewBookingEmail">N/A</td></tr>
                        <tr><th>Phone:</th><td id="viewBookingPhone">N/A</td></tr>
                        <tr><th>Check In:</th><td id="viewBookingCheckin">N/A</td></tr>
                        <tr><th>Check Out:</th><td id="viewBookingCheckout">N/A</td></tr>
                        <tr><th>Guests:</th><td id="viewBookingGuests">N/A</td></tr>
                        <tr><th>Room Type:</th><td id="viewBookingRoomType">N/A</td></tr>
                        <tr id="viewBookingPromoRow" class="d-none"><th>Promo Code:</th><td id="viewBookingPromoCode">N/A</td></tr>
                        <tr><th>Status:</th><td><span id="viewBookingStatus" class="badge bg-secondary">N/A</span></td></tr>
                        <tr><th>Booking Date:</th><td id="viewBookingCreatedAt">N/A</td></tr>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <?php if ($hasStatusColumn): ?>
    <div class="modal fade" id="updateStatusModal" tabindex="-1" aria-labelledby="updateStatusModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="updateStatusModalLabel">Update Booking Status</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="booking_id" id="updateBookingId" value="">
                        <div class="mb-3">
                            <label for="updateBookingStatus" class="form-label">Status</label>
                            <select name="status" id="updateBookingStatus" class="form-select" required>
                                <option value="Pending">Pending</option>
                                <option value="Confirmed">Confirmed</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#bookingsTable').DataTable({
                pageLength: 10,
                order: [[0, 'desc']]
            });
        });

        document.querySelectorAll('.view-booking-btn').forEach(function(button) {
            button.addEventListener('click', function() {
                const promoCode = this.getAttribute('data-promo-code') || '';
                const promoRow = document.getElementById('viewBookingPromoRow');
                const statusElement = document.getElementById('viewBookingStatus');

                document.getElementById('viewBookingId').textContent = '#' + (this.getAttribute('data-booking-id') || 'N/A');
                document.getElementById('viewBookingHotel').textContent = this.getAttribute('data-hotel') || 'N/A';
                document.getElementById('viewBookingName').textContent = this.getAttribute('data-full-name') || 'N/A';
                document.getElementById('viewBookingEmail').textContent = this.getAttribute('data-email') || 'N/A';
                document.getElementById('viewBookingPhone').textContent = this.getAttribute('data-phone') || 'N/A';
                document.getElementById('viewBookingCheckin').textContent = this.getAttribute('data-checkin') || 'N/A';
                document.getElementById('viewBookingCheckout').textContent = this.getAttribute('data-checkout') || 'N/A';
                document.getElementById('viewBookingGuests').textContent = this.getAttribute('data-guests') || 'N/A';
                document.getElementById('viewBookingRoomType').textContent = this.getAttribute('data-room-type') || 'N/A';
                document.getElementById('viewBookingCreatedAt').textContent = this.getAttribute('data-created-at') || 'N/A';

                statusElement.textContent = this.getAttribute('data-status') || 'N/A';
                statusElement.className = this.getAttribute('data-status-class') || 'badge bg-secondary';

                if (promoCode !== '') {
                    document.getElementById('viewBookingPromoCode').textContent = promoCode;
                    promoRow.classList.remove('d-none');
                } else {
                    document.getElementById('viewBookingPromoCode').textContent = 'N/A';
                    promoRow.classList.add('d-none');
                }
            });
        });

        document.querySelectorAll('.update-booking-btn').forEach(function(button) {
            button.addEventListener('click', function() {
                document.getElementById('updateBookingId').value = this.getAttribute('data-booking-id') || '';
                document.getElementById('updateBookingStatus').value = this.getAttribute('data-status') || 'Pending';
            });
        });
    </script>
</body>
</html>
