<?php
require_once 'auth.php';

admin_require_login($conn);

$reviewsTable = null;
$reviewsTableCheck = $conn->query("SHOW TABLES LIKE 'reviews'");
if ($reviewsTableCheck !== false && $reviewsTableCheck->num_rows > 0) {
    $reviewsTable = 'reviews';
} else {
    $ratingsTableCheck = $conn->query("SHOW TABLES LIKE 'ratings'");
    if ($ratingsTableCheck !== false && $ratingsTableCheck->num_rows > 0) {
        $reviewsTable = 'ratings';
    }
}

// Handle delete
if($reviewsTable !== null && isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $conn->query("DELETE FROM {$reviewsTable} WHERE id = $id");
    header("Location: reviews.php");
    exit();
}

$reviews = $reviewsTable !== null
    ? $conn->query("SELECT * FROM {$reviewsTable} ORDER BY created_at DESC")
    : false;
$avg_rating = $reviewsTable !== null
    ? ($conn->query("SELECT AVG(CAST(rating AS DECIMAL(10,2))) AS avg FROM {$reviewsTable}")->fetch_assoc()['avg'] ?? 0)
    : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reviews Management - Hotel Admin</title>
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
        .rating-stars {
            color: #ffc107;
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
            <a href="bookings.php"><i class="fas fa-calendar-check"></i> Bookings</a>
            <a href="offers.php"><i class="fas fa-tags"></i> Offers</a>
            <a href="reviews.php" class="active"><i class="fas fa-star"></i> Reviews</a>
            <a href="profile.php"><i class="fas fa-user-shield"></i> Profile</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3>Reviews & Ratings</h3>
            <div class="alert alert-info mb-0">
                <strong>Average Rating:</strong> <?php echo number_format($avg_rating, 1); ?> / 5.0
                <span class="rating-stars">
                    <?php 
                    $full = floor($avg_rating);
                    for($i = 1; $i <= 5; $i++) {
                        if($i <= $full) {
                            echo '<i class="fas fa-star"></i>';
                        } elseif($i - 0.5 <= $avg_rating) {
                            echo '<i class="fas fa-star-half-alt"></i>';
                        } else {
                            echo '<i class="far fa-star"></i>';
                        }
                    }
                    ?>
                </span>
            </div>
        </div>
        
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table id="reviewsTable" class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Rating</th>
                                <th>Review</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($reviews && $reviews->num_rows > 0): ?>
                            <?php while($review = $reviews->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $review['id']; ?></td>
                                <td><?php echo htmlspecialchars($review['name']); ?></td>
                                <td>
                                    <span class="rating-stars">
                                        <?php 
                                        for($i = 1; $i <= 5; $i++) {
                                            if($i <= $review['rating']) {
                                                echo '<i class="fas fa-star"></i>';
                                            } else {
                                                echo '<i class="far fa-star"></i>';
                                            }
                                        }
                                        ?>
                                    </span>
                                    (<?php echo $review['rating']; ?>/5)
                                </td>
                                <td><?php echo substr(htmlspecialchars($review['review']), 0, 100); ?>...</td>
                                <td><?php echo date('d M Y', strtotime($review['created_at'])); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#viewReview<?php echo $review['id']; ?>">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <a href="?delete=<?php echo $review['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            
                            <!-- View Review Modal -->
                            <div class="modal fade" id="viewReview<?php echo $review['id']; ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Review Details</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p><strong>Name:</strong> <?php echo htmlspecialchars($review['name']); ?></p>
                                            <p><strong>Rating:</strong> 
                                                <span class="rating-stars">
                                                    <?php 
                                                    for($i = 1; $i <= 5; $i++) {
                                                        if($i <= $review['rating']) {
                                                            echo '<i class="fas fa-star"></i>';
                                                        } else {
                                                            echo '<i class="far fa-star"></i>';
                                                        }
                                                    }
                                                    ?>
                                                </span>
                                            </p>
                                            <p><strong>Review:</strong></p>
                                            <p><?php echo nl2br(htmlspecialchars($review['review'])); ?></p>
                                            <p><small class="text-muted">Posted on: <?php echo date('d M Y H:i', strtotime($review['created_at'])); ?></small></p>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">No reviews found.</td>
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
            $('#reviewsTable').DataTable();
        });
    </script>
</body>
</html>
