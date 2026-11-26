<?php
require_once 'auth.php';

admin_require_login($conn);

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$tableCheck = $conn->query("SHOW TABLES LIKE 'hotels'");
$hasHotelsTable = $tableCheck !== false && $tableCheck->num_rows > 0;
$error = '';
$hotel = null;

if ($hasHotelsTable && $id > 0) {
    $stmt = $conn->prepare('SELECT * FROM hotels WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $hotel = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if (!$hotel) {
    $error = 'Hotel not found.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $hotel) {
    $name = trim($_POST['name'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $price = (float) ($_POST['price'] ?? 0);
    $oldPrice = (float) ($_POST['old_price'] ?? 0);
    $discountPercent = (int) ($_POST['discount_percent'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $mainImage = trim($_POST['main_image'] ?? '');
    $facilities = trim($_POST['facilities'] ?? '');

    $stmt = $conn->prepare('UPDATE hotels SET name = ?, location = ?, price = ?, old_price = ?, discount_percent = ?, description = ?, main_image = ?, facilities = ? WHERE id = ?');
    $stmt->bind_param('ssddisssi', $name, $location, $price, $oldPrice, $discountPercent, $description, $mainImage, $facilities, $id);

    if ($stmt->execute()) {
        $stmt->close();
        header('Location: hotels.php');
        exit();
    }

    $error = 'Error: ' . $stmt->error;
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Hotel - Hotel Admin</title>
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
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .form-label {
            font-weight: 600;
        }
        label.error {
            display: block;
            width: 100%;
            margin-top: 6px;
            font-size: 13px;
            color: #dc3545;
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
            <a href="hotels.php" class="active"><i class="fas fa-building"></i> Hotels</a>
            <a href="bookings.php"><i class="fas fa-calendar-check"></i> Bookings</a>
            <a href="offers.php"><i class="fas fa-tags"></i> Offers</a>
            <a href="reviews.php"><i class="fas fa-star"></i> Reviews</a>
            <a href="profile.php"><i class="fas fa-user-shield"></i> Profile</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3>Edit Hotel</h3>
            <a href="hotels.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Hotels</a>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($hotel): ?>
        <div class="form-container">
            <form method="POST" id="editHotelForm" novalidate>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="hotelName" class="form-label">Hotel Name</label>
                        <input type="text" id="hotelName" name="name" class="form-control" value="<?php echo htmlspecialchars($hotel['name']); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="hotelLocation" class="form-label">Location</label>
                        <input type="text" id="hotelLocation" name="location" class="form-control" value="<?php echo htmlspecialchars($hotel['location']); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="hotelPrice" class="form-label">Price</label>
                        <input type="number" step="0.01" id="hotelPrice" name="price" class="form-control" value="<?php echo htmlspecialchars((string) $hotel['price']); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="hotelOldPrice" class="form-label">Old Price</label>
                        <input type="number" step="0.01" id="hotelOldPrice" name="old_price" class="form-control" value="<?php echo htmlspecialchars((string) $hotel['old_price']); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="hotelDiscount" class="form-label">Discount Percent</label>
                        <input type="number" id="hotelDiscount" name="discount_percent" class="form-control" value="<?php echo htmlspecialchars((string) $hotel['discount_percent']); ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="hotelImage" class="form-label">Main Image URL</label>
                        <input type="text" id="hotelImage" name="main_image" class="form-control" value="<?php echo htmlspecialchars($hotel['main_image']); ?>">
                    </div>
                    <div class="col-12 mb-3">
                        <label for="hotelDescription" class="form-label">Description</label>
                        <textarea id="hotelDescription" name="description" rows="4" class="form-control"><?php echo htmlspecialchars($hotel['description']); ?></textarea>
                    </div>
                    <div class="col-12 mb-3">
                        <label for="hotelFacilities" class="form-label">Facilities</label>
                        <input type="text" id="hotelFacilities" name="facilities" class="form-control" value="<?php echo htmlspecialchars($hotel['facilities']); ?>">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Hotel</button>
                    </div>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(function () {
            $('#editHotelForm').validate({
                errorElement: 'label',
                errorClass: 'error',
                validClass: 'is-valid',
                rules: {
                    name: {
                        required: true,
                        normalizer: function (value) {
                            return $.trim(value);
                        }
                    },
                    location: {
                        required: true,
                        normalizer: function (value) {
                            return $.trim(value);
                        }
                    },
                    price: {
                        required: true
                    },
                    old_price: {
                        required: true
                    }
                },
                messages: {
                    name: {
                        required: 'Hotel name is required.'
                    },
                    location: {
                        required: 'Location is required.'
                    },
                    price: {
                        required: 'Price is required.'
                    },
                    old_price: {
                        required: 'Old price is required.'
                    }
                },
                highlight: function (element) {
                    $(element).addClass('is-invalid').removeClass('is-valid');
                },
                unhighlight: function (element) {
                    $(element).removeClass('is-invalid').addClass('is-valid');
                },
                errorPlacement: function (error, element) {
                    error.insertAfter(element);
                }
            });
        });
    </script>
</body>
</html>
