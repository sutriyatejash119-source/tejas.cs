<?php
require_once 'auth.php';

admin_require_login($conn);

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$tableCheck = $conn->query("SHOW TABLES LIKE 'offers'");
$hasOffersTable = $tableCheck !== false && $tableCheck->num_rows > 0;
$error = '';
$offer = null;

if ($hasOffersTable && $id > 0) {
    $stmt = $conn->prepare('SELECT * FROM offers WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $offer = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if (!$offer) {
    $error = 'Offer not found.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $offer) {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $discountText = trim($_POST['discount_text'] ?? '');
    $oldPrice = (float) ($_POST['old_price'] ?? 0);
    $newPrice = (float) ($_POST['new_price'] ?? 0);
    $promoCode = trim($_POST['promo_code'] ?? '');
    $imageUrl = trim($_POST['image_url'] ?? '');

    $stmt = $conn->prepare('UPDATE offers SET title = ?, description = ?, discount_text = ?, old_price = ?, new_price = ?, promo_code = ?, image_url = ? WHERE id = ?');
    $stmt->bind_param('sssddssi', $title, $description, $discountText, $oldPrice, $newPrice, $promoCode, $imageUrl, $id);

    if ($stmt->execute()) {
        $stmt->close();
        header('Location: offers.php');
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
    <title>Edit Offer - Hotel Admin</title>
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
            <h3>Edit Offer</h3>
            <a href="offers.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Offers</a>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($offer): ?>
        <div class="form-container">
            <form method="POST" id="editOfferForm" novalidate>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="offerTitle" class="form-label">Title</label>
                        <input type="text" id="offerTitle" name="title" class="form-control" value="<?php echo htmlspecialchars($offer['title']); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="promoCode" class="form-label">Promo Code</label>
                        <input type="text" id="promoCode" name="promo_code" class="form-control" value="<?php echo htmlspecialchars($offer['promo_code']); ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="discountText" class="form-label">Discount Text</label>
                        <input type="text" id="discountText" name="discount_text" class="form-control" value="<?php echo htmlspecialchars($offer['discount_text']); ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="imageUrl" class="form-label">Image URL</label>
                        <input type="text" id="imageUrl" name="image_url" class="form-control" value="<?php echo htmlspecialchars($offer['image_url']); ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="oldPrice" class="form-label">Old Price</label>
                        <input type="number" step="0.01" id="oldPrice" name="old_price" class="form-control" value="<?php echo htmlspecialchars((string) $offer['old_price']); ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="newPrice" class="form-label">New Price</label>
                        <input type="number" step="0.01" id="newPrice" name="new_price" class="form-control" value="<?php echo htmlspecialchars((string) $offer['new_price']); ?>">
                    </div>
                    <div class="col-12 mb-3">
                        <label for="offerDescription" class="form-label">Description</label>
                        <textarea id="offerDescription" name="description" rows="4" class="form-control"><?php echo htmlspecialchars($offer['description']); ?></textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Offer</button>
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
            $('#editOfferForm').validate({
                errorElement: 'label',
                errorClass: 'error',
                validClass: 'is-valid',
                rules: {
                    title: {
                        required: true,
                        normalizer: function (value) {
                            return $.trim(value);
                        }
                    },
                    image_url: {
                        required: true,
                        normalizer: function (value) {
                            return $.trim(value);
                        }
                    },
                    description: {
                        required: true,
                        normalizer: function (value) {
                            return $.trim(value);
                        }
                    }
                },
                messages: {
                    title: {
                        required: 'Title is required.'
                    },
                    image_url: {
                        required: 'Image URL is required.'
                    },
                    description: {
                        required: 'Description is required.'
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
