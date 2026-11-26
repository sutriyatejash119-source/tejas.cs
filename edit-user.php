<?php
require_once 'auth.php';

admin_require_login($conn);

function edit_user_table_exists(mysqli $conn, string $table): bool
{
    $safeTable = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '{$safeTable}'");

    return $result !== false && $result->num_rows > 0;
}

function edit_user_image_src(string $fileName): string
{
    $trimmed = trim($fileName);
    if ($trimmed === '') {
        return '';
    }

    $candidates = [
        '../uploads/' . rawurlencode($trimmed),
        '../g/uploads/' . rawurlencode($trimmed),
        '../user/uploads/' . rawurlencode($trimmed),
    ];

    foreach ($candidates as $relativePath) {
        $absolutePath = realpath(__DIR__ . '/' . $relativePath);
        if ($absolutePath !== false && is_file($absolutePath)) {
            return $relativePath;
        }
    }

    return '../uploads/' . rawurlencode($trimmed);
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$hasUsersTable = edit_user_table_exists($conn, 'register');
$error = '';
$user = null;

if ($hasUsersTable && $id > 0) {
    $stmt = $conn->prepare('SELECT * FROM register WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if (!$hasUsersTable) {
    $error = 'Register table was not found in the database.';
} elseif (!$user) {
    $error = 'User not found.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    $fullName = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $newPassword = $_POST['password'] ?? '';
    $profilePicture = $user['profile_picture'] ?? '';
    $allowedExtensions = ['jpg', 'jpeg', 'png'];

    if ($fullName === '') {
        $error = 'Full name is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($phone !== '' && !preg_match('/^[0-9]{10,15}$/', $phone)) {
        $error = 'Phone number must be 10 to 15 digits.';
    } elseif (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
        $error = 'Please select a valid gender.';
    } elseif ($newPassword !== '' && strlen($newPassword) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        $stmt = $conn->prepare('SELECT id FROM register WHERE email = ? AND id != ? LIMIT 1');
        $stmt->bind_param('si', $email, $id);
        $stmt->execute();
        $existingUser = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($existingUser) {
            $error = 'This email address is already in use.';
        }
    }

    if ($error === '' && isset($_FILES['profile_picture']) && is_array($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Profile image upload failed. Please try again.';
        } else {
            $extension = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
            $imageInfo = @getimagesize($_FILES['profile_picture']['tmp_name']);

            if (!in_array($extension, $allowedExtensions, true) || $imageInfo === false) {
                $error = 'Only valid JPG, JPEG, and PNG images are allowed.';
            } elseif (($_FILES['profile_picture']['size'] ?? 0) > (2 * 1024 * 1024)) {
                $error = 'Profile image must be 2MB or smaller.';
            } else {
                $uploadDir = dirname(__DIR__) . '/uploads';
                if (!is_dir($uploadDir) && !mkdir($uploadDir, 0777, true) && !is_dir($uploadDir)) {
                    $error = 'Could not prepare the upload folder.';
                } else {
                    $safeBaseName = preg_replace('/[^A-Za-z0-9_-]/', '_', pathinfo($_FILES['profile_picture']['name'], PATHINFO_FILENAME));
                    $profilePicture = 'user_' . $id . '_' . time() . '_' . $safeBaseName . '.' . $extension;
                    $uploadPath = $uploadDir . '/' . $profilePicture;

                    if (!move_uploaded_file($_FILES['profile_picture']['tmp_name'], $uploadPath)) {
                        $error = 'Could not save the uploaded image.';
                    }
                }
            }
        }
    }

    if ($error === '') {
        if ($newPassword !== '') {
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('UPDATE register SET fullname = ?, email = ?, phone = ?, gender = ?, profile_picture = ?, password = ? WHERE id = ?');
            $stmt->bind_param('ssssssi', $fullName, $email, $phone, $gender, $profilePicture, $passwordHash, $id);
        } else {
            $stmt = $conn->prepare('UPDATE register SET fullname = ?, email = ?, phone = ?, gender = ?, profile_picture = ? WHERE id = ?');
            $stmt->bind_param('sssssi', $fullName, $email, $phone, $gender, $profilePicture, $id);
        }

        if ($stmt->execute()) {
            $stmt->close();
            set_flash('success', 'User updated successfully.');
            header('Location: users.php');
            exit();
        }

        $error = 'Could not update the user. Please try again.';
        $stmt->close();
    }

    $user['fullname'] = $fullName;
    $user['email'] = $email;
    $user['phone'] = $phone;
    $user['gender'] = $gender;
    $user['profile_picture'] = $profilePicture;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - Hotel Admin</title>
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
        .profile-preview {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #e9ecef;
        }
        .form-control.is-invalid,
        .form-select.is-invalid {
            border-color: #dc3545;
            box-shadow: 0 0 0 0.2rem rgba(220,53,69,0.15);
        }
        .form-control.is-valid,
        .form-select.is-valid {
            border-color: #198754;
            box-shadow: 0 0 0 0.2rem rgba(25,135,84,0.15);
        }
        .field-feedback {
            min-height: 20px;
            margin-top: 8px;
            font-size: 13px;
            color: #dc3545;
        }
        .field-feedback.valid {
            color: #198754;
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
            <a href="users.php" class="active"><i class="fas fa-users"></i> Users</a>
            <a href="hotels.php"><i class="fas fa-building"></i> Hotels</a>
            <a href="bookings.php"><i class="fas fa-calendar-check"></i> Bookings</a>
            <a href="offers.php"><i class="fas fa-tags"></i> Offers</a>
            <a href="reviews.php"><i class="fas fa-star"></i> Reviews</a>
            <a href="profile.php"><i class="fas fa-user-shield"></i> Profile</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3>Edit User</h3>
            <a href="users.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Users</a>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($user): ?>
            <?php $profileImage = edit_user_image_src($user['profile_picture'] ?? ''); ?>
            <div class="form-container">
                <form method="POST" enctype="multipart/form-data" novalidate id="editUserForm">
                    <div class="row">
                        <div class="col-12 mb-4 text-center">
                            <?php if ($profileImage !== ''): ?>
                                <img src="<?php echo htmlspecialchars($profileImage); ?>" alt="Current profile" class="profile-preview" id="profilePreview">
                            <?php else: ?>
                                <img src="" alt="Current profile" class="profile-preview d-none" id="profilePreview">
                                <i class="fas fa-user-circle fa-5x text-secondary" id="profilePlaceholder"></i>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="fullName" class="form-label">Full Name</label>
                            <input type="text" id="fullName" name="fullname" class="form-control" value="<?php echo htmlspecialchars($user['fullname'] ?? ''); ?>" required>
                            <div class="field-feedback" id="fullNameFeedback" aria-live="polite"></div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                            <div class="field-feedback" id="emailFeedback" aria-live="polite"></div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="text" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" required>
                            <div class="field-feedback" id="phoneFeedback" aria-live="polite"></div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="gender" class="form-label">Gender</label>
                            <select id="gender" name="gender" class="form-select" required>
                                <option value="">Select Gender</option>
                                <option value="Male" <?php echo (($user['gender'] ?? '') === 'Male') ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo (($user['gender'] ?? '') === 'Female') ? 'selected' : ''; ?>>Female</option>
                                <option value="Other" <?php echo (($user['gender'] ?? '') === 'Other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                            <div class="field-feedback" id="genderFeedback" aria-live="polite"></div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">New Password</label>
                            <input type="password" id="password" name="password" class="form-control" placeholder="Leave blank to keep current password">
                            <div class="field-feedback" id="passwordFeedback" aria-live="polite"></div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="profilePicture" class="form-label">Profile Picture</label>
                            <input type="file" id="profilePicture" name="profile_picture" class="form-control" accept=".png,.jpg,.jpeg,image/png,image/jpeg">
                            <div class="form-text">Leave empty to keep the current image. Allowed: JPG, JPEG, PNG up to 2MB.</div>
                            <div class="field-feedback" id="profilePictureFeedback" aria-live="polite"></div>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update User</button>
                        </div>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(function () {
            const $form = $('#editUserForm');
            if ($form.length === 0) {
                return;
            }

            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
            const phonePattern = /^[0-9]{10,15}$/;
            const allowedImageTypes = ['image/jpeg', 'image/png'];
            const allowedExtensions = ['jpg', 'jpeg', 'png'];
            const maxFileSize = 2 * 1024 * 1024;

            function setFieldState($field, $feedback, message, isValid) {
                $field.removeClass('is-valid is-invalid');
                $feedback.removeClass('valid').text(message || '');

                if (!message) {
                    return;
                }

                if (isValid) {
                    $field.addClass('is-valid');
                    $feedback.addClass('valid');
                } else {
                    $field.addClass('is-invalid');
                }
            }

            function validateFullName() {
                const $field = $('#fullName');
                const value = $.trim($field.val());
                const $feedback = $('#fullNameFeedback');

                if (value === '') {
                    setFieldState($field, $feedback, 'Full name is required.', false);
                    return false;
                }

                if (value.length < 3) {
                    setFieldState($field, $feedback, 'Full name must be at least 3 characters.', false);
                    return false;
                }

                setFieldState($field, $feedback, 'Full name looks good.', true);
                return true;
            }

            function validateEmail() {
                const $field = $('#email');
                const value = $.trim($field.val());
                const $feedback = $('#emailFeedback');

                if (value === '') {
                    setFieldState($field, $feedback, 'Email address is required.', false);
                    return false;
                }

                if (!emailPattern.test(value)) {
                    setFieldState($field, $feedback, 'Please enter a valid email address.', false);
                    return false;
                }

                setFieldState($field, $feedback, 'Email format looks good.', true);
                return true;
            }

            function validatePhone() {
                const $field = $('#phone');
                const value = $.trim($field.val());
                const $feedback = $('#phoneFeedback');

                if (value === '') {
                    setFieldState($field, $feedback, 'Phone number is required.', false);
                    return false;
                }

                if (!phonePattern.test(value)) {
                    setFieldState($field, $feedback, 'Phone number must be 10 to 15 digits.', false);
                    return false;
                }

                setFieldState($field, $feedback, 'Phone number looks valid.', true);
                return true;
            }

            function validateGender() {
                const $field = $('#gender');
                const value = $field.val();
                const $feedback = $('#genderFeedback');

                if (!['Male', 'Female', 'Other'].includes(value)) {
                    setFieldState($field, $feedback, 'Please select a valid gender.', false);
                    return false;
                }

                setFieldState($field, $feedback, 'Gender selected.', true);
                return true;
            }

            function validatePassword() {
                const $field = $('#password');
                const value = $field.val();
                const $feedback = $('#passwordFeedback');

                if ($.trim(value) === '') {
                    setFieldState($field, $feedback, 'Leave blank to keep the current password.', true);
                    return true;
                }

                if (value.length < 6) {
                    setFieldState($field, $feedback, 'Password must be at least 6 characters long.', false);
                    return false;
                }

                setFieldState($field, $feedback, 'New password looks good.', true);
                return true;
            }

            function validateProfilePicture() {
                const $field = $('#profilePicture');
                const file = $field[0].files[0];
                const $feedback = $('#profilePictureFeedback');

                if (!file) {
                    setFieldState($field, $feedback, '', true);
                    return true;
                }

                const extension = (file.name.split('.').pop() || '').toLowerCase();
                const typeIsValid = allowedImageTypes.includes(file.type) || file.type === '';

                if (!allowedExtensions.includes(extension) || !typeIsValid) {
                    setFieldState($field, $feedback, 'Only JPG, JPEG, and PNG files are allowed.', false);
                    return false;
                }

                if (file.size > maxFileSize) {
                    setFieldState($field, $feedback, 'Profile image must be 2MB or smaller.', false);
                    return false;
                }

                setFieldState($field, $feedback, 'Profile image is ready to upload.', true);
                return true;
            }

            function updateProfilePreview() {
                const input = $('#profilePicture')[0];
                const file = input.files[0];
                const $preview = $('#profilePreview');
                const $placeholder = $('#profilePlaceholder');

                if (!file) {
                    return;
                }

                if (!validateProfilePicture()) {
                    return;
                }

                const reader = new FileReader();
                reader.onload = function (event) {
                    $preview.attr('src', event.target.result).removeClass('d-none');
                    $placeholder.addClass('d-none');
                };
                reader.readAsDataURL(file);
            }

            $('#fullName').on('input blur', validateFullName);
            $('#email').on('input blur', validateEmail);
            $('#phone').on('input blur', validatePhone);
            $('#gender').on('change blur', validateGender);
            $('#password').on('input blur', validatePassword);
            $('#profilePicture').on('change', function () {
                validateProfilePicture();
                updateProfilePreview();
            });

            $form.on('submit', function (event) {
                const isFormValid = [
                    validateFullName(),
                    validateEmail(),
                    validatePhone(),
                    validateGender(),
                    validatePassword(),
                    validateProfilePicture()
                ].every(Boolean);

                if (!isFormValid) {
                    event.preventDefault();
                }
            });
        });
    </script>
</body>
</html>
