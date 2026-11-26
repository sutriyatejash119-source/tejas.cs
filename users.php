<?php
require_once __DIR__ . '/auth.php';

admin_require_login($conn);

function user_table_exists(mysqli $conn, string $table): bool
{
    $safeTable = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '{$safeTable}'");

    return $result !== false && $result->num_rows > 0;
}

function user_profile_image_src(string $fileName): string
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

$hasUsersTable = user_table_exists($conn, 'register');
$successMessage = get_flash('success');
$errorMessage = get_flash('error');
$totalUsers = 0;
$users = false;
$userRows = [];

if ($hasUsersTable) {
    $countResult = $conn->query('SELECT COUNT(*) AS count FROM register');
    if ($countResult !== false) {
        $totalUsers = (int) ($countResult->fetch_assoc()['count'] ?? 0);
    }

    $users = $conn->query('SELECT * FROM register ORDER BY created_at DESC, id DESC');
    if ($users !== false) {
        while ($row = $users->fetch_assoc()) {
            $userRows[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users Management - Hotel Admin</title>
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
        .btn-action {
            padding: 5px 10px;
            margin: 0 3px;
        }
        .action-buttons {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .profile-thumb {
            width: 40px;
            height: 40px;
            object-fit: cover;
        }
        .modal-profile {
            width: 100px;
            height: 100px;
            object-fit: cover;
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
        <div class="navbar-top">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Users Management</h5>
                <div>
                    <span class="badge bg-primary">Total: <?php echo $totalUsers; ?> Users</span>
                </div>
            </div>
        </div>

        <?php if ($successMessage !== ''): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($successMessage); ?></div>
        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($errorMessage); ?></div>
        <?php endif; ?>
        
        <div class="card card-custom">
            <div class="card-body">
                <div class="table-responsive">
                    <table id="usersTable" class="table table-bordered table-hover align-middle">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Profile</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Gender</th>
                                <th>Registered Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($userRows)): ?>
                            <?php foreach ($userRows as $user): ?>
                            <?php
                                $userId = (int) ($user['id'] ?? 0);
                                $profileImage = user_profile_image_src($user['profile_picture'] ?? '');
                                $registeredDate = !empty($user['created_at']) ? date('d M Y', strtotime($user['created_at'])) : 'N/A';
                                $memberSince = !empty($user['created_at']) ? date('d M Y H:i', strtotime($user['created_at'])) : 'N/A';
                            ?>
                            <tr>
                                <td><?php echo $userId; ?></td>
                                <td>
                                    <?php if($profileImage !== ''): ?>
                                        <img src="<?php echo htmlspecialchars($profileImage); ?>" width="40" height="40" class="rounded-circle profile-thumb" alt="User profile">
                                    <?php else: ?>
                                        <i class="fas fa-user-circle fa-2x text-secondary"></i>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($user['fullname'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($user['email'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($user['phone'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($user['gender'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($registeredDate); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-info btn-action view-user-btn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#viewUserModal"
                                            data-user-id="<?php echo $userId; ?>"
                                            data-user-name="<?php echo htmlspecialchars($user['fullname'] ?? '', ENT_QUOTES); ?>"
                                            data-user-email="<?php echo htmlspecialchars($user['email'] ?? '', ENT_QUOTES); ?>"
                                            data-user-phone="<?php echo htmlspecialchars($user['phone'] ?? '', ENT_QUOTES); ?>"
                                            data-user-gender="<?php echo htmlspecialchars($user['gender'] ?? '', ENT_QUOTES); ?>"
                                            data-user-member-since="<?php echo htmlspecialchars($memberSince, ENT_QUOTES); ?>"
                                            data-user-image="<?php echo htmlspecialchars($profileImage, ENT_QUOTES); ?>"
                                            title="View User"
                                        >
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <a href="edit-user.php?id=<?php echo $userId; ?>" class="btn btn-sm btn-warning btn-action" title="Edit User">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="delete-user.php" method="POST" class="d-inline">
                                            <input type="hidden" name="id" value="<?php echo $userId; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger btn-action" onclick="return confirm('Are you sure you want to delete this user?')" title="Delete User">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">
                                    <?php echo $hasUsersTable ? 'No users found.' : 'Register table was not found in the database.'; ?>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="viewUserModal" tabindex="-1" aria-labelledby="viewUserModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewUserModalLabel">User Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <div id="viewUserModalImageWrap" class="mb-3">
                        <img src="" id="viewUserModalImage" class="rounded-circle modal-profile" alt="User profile">
                        <i id="viewUserModalIcon" class="fas fa-user-circle fa-5x text-secondary d-none"></i>
                    </div>
                    <table class="table">
                        <tr><th>Full Name:</th><td id="viewUserFullName"></td></tr>
                        <tr><th>Email:</th><td id="viewUserEmail"></td></tr>
                        <tr><th>Phone:</th><td id="viewUserPhone"></td></tr>
                        <tr><th>Gender:</th><td id="viewUserGender"></td></tr>
                        <tr><th>Member Since:</th><td id="viewUserMemberSince"></td></tr>
                    </table>
                </div>
                <div class="modal-footer">
                    <a href="#" id="viewUserEditLink" class="btn btn-warning"><i class="fas fa-edit"></i> Edit User</a>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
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
            $('#usersTable').DataTable({
                "pageLength": 10,
                "order": [[0, "desc"]]
            });
        });

        document.querySelectorAll('.view-user-btn').forEach(function (button) {
            button.addEventListener('click', function () {
                const userId = this.getAttribute('data-user-id') || '';
                const userImage = this.getAttribute('data-user-image') || '';

                document.getElementById('viewUserFullName').textContent = this.getAttribute('data-user-name') || 'N/A';
                document.getElementById('viewUserEmail').textContent = this.getAttribute('data-user-email') || 'N/A';
                document.getElementById('viewUserPhone').textContent = this.getAttribute('data-user-phone') || 'N/A';
                document.getElementById('viewUserGender').textContent = this.getAttribute('data-user-gender') || 'N/A';
                document.getElementById('viewUserMemberSince').textContent = this.getAttribute('data-user-member-since') || 'N/A';
                document.getElementById('viewUserEditLink').setAttribute('href', 'edit-user.php?id=' + encodeURIComponent(userId));

                const imageElement = document.getElementById('viewUserModalImage');
                const iconElement = document.getElementById('viewUserModalIcon');

                if (userImage !== '') {
                    imageElement.setAttribute('src', userImage);
                    imageElement.classList.remove('d-none');
                    iconElement.classList.add('d-none');
                } else {
                    imageElement.setAttribute('src', '');
                    imageElement.classList.add('d-none');
                    iconElement.classList.remove('d-none');
                }
            });
        });
    </script>
</body>
</html>
