<?php
require_once 'auth.php';

admin_require_login($conn);

$success = '';
$error = '';
$tableCheck = $conn->query("SHOW TABLES LIKE 'hotels'");
$hasHotelsTable = $tableCheck !== false && $tableCheck->num_rows > 0;

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!$hasHotelsTable) {
        $error = 'Hotels table not found. Please import the hotel schema first.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $price = (float) ($_POST['price'] ?? 0);
        $old_price = (float) ($_POST['old_price'] ?? 0);
        $discount_percent = (int) ($_POST['discount_percent'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $facilities = trim($_POST['facilities'] ?? '');
        $main_image = trim($_POST['main_image'] ?? '');

        $sql = "INSERT INTO hotels (name, location, price, old_price, discount_percent, description, main_image, facilities) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssddisss", $name, $location, $price, $old_price, $discount_percent, $description, $main_image, $facilities);
    
        if($stmt->execute()) {
            $success = "Hotel added successfully!";
            echo "<script>setTimeout(function(){ window.location.href = 'hotels.php'; }, 1500);</script>";
        } else {
            $error = "Error: " . $stmt->error;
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
    <title>Add Hotel - Hotel Admin</title>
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
        .validation-text {
            font-size: 13px;
            margin-top: 6px;
            display: none;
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
            <h3>Add New Hotel</h3>
            <a href="hotels.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Hotels
            </a>
        </div>
        
        <?php if($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="form-container">
            <form method="POST" action="" id="addHotelForm" novalidate>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="hotelName" class="form-label">Hotel Name *</label>
                        <input type="text" id="hotelName" name="name" class="form-control" data-validation="required min" data-min="3" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                        <span class="validation-text text-danger" id="name_error"></span>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="hotelLocation" class="form-label">Location *</label>
                        <input type="text" id="hotelLocation" name="location" class="form-control" data-validation="required min" data-min="3" value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>" required>
                        <span class="validation-text text-danger" id="location_error"></span>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="hotelPrice" class="form-label">Price per Night (Rs) *</label>
                        <input type="number" step="0.01" min="1" id="hotelPrice" name="price" class="form-control" data-validation="required" value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>" required>
                        <span class="validation-text text-danger" id="price_error"></span>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="hotelOldPrice" class="form-label">Old Price (Rs) *</label>
                        <input type="number" step="0.01" min="1" id="hotelOldPrice" name="old_price" class="form-control" data-validation="required" value="<?php echo htmlspecialchars($_POST['old_price'] ?? ''); ?>" required>
                        <span class="validation-text text-danger" id="old_price_error"></span>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="hotelDiscount" class="form-label">Discount Percent (%)</label>
                        <input type="number" min="0" max="100" id="hotelDiscount" name="discount_percent" class="form-control" value="<?php echo htmlspecialchars($_POST['discount_percent'] ?? '0'); ?>">
                        <span class="validation-text text-danger" id="discount_percent_error"></span>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="hotelImage" class="form-label">Main Image URL</label>
                        <input type="text" id="hotelImage" name="main_image" class="form-control" value="<?php echo htmlspecialchars($_POST['main_image'] ?? ''); ?>" placeholder="https://example.com/image.jpg">
                        <span class="validation-text text-danger" id="main_image_error"></span>
                    </div>
                    <div class="col-12 mb-3">
                        <label for="hotelDescription" class="form-label">Description</label>
                        <textarea id="hotelDescription" name="description" rows="4" class="form-control" data-validation="min" data-min="20"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                        <span class="validation-text text-danger" id="description_error"></span>
                    </div>
                    <div class="col-12 mb-3">
                        <label for="hotelFacilities" class="form-label">Facilities (comma separated)</label>
                        <input type="text" id="hotelFacilities" name="facilities" class="form-control" value="<?php echo htmlspecialchars($_POST['facilities'] ?? ''); ?>" placeholder="Free WiFi, Swimming Pool, Restaurant, etc.">
                        <span class="validation-text text-danger" id="facilities_error"></span>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Add Hotel
                        </button>
                        <button type="reset" class="btn btn-secondary">Reset</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../user/validate.js"></script>
    <script>
        $(function () {
            function setFieldState($field, message) {
                const errorId = '#' + $field.attr('name') + '_error';

                if (message) {
                    $(errorId).text(message).show();
                    $field.addClass('is-invalid').removeClass('is-valid');
                    return false;
                }

                $(errorId).text('').hide();
                if ($field.val().trim() !== '') {
                    $field.removeClass('is-invalid').addClass('is-valid');
                } else {
                    $field.removeClass('is-invalid is-valid');
                }
                return true;
            }

            function isValidUrl(value) {
                try {
                    const url = new URL(value);
                    return url.protocol === 'http:' || url.protocol === 'https:';
                } catch (e) {
                    return false;
                }
            }

            function validatePriceFields() {
                const $price = $('#hotelPrice');
                const $oldPrice = $('#hotelOldPrice');
                const priceValue = parseFloat($price.val());
                const oldPriceValue = parseFloat($oldPrice.val());
                let priceValid = true;
                let oldPriceValid = true;

                if ($price.val().trim() !== '' && (isNaN(priceValue) || priceValue <= 0)) {
                    priceValid = setFieldState($price, 'Price per night must be greater than 0.');
                } else {
                    priceValid = setFieldState($price, '');
                }

                if ($oldPrice.val().trim() !== '' && (isNaN(oldPriceValue) || oldPriceValue <= 0)) {
                    oldPriceValid = setFieldState($oldPrice, 'Old price must be greater than 0.');
                } else if (!isNaN(priceValue) && !isNaN(oldPriceValue) && oldPriceValue < priceValue) {
                    oldPriceValid = setFieldState($oldPrice, 'Old price should be greater than or equal to price per night.');
                } else {
                    oldPriceValid = setFieldState($oldPrice, '');
                }

                return priceValid && oldPriceValid;
            }

            function validateDiscountField() {
                const $discount = $('#hotelDiscount');
                const value = $discount.val().trim();

                if (value === '') {
                    $discount.val('0');
                    return setFieldState($discount, '');
                }

                const numericValue = parseInt(value, 10);
                if (isNaN(numericValue) || numericValue < 0 || numericValue > 100) {
                    return setFieldState($discount, 'Discount percent must be between 0 and 100.');
                }

                return setFieldState($discount, '');
            }

            function validateImageField() {
                const $image = $('#hotelImage');
                const value = $image.val().trim();

                if (value === '') {
                    return setFieldState($image, '');
                }

                if (!isValidUrl(value)) {
                    return setFieldState($image, 'Please enter a valid image URL starting with http:// or https://');
                }

                if (!/\.(jpg|jpeg|png|webp|gif)(\?.*)?$/i.test(value)) {
                    return setFieldState($image, 'Image URL should end with jpg, jpeg, png, webp, or gif.');
                }

                return setFieldState($image, '');
            }

            function validateFacilitiesField() {
                const $facilities = $('#hotelFacilities');
                const value = $facilities.val().trim();

                if (value === '') {
                    return setFieldState($facilities, '');
                }

                const items = value.split(',').map(function (item) {
                    return item.trim();
                }).filter(function (item) {
                    return item !== '';
                });

                if (items.length === 0) {
                    return setFieldState($facilities, 'Please enter at least one facility or leave the field empty.');
                }

                if (items.length !== value.split(',').length) {
                    return setFieldState($facilities, 'Remove extra commas and keep facilities comma separated.');
                }

                return setFieldState($facilities, '');
            }

            $('#hotelPrice, #hotelOldPrice').on('input change blur', validatePriceFields);
            $('#hotelDiscount').on('input change blur', validateDiscountField);
            $('#hotelImage').on('input change blur', validateImageField);
            $('#hotelFacilities').on('input change blur', validateFacilitiesField);

            $('#addHotelForm').on('submit', function (e) {
                const isPriceValid = validatePriceFields();
                const isDiscountValid = validateDiscountField();
                const isImageValid = validateImageField();
                const isFacilitiesValid = validateFacilitiesField();

                if (!isPriceValid || !isDiscountValid || !isImageValid || !isFacilitiesValid) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>
