<?php
require_once 'auth.php';

admin_require_login($conn);

$error = '';
$tableCheck = $conn->query("SHOW TABLES LIKE 'offers'");
$hasOffersTable = $tableCheck !== false && $tableCheck->num_rows > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$hasOffersTable) {
        $error = 'Offers table not found. Please import the schema first.';
    } else {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $discountText = trim($_POST['discount_text'] ?? '');
        $oldPrice = (float) ($_POST['old_price'] ?? 0);
        $newPrice = (float) ($_POST['new_price'] ?? 0);
        $promoCode = trim($_POST['promo_code'] ?? '');
        $imageUrl = trim($_POST['image_url'] ?? '');

        $stmt = $conn->prepare('INSERT INTO offers (title, description, discount_text, old_price, new_price, promo_code, image_url) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('sssddss', $title, $description, $discountText, $oldPrice, $newPrice, $promoCode, $imageUrl);

        if ($stmt->execute()) {
            $stmt->close();
            header('Location: offers.php');
            exit();
        }

        $error = 'Error: ' . $stmt->error;
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Offer - Hotel Admin</title>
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
            <a href="hotels.php"><i class="fas fa-building"></i> Hotels</a>
            <a href="bookings.php"><i class="fas fa-calendar-check"></i> Bookings</a>
            <a href="offers.php" class="active"><i class="fas fa-tags"></i> Offers</a>
            <a href="reviews.php"><i class="fas fa-star"></i> Reviews</a>
            <a href="profile.php"><i class="fas fa-user-shield"></i> Profile</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3>Add New Offer</h3>
            <a href="offers.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Offers</a>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST" id="addOfferForm" novalidate>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="offerTitle" class="form-label">Title *</label>
                        <input type="text" id="offerTitle" name="title" class="form-control" data-validation="required min max" data-min="3" data-max="100" value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" required>
                        <span class="validation-text text-danger" id="title_error"></span>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="promoCode" class="form-label">Promo Code</label>
                        <input type="text" id="promoCode" name="promo_code" class="form-control" data-validation="max" data-max="20" value="<?php echo htmlspecialchars($_POST['promo_code'] ?? ''); ?>" placeholder="SUMMER20">
                        <span class="validation-text text-danger" id="promo_code_error"></span>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="discountText" class="form-label">Discount Text</label>
                        <input type="text" id="discountText" name="discount_text" class="form-control" value="<?php echo htmlspecialchars($_POST['discount_text'] ?? ''); ?>" placeholder="20% OFF">
                        <span class="validation-text text-danger" id="discount_text_error"></span>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="imageUrl" class="form-label">Image URL</label>
                        <input type="text" id="imageUrl" name="image_url" class="form-control" value="<?php echo htmlspecialchars($_POST['image_url'] ?? ''); ?>" placeholder="https://example.com/offer.jpg">
                        <span class="validation-text text-danger" id="image_url_error"></span>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="oldPrice" class="form-label">Old Price *</label>
                        <input type="number" step="0.01" min="0.01" id="oldPrice" name="old_price" class="form-control" data-validation="required" value="<?php echo htmlspecialchars($_POST['old_price'] ?? ''); ?>" required>
                        <span class="validation-text text-danger" id="old_price_error"></span>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="newPrice" class="form-label">New Price *</label>
                        <input type="number" step="0.01" min="0.01" id="newPrice" name="new_price" class="form-control" data-validation="required" value="<?php echo htmlspecialchars($_POST['new_price'] ?? ''); ?>" required>
                        <span class="validation-text text-danger" id="new_price_error"></span>
                    </div>
                    <div class="col-12 mb-3">
                        <label for="offerDescription" class="form-label">Description *</label>
                        <textarea id="offerDescription" name="description" rows="4" class="form-control" data-validation="required min max" data-min="15" data-max="500" required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                        <span class="validation-text text-danger" id="description_error"></span>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Offer</button>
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

            function validateTitle() {
                const $field = $('#offerTitle');
                const value = $field.val().trim();

                if (value === '') {
                    return setFieldState($field, 'Title is required.');
                }
                if (value.length < 3) {
                    return setFieldState($field, 'Title must be at least 3 characters long.');
                }
                if (value.length > 100) {
                    return setFieldState($field, 'Title must be less than 100 characters.');
                }

                return setFieldState($field, '');
            }

            function validatePromoCode() {
                const $field = $('#promoCode');
                const value = $field.val().trim();

                if (value === '') {
                    return setFieldState($field, '');
                }
                if (!/^[A-Za-z0-9_-]{4,20}$/.test(value)) {
                    return setFieldState($field, 'Promo code must be 4 to 20 characters using letters, numbers, hyphens, or underscores.');
                }

                return setFieldState($field, '');
            }

            function validateDiscountText() {
                const $field = $('#discountText');
                return setFieldState($field, '');
            }

            function validateImageUrl() {
                const $field = $('#imageUrl');
                const value = $field.val().trim();

                if (value === '') {
                    return setFieldState($field, '');
                }
                if (!isValidUrl(value)) {
                    return setFieldState($field, 'Please enter a valid image URL starting with http:// or https://');
                }
                if (!/\.(jpg|jpeg|png|webp|gif|svg)(\?.*)?$/i.test(value)) {
                    return setFieldState($field, 'Image URL should end with jpg, jpeg, png, webp, gif, or svg.');
                }

                return setFieldState($field, '');
            }

            function validatePrices() {
                const $oldPrice = $('#oldPrice');
                const $newPrice = $('#newPrice');
                const oldValue = parseFloat($oldPrice.val());
                const newValue = parseFloat($newPrice.val());
                let oldValid = true;
                let newValid = true;

                if ($oldPrice.val().trim() === '') {
                    oldValid = setFieldState($oldPrice, 'Old price is required.');
                } else if (isNaN(oldValue) || oldValue <= 0) {
                    oldValid = setFieldState($oldPrice, 'Old price must be greater than 0.');
                } else {
                    oldValid = setFieldState($oldPrice, '');
                }

                if ($newPrice.val().trim() === '') {
                    newValid = setFieldState($newPrice, 'New price is required.');
                } else if (isNaN(newValue) || newValue <= 0) {
                    newValid = setFieldState($newPrice, 'New price must be greater than 0.');
                } else {
                    newValid = setFieldState($newPrice, '');
                }

                return oldValid && newValid;
            }

            function validateDescription() {
                const $field = $('#offerDescription');
                const value = $field.val().trim();

                if (value === '') {
                    return setFieldState($field, 'Description is required.');
                }
                if (value.length < 15) {
                    return setFieldState($field, 'Description must be at least 15 characters long.');
                }
                if (value.length > 500) {
                    return setFieldState($field, 'Description must be less than 500 characters.');
                }

                return setFieldState($field, '');
            }

            $('#offerTitle').on('input blur', validateTitle);
            $('#promoCode').on('input blur', validatePromoCode);
            $('#discountText').on('input blur', validateDiscountText);
            $('#imageUrl').on('input blur', validateImageUrl);
            $('#oldPrice, #newPrice').on('input change blur', validatePrices);
            $('#offerDescription').on('input blur', validateDescription);

            $('#addOfferForm').on('submit', function (e) {
                const isFormValid = [
                    validateTitle(),
                    validatePromoCode(),
                    validateDiscountText(),
                    validateImageUrl(),
                    validatePrices(),
                    validateDescription()
                ].every(Boolean);

                if (!isFormValid) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>
