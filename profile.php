<?php
require_once '../config/db.php';

$db = new Database();
$conn = $db->connect();

function adminTableExists(mysqli $conn, string $table): bool
{
    $safeTable = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '{$safeTable}'");

    return $result !== false && $result->num_rows > 0;
}

function adminCount(mysqli $conn, string $table): int
{
    if (!adminTableExists($conn, $table)) {
        return 0;
    }

    $result = $conn->query("SELECT COUNT(*) AS count FROM `{$table}`");

    return (int) ($result->fetch_assoc()['count'] ?? 0);
}

function ensureAdminsTable(mysqli $conn): bool
{
    return $conn->query("
        CREATE TABLE IF NOT EXISTS admins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('super_admin', 'admin', 'manager') DEFAULT 'admin',
            profile_picture VARCHAR(255) DEFAULT NULL,
            last_login TIMESTAMP NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ") !== false;
}

function getAdminByIdOrEmail(mysqli $conn, int $adminId, string $adminEmail): ?array
{
    if (!adminTableExists($conn, 'admins')) {
        return null;
    }

    if ($adminId > 0) {
        $stmt = $conn->prepare("SELECT * FROM admins WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $adminId);
    } else {
        $stmt = $conn->prepare("SELECT * FROM admins WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $adminEmail);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return $row ?: null;
}

function bootstrapAdminAccount(mysqli $conn, string $name, string $email, string $password, string $role = 'super_admin'): ?array
{
    if (!ensureAdminsTable($conn)) {
        return null;
    }

    $existing = getAdminByIdOrEmail($conn, 0, $email);
    if ($existing) {
        return $existing;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO admins (name, email, password, role, last_login) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param('ssss', $name, $email, $hash, $role);
    $saved = $stmt->execute();
    $stmt->close();

    if (!$saved) {
        return null;
    }

    return getAdminByIdOrEmail($conn, (int) $conn->insert_id, $email);
}

function adminProfileImageUrl(?string $path): ?string
{
    if (!$path) {
        return null;
    }

    if (
        preg_match('/^(https?:)?\/\//i', $path) === 1 ||
        substr($path, 0, 3) === '../' ||
        substr($path, 0, 2) === './'
    ) {
        return $path;
    }

    return '../uploads/admins/' . rawurlencode(basename($path));
}

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

$defaultAdminEmail = 'admin@hotel.com';
$defaultAdminPassword = 'admin123';
$adminId = (int) ($_SESSION['admin_id'] ?? 0);
$adminName = $_SESSION['admin_name'] ?? ($_SESSION['admin_username'] ?? 'Administrator');
$adminEmail = $_SESSION['admin_email'] ?? 'admin@hotel.com';
$adminRole = 'Administrator';
$adminCreatedAt = null;
$adminLastLogin = null;
$adminProfilePicture = null;
$alertSuccess = '';
$alertError = '';

ensureAdminsTable($conn);
$adminRow = getAdminByIdOrEmail($conn, $adminId, $adminEmail);

if (!$adminRow && $adminEmail === $defaultAdminEmail) {
    $adminRow = bootstrapAdminAccount($conn, $adminName, $adminEmail, $defaultAdminPassword);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (!$adminRow) {
        $alertError = 'Admin account record could not be found. Please log in again.';
    } elseif ($action === 'update_profile') {
        $newName = trim($_POST['name'] ?? '');
        $newEmail = trim($_POST['email'] ?? '');
        $newProfilePicture = $adminRow['profile_picture'] ?? null;
        $allowedExtensions = ['jpg', 'jpeg', 'png'];

        if (strlen($newName) < 3) {
            $alertError = 'Full name must be at least 3 characters.';
        } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            $alertError = 'Please enter a valid email address.';
        } else {
            $stmt = $conn->prepare("SELECT id FROM admins WHERE email = ? AND id != ? LIMIT 1");
            $stmt->bind_param('si', $newEmail, $adminRow['id']);
            $stmt->execute();
            $duplicate = $stmt->get_result();
            $exists = $duplicate && $duplicate->num_rows > 0;
            $stmt->close();

            if ($exists) {
                $alertError = 'That email address is already in use.';
            } else {
                if (isset($_FILES['profile_picture']) && is_array($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE) {
                    if ($_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
                        $alertError = 'Profile image upload failed. Please try again.';
                    } else {
                        $extension = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));

                        $imageInfo = @getimagesize($_FILES['profile_picture']['tmp_name']);

                        if (!in_array($extension, $allowedExtensions, true)) {
                            $alertError = 'Only JPG, JPEG, and PNG images are allowed.';
                        } elseif ($imageInfo === false) {
                            $alertError = 'Please upload a valid image file.';
                        } elseif (($_FILES['profile_picture']['size'] ?? 0) > (2 * 1024 * 1024)) {
                            $alertError = 'Profile picture must be smaller than 2 MB.';
                        } else {
                            $uploadDir = dirname(__DIR__) . '/uploads/admins';

                            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0777, true) && !is_dir($uploadDir)) {
                                $alertError = 'Could not prepare the upload folder.';
                            } else {
                                $safeBaseName = preg_replace('/[^A-Za-z0-9_-]/', '_', pathinfo($_FILES['profile_picture']['name'], PATHINFO_FILENAME));
                                $newProfilePicture = time() . '_' . $safeBaseName . '.' . $extension;
                                $uploadPath = $uploadDir . '/' . $newProfilePicture;

                                if (!move_uploaded_file($_FILES['profile_picture']['tmp_name'], $uploadPath)) {
                                    $alertError = 'Could not save the uploaded image.';
                                }
                            }
                        }
                    }
                }

                if ($alertError === '') {
                    $stmt = $conn->prepare("UPDATE admins SET name = ?, email = ?, profile_picture = ? WHERE id = ?");
                    $stmt->bind_param('sssi', $newName, $newEmail, $newProfilePicture, $adminRow['id']);
                    $updated = $stmt->execute();
                    $stmt->close();
                } else {
                    $updated = false;
                }

                if ($updated) {
                    $_SESSION['admin_name'] = $newName;
                    $_SESSION['admin_username'] = $newName;
                    $_SESSION['admin_email'] = $newEmail;
                    $alertSuccess = 'Profile updated successfully.';
                    $adminEmail = $newEmail;
                    $adminName = $newName;
                    $adminId = (int) $adminRow['id'];
                    $adminRow = getAdminByIdOrEmail($conn, $adminId, $adminEmail);
                } elseif ($alertError === '') {
                    $alertError = 'Unable to update profile right now.';
                }
            }
        }
    } elseif ($action === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            $alertError = 'All password fields are required.';
        } elseif (strlen($newPassword) < 6) {
            $alertError = 'New password must be at least 6 characters.';
        } elseif ($newPassword !== $confirmPassword) {
            $alertError = 'New password and confirm password do not match.';
        } elseif (!password_verify($currentPassword, $adminRow['password'])) {
            $alertError = 'Current password is incorrect.';
        } else {
            $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE admins SET password = ? WHERE id = ?");
            $stmt->bind_param('si', $newPasswordHash, $adminRow['id']);
            $updated = $stmt->execute();
            $stmt->close();

            if ($updated) {
                $alertSuccess = 'Password changed successfully.';
                $adminRow = getAdminByIdOrEmail($conn, (int) $adminRow['id'], $adminEmail);
            } else {
                $alertError = 'Unable to change password right now.';
            }
        }
    } elseif ($action === 'delete_account') {
        $deletePassword = $_POST['delete_password'] ?? '';
        $deleteConfirm = trim($_POST['delete_confirm'] ?? '');

        if ($deleteConfirm !== 'DELETE') {
            $alertError = 'Type DELETE to confirm account deletion.';
        } elseif ($deletePassword === '') {
            $alertError = 'Please enter your password to delete the account.';
        } elseif (!password_verify($deletePassword, $adminRow['password'])) {
            $alertError = 'Password is incorrect. Account was not deleted.';
        } else {
            $stmt = $conn->prepare("DELETE FROM admins WHERE id = ?");
            $stmt->bind_param('i', $adminRow['id']);
            $deleted = $stmt->execute();
            $stmt->close();

            if ($deleted) {
                session_unset();
                session_destroy();
                header("Location: login.php?deleted=1");
                exit();
            }

            $alertError = 'Unable to delete account right now.';
        }
    }
}

if ($adminRow) {
    $adminId = (int) $adminRow['id'];
    $adminName = $adminRow['name'] ?: $adminName;
    $adminEmail = $adminRow['email'] ?: $adminEmail;
    $adminRole = ucwords(str_replace('_', ' ', $adminRow['role'] ?? 'Administrator'));
    $adminCreatedAt = $adminRow['created_at'] ?? null;
    $adminLastLogin = $adminRow['last_login'] ?? null;
    $adminProfilePicture = $adminRow['profile_picture'] ?? null;
    $_SESSION['admin_id'] = $adminId;
    $_SESSION['admin_name'] = $adminName;
    $_SESSION['admin_username'] = $adminName;
    $_SESSION['admin_email'] = $adminEmail;
}

$totalUsers = adminCount($conn, 'register');
$totalHotels = adminCount($conn, 'hotels');
$totalBookings = adminCount($conn, 'bookings');
$totalOffers = adminCount($conn, 'offers');
$adminInitials = strtoupper(substr($adminName, 0, 1));
$memberSince = $adminCreatedAt ? date('d M Y', strtotime($adminCreatedAt)) : date('d M Y');
$lastLogin = $adminLastLogin ? date('d M Y, h:i A', strtotime($adminLastLogin)) : 'Current active session';
$adminProfilePictureUrl = adminProfileImageUrl($adminProfilePicture);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile - Hotel Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: #eef2f7;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #1f3c88 0%, #5f72bd 100%);
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            width: 260px;
            box-shadow: 0 0 30px rgba(31, 60, 136, 0.18);
        }
        .sidebar-header {
            padding: 24px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.12);
        }
        .sidebar-menu {
            padding: 20px 0;
        }
        .sidebar-menu a {
            color: white;
            text-decoration: none;
            padding: 12px 25px;
            display: block;
            transition: all 0.25s ease;
            font-size: 15px;
        }
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: rgba(255,255,255,0.12);
            padding-left: 35px;
        }
        .sidebar-menu i {
            margin-right: 12px;
            width: 20px;
        }
        .main-content {
            margin-left: 260px;
            padding: 24px;
        }
        .topbar,
        .panel-card,
        .metric-card {
            background: white;
            border: none;
            border-radius: 20px;
            box-shadow: 0 15px 40px rgba(15, 23, 42, 0.08);
        }
        .topbar {
            padding: 20px 24px;
            margin-bottom: 24px;
        }
        .profile-hero {
            background: linear-gradient(135deg, #163172 0%, #1e56a0 45%, #d6e4f0 160%);
            border-radius: 24px;
            color: white;
            overflow: hidden;
        }
        .profile-hero .card-body {
            padding: 32px;
        }
        .profile-avatar {
            width: 96px;
            height: 96px;
            border-radius: 28px;
            background: rgba(255,255,255,0.18);
            border: 2px solid rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 34px;
            font-weight: 700;
            overflow: hidden;
        }
        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .avatar-upload-preview {
            width: 84px;
            height: 84px;
            border-radius: 20px;
            object-fit: cover;
            border: 2px solid #dbeafe;
            background: #f8fafc;
        }
        .avatar-upload-fallback {
            width: 84px;
            height: 84px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #1d4ed8, #60a5fa);
            color: white;
            font-size: 28px;
            font-weight: 700;
        }
        .preview-label {
            font-size: 13px;
            color: #64748b;
        }
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 14px;
            border-radius: 999px;
            background: rgba(255,255,255,0.12);
            font-size: 14px;
        }
        .status-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #34d399;
            box-shadow: 0 0 0 6px rgba(52, 211, 153, 0.16);
        }
        .detail-item {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            padding: 14px 0;
            border-bottom: 1px solid #edf2f7;
        }
        .detail-item:last-child {
            border-bottom: none;
        }
        .detail-label {
            color: #6b7280;
            font-weight: 600;
        }
        .detail-value {
            color: #111827;
            font-weight: 600;
            text-align: right;
        }
        .metric-card {
            padding: 22px;
            height: 100%;
        }
        .metric-icon {
            width: 52px;
            height: 52px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
            margin-bottom: 14px;
        }
        .metric-icon.users { background: linear-gradient(135deg, #2563eb, #60a5fa); }
        .metric-icon.hotels { background: linear-gradient(135deg, #059669, #34d399); }
        .metric-icon.bookings { background: linear-gradient(135deg, #d97706, #fbbf24); }
        .metric-icon.offers { background: linear-gradient(135deg, #7c3aed, #c084fc); }
        .panel-card {
            padding: 24px;
            height: 100%;
        }
        .quick-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            text-decoration: none;
            color: #0f172a;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 16px 18px;
            margin-bottom: 14px;
            transition: all 0.25s ease;
        }
        .quick-link:hover {
            color: #1d4ed8;
            border-color: #bfdbfe;
            transform: translateY(-2px);
        }
        .section-title {
            font-size: 18px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 18px;
        }
        .muted-note {
            color: #64748b;
            font-size: 14px;
        }
        .action-btn {
            border: none;
            border-radius: 14px;
            padding: 12px 18px;
            font-weight: 600;
        }
        .action-btn.primary {
            background: linear-gradient(135deg, #1d4ed8, #60a5fa);
            color: white;
        }
        .action-btn.warning {
            background: linear-gradient(135deg, #d97706, #f59e0b);
            color: white;
        }
        .action-btn.danger {
            background: linear-gradient(135deg, #dc2626, #fb7185);
            color: white;
        }
        .form-card {
            background: white;
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 15px 40px rgba(15, 23, 42, 0.08);
            height: 100%;
        }
        .form-control {
            border-radius: 14px;
            padding: 12px 14px;
        }
        .validation-text {
            font-size: 13px;
            margin-top: 6px;
            display: block;
        }
        .validation-text.valid {
            color: #059669;
        }
        .validation-text.invalid {
            color: #dc2626;
        }
        .danger-box {
            border: 1px solid #fecaca;
            background: #fff1f2;
            border-radius: 16px;
            padding: 16px;
            color: #991b1b;
        }
        @media (max-width: 991px) {
            .sidebar {
                position: relative;
                width: 100%;
                min-height: auto;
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
            <i class="fas fa-hotel fa-2x mb-2"></i>
            <h5 class="mb-1">Hotel Admin</h5>
            <small>Management System</small>
        </div>
        <div class="sidebar-menu">
            <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="users.php"><i class="fas fa-users"></i> Users</a>
            <a href="hotels.php"><i class="fas fa-building"></i> Hotels</a>
            <a href="bookings.php"><i class="fas fa-calendar-check"></i> Bookings</a>
            <a href="offers.php"><i class="fas fa-tags"></i> Offers</a>
            <a href="reviews.php"><i class="fas fa-star"></i> Reviews</a>
            <a href="profile.php" class="active"><i class="fas fa-user-shield"></i> Profile</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="main-content">
        <div class="topbar d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h4 class="mb-1">Admin Profile</h4>
                <p class="muted-note mb-0">Your account overview, access level, and control center summary.</p>
            </div>
            <span class="status-pill">
                <span class="status-dot"></span>
                Secure session active
            </span>
        </div>

        <?php if ($alertSuccess): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($alertSuccess); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($alertError): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($alertError); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card profile-hero border-0 mb-4">
            <div class="card-body">
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <div class="d-flex align-items-center gap-4 flex-wrap">
                            <div class="profile-avatar">
                                <?php if ($adminProfilePicture): ?>
                                    <img src="<?php echo htmlspecialchars($adminProfilePictureUrl ?? ''); ?>" alt="<?php echo htmlspecialchars($adminName); ?>">
                                <?php else: ?>
                                    <?php echo htmlspecialchars($adminInitials); ?>
                                <?php endif; ?>
                            </div>
                            <div>
                                <p class="text-uppercase small mb-2" style="letter-spacing: 0.14em;">Administrator Account</p>
                                <h2 class="mb-2"><?php echo htmlspecialchars($adminName); ?></h2>
                                <p class="mb-2 opacity-75"><?php echo htmlspecialchars($adminEmail); ?></p>
                                <span class="badge bg-light text-dark px-3 py-2"><?php echo htmlspecialchars($adminRole); ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="bg-white bg-opacity-10 rounded-4 p-3">
                                    <small class="d-block opacity-75">Member Since</small>
                                    <strong><?php echo htmlspecialchars($memberSince); ?></strong>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="bg-white bg-opacity-10 rounded-4 p-3">
                                    <small class="d-block opacity-75">Admin ID</small>
                                    <strong><?php echo $adminId > 0 ? $adminId : 'N/A'; ?></strong>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="bg-white bg-opacity-10 rounded-4 p-3">
                                    <small class="d-block opacity-75">Last Activity</small>
                                    <strong><?php echo htmlspecialchars($lastLogin); ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-3 mb-4">
            <a href="#updateProfileCard" class="action-btn primary text-decoration-none"><i class="fas fa-user-edit me-2"></i>Update Profile</a>
            <a href="#changePasswordCard" class="action-btn warning text-decoration-none"><i class="fas fa-key me-2"></i>Change Password</a>
            <a href="#deleteAccountCard" class="action-btn danger text-decoration-none"><i class="fas fa-user-times me-2"></i>Delete Account</a>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-6 col-xl-3">
                <div class="metric-card">
                    <div class="metric-icon users"><i class="fas fa-users"></i></div>
                    <p class="text-muted mb-1">Registered Users</p>
                    <h3 class="mb-0"><?php echo $totalUsers; ?></h3>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="metric-card">
                    <div class="metric-icon hotels"><i class="fas fa-hotel"></i></div>
                    <p class="text-muted mb-1">Hotels Listed</p>
                    <h3 class="mb-0"><?php echo $totalHotels; ?></h3>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="metric-card">
                    <div class="metric-icon bookings"><i class="fas fa-calendar-check"></i></div>
                    <p class="text-muted mb-1">Bookings Managed</p>
                    <h3 class="mb-0"><?php echo $totalBookings; ?></h3>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="metric-card">
                    <div class="metric-icon offers"><i class="fas fa-tags"></i></div>
                    <p class="text-muted mb-1">Offers Running</p>
                    <h3 class="mb-0"><?php echo $totalOffers; ?></h3>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-4">
                <div class="form-card" id="updateProfileCard">
                    <h5 class="section-title">Update Profile</h5>
                    <form method="POST" id="updateProfileForm" enctype="multipart/form-data" novalidate>
                        <input type="hidden" name="action" value="update_profile">
                        <div class="mb-3">
                            <label for="profileName" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="profileName" name="name" value="<?php echo htmlspecialchars($adminName); ?>" data-validation="required min" data-min="3" required>
                            <span class="validation-text text-danger" id="name_error"></span>
                        </div>
                        <div class="mb-3">
                            <label for="profileEmail" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="profileEmail" name="email" value="<?php echo htmlspecialchars($adminEmail); ?>" data-validation="required email" required>
                            <span class="validation-text text-danger" id="email_error"></span>
                        </div>
                        <div class="mb-3">
                            <label for="profilePicture" class="form-label">Change Profile Picture</label>
                            <div class="d-flex align-items-center gap-3 flex-wrap mb-2">
                                <?php if ($adminProfilePictureUrl): ?>
                                    <img src="<?php echo htmlspecialchars($adminProfilePictureUrl); ?>" alt="Current profile picture" class="avatar-upload-preview" id="profilePicturePreview">
                                <?php else: ?>
                                    <div class="avatar-upload-fallback" id="profilePictureFallback"><?php echo htmlspecialchars($adminInitials); ?></div>
                                    <img src="" alt="Profile picture preview" class="avatar-upload-preview d-none" id="profilePicturePreview">
                                <?php endif; ?>
                                <div>
                                    <div class="fw-semibold text-dark">Current admin photo</div>
                                    <div class="preview-label">Choose JPG, JPEG, or PNG to replace it.</div>
                                </div>
                            </div>
                            <?php if ($adminProfilePictureUrl): ?>
                                <div class="avatar-upload-fallback d-none" id="profilePictureFallback"><?php echo htmlspecialchars($adminInitials); ?></div>
                            <?php endif; ?>
                            <input type="file" class="form-control" id="profilePicture" name="profile_picture" data-validation="fileType" data-filetype="png,jpg,jpeg" accept=".png,.jpg,.jpeg,image/png,image/jpeg">
                            <span class="validation-text text-danger" id="profile_picture_error"></span>
                            <span class="validation-text">Leave this empty if you want to keep the current picture.</span>
                        </div>
                        <button type="submit" class="btn action-btn primary w-100" id="updateProfileSubmit">Save Profile</button>
                    </form>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="form-card" id="changePasswordCard">
                    <h5 class="section-title">Change Password</h5>
                    <form method="POST" id="changePasswordForm" novalidate>
                        <input type="hidden" name="action" value="change_password">
                        <div class="mb-3">
                            <label for="currentPassword" class="form-label">Current Password</label>
                            <input type="password" class="form-control" id="currentPassword" name="current_password" required>
                            <span class="validation-text text-danger" id="current_password_error"></span>
                        </div>
                        <div class="mb-3">
                            <label for="newPassword" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="newPassword" name="new_password" required>
                            <span class="validation-text text-danger" id="new_password_error"></span>
                        </div>
                        <div class="mb-3">
                            <label for="confirmPassword" class="form-label">Confirm Password</label>
                            <input type="password" class="form-control" id="confirmPassword" name="confirm_password" required>
                            <span class="validation-text text-danger" id="confirm_password_error"></span>
                        </div>
                        <button type="submit" class="btn action-btn warning w-100" id="changePasswordSubmit">Update Password</button>
                    </form>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="form-card" id="deleteAccountCard">
                    <h5 class="section-title">Delete Account</h5>
                    <div class="danger-box mb-3">
                        This action permanently removes the admin account. Type <strong>DELETE</strong> and enter your password to continue.
                    </div>
                    <form method="POST" id="deleteAccountForm" novalidate>
                        <input type="hidden" name="action" value="delete_account">
                        <div class="mb-3">
                            <label for="deleteConfirm" class="form-label">Confirmation Text</label>
                            <input type="text" class="form-control" id="deleteConfirm" name="delete_confirm" placeholder="Type DELETE" required>
                            <span class="validation-text text-danger" id="delete_confirm_error"></span>
                        </div>
                        <div class="mb-3">
                            <label for="deletePassword" class="form-label">Password</label>
                            <input type="password" class="form-control" id="deletePassword" name="delete_password" required>
                            <span class="validation-text text-danger" id="delete_password_error"></span>
                        </div>
                        <button type="submit" class="btn action-btn danger w-100" id="deleteAccountSubmit">Delete My Account</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="panel-card">
                    <h5 class="section-title">Account Details</h5>
                    <div class="detail-item">
                        <span class="detail-label">Full Name</span>
                        <span class="detail-value"><?php echo htmlspecialchars($adminName); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Email Address</span>
                        <span class="detail-value"><?php echo htmlspecialchars($adminEmail); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Role</span>
                        <span class="detail-value"><?php echo htmlspecialchars($adminRole); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Session Status</span>
                        <span class="detail-value text-success">Authenticated</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Profile Source</span>
                        <span class="detail-value"><?php echo $adminId > 0 ? 'Database + Session' : 'Session'; ?></span>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="panel-card">
                    <h5 class="section-title">Quick Access</h5>
                    <a href="dashboard.php" class="quick-link">
                        <span><i class="fas fa-chart-line me-2 text-primary"></i> Open dashboard overview</span>
                        <i class="fas fa-arrow-right"></i>
                    </a>
                    <a href="hotels.php" class="quick-link">
                        <span><i class="fas fa-building me-2 text-success"></i> Manage hotel inventory</span>
                        <i class="fas fa-arrow-right"></i>
                    </a>
                    <a href="bookings.php" class="quick-link">
                        <span><i class="fas fa-calendar-day me-2 text-warning"></i> Review booking activity</span>
                        <i class="fas fa-arrow-right"></i>
                    </a>
                    <a href="offers.php" class="quick-link mb-0">
                        <span><i class="fas fa-percent me-2 text-info"></i> Update promotional offers</span>
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../user/validate.js"></script>
    <script>
        $(function () {
            $('#currentPassword').attr('data-validation', 'required');
            $('#newPassword').attr('data-validation', 'required min').attr('data-min', '6');
            $('#confirmPassword').attr('data-validation', 'required min').attr('data-min', '6');
            $('#deleteConfirm').attr('data-validation', 'required');
            $('#deletePassword').attr('data-validation', 'required');

            $('#newPassword, #confirmPassword').on('input change blur', function () {
                const newPassword = $('#newPassword').val();
                const confirmPassword = $('#confirmPassword').val();
                const $message = $('#confirm_password_error');

                if (confirmPassword === '') {
                    $message.text('Confirm password is required.').show();
                    $('#confirmPassword').addClass('is-invalid').removeClass('is-valid');
                    return;
                }

                if (newPassword !== confirmPassword) {
                    $message.text('Passwords do not match.').show();
                    $('#confirmPassword').addClass('is-invalid').removeClass('is-valid');
                    return;
                }

                $message.text('').hide();
                $('#confirmPassword').removeClass('is-invalid').addClass('is-valid');
            });

            $('#deleteConfirm').on('input change blur', function () {
                const value = $(this).val().trim();
                const $message = $('#delete_confirm_error');

                if (value === '') {
                    $message.text('This field is required.').show();
                    $(this).addClass('is-invalid').removeClass('is-valid');
                    return;
                }

                if (value !== 'DELETE') {
                    $message.text('Type DELETE exactly.').show();
                    $(this).addClass('is-invalid').removeClass('is-valid');
                    return;
                }

                $message.text('').hide();
                $(this).removeClass('is-invalid').addClass('is-valid');
            });

            $('#profilePicture').on('change', function () {
                const input = this;
                const file = input.files && input.files[0] ? input.files[0] : null;
                const $preview = $('#profilePicturePreview');
                const $fallback = $('#profilePictureFallback');
                const $message = $('#profile_picture_error');

                if (!file) {
                    $preview.attr('src', '').addClass('d-none');
                    $fallback.removeClass('d-none');
                    $message.text('').hide();
                    return;
                }

                const extension = file.name.split('.').pop().toLowerCase();
                const allowedExtensions = ['png', 'jpg', 'jpeg'];

                if ($.inArray(extension, allowedExtensions) === -1) {
                    $message.text('File type must be png,jpg,jpeg.').show();
                    $(this).addClass('is-invalid').removeClass('is-valid');
                    $preview.attr('src', '').addClass('d-none');
                    $fallback.removeClass('d-none');
                    return;
                }

                if (file.size > 2 * 1024 * 1024) {
                    $message.text('File size must be less than 2MB.').show();
                    $(this).addClass('is-invalid').removeClass('is-valid');
                    $preview.attr('src', '').addClass('d-none');
                    $fallback.removeClass('d-none');
                    return;
                }

                $message.text('').hide();
                $(this).removeClass('is-invalid').addClass('is-valid');

                const reader = new FileReader();
                reader.onload = function (e) {
                    $preview.attr('src', e.target.result).removeClass('d-none');
                    $fallback.addClass('d-none');
                };
                reader.readAsDataURL(file);
            });

            $('#changePasswordForm').on('submit', function (e) {
                const newPassword = $('#newPassword').val();
                const confirmPassword = $('#confirmPassword').val();

                if (newPassword !== confirmPassword) {
                    $('#confirm_password_error').text('Passwords do not match.').show();
                    $('#confirmPassword').addClass('is-invalid').removeClass('is-valid');
                    e.preventDefault();
                }
            });

            $('#deleteAccountForm').on('submit', function (e) {
                if ($('#deleteConfirm').val().trim() !== 'DELETE') {
                    $('#delete_confirm_error').text('Type DELETE exactly.').show();
                    $('#deleteConfirm').addClass('is-invalid').removeClass('is-valid');
                    e.preventDefault();
                    return;
                }

                if (!window.confirm('Are you sure you want to permanently delete this admin account?')) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>
