<?php
require_once 'auth.php';

if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true && !empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit();
}

admin_auth_ensure_admins_table($conn);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (strlen($name) < 3) {
        $error = 'Admin name must be at least 3 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (admin_auth_find_by_email($conn, $email)) {
        $error = 'That admin email is already registered.';
    } else {
        $role = admin_auth_table_exists($conn, 'admins') && (int) ($conn->query('SELECT COUNT(*) AS total FROM admins')->fetch_assoc()['total'] ?? 0) === 0
            ? 'super_admin'
            : 'admin';

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO admins (name, email, password, role) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('ssss', $name, $email, $hash, $role);

        if ($stmt->execute()) {
            $stmt->close();
            header('Location: login.php?registered=1');
            exit();
        }

        $error = 'Could not create the admin account. Please try again.';
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Registration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-dark: #111827;
            --bg-mid: #1f2937;
            --card: rgba(17, 24, 39, 0.78);
            --accent: #0ea5e9;
            --accent-deep: #0369a1;
            --text: #e5eefb;
            --muted: #9fb2c7;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            font-family: 'Poppins', sans-serif;
            color: var(--text);
            background:
                radial-gradient(circle at top right, rgba(14,165,233,0.22), transparent 32%),
                radial-gradient(circle at bottom left, rgba(249,115,22,0.14), transparent 28%),
                linear-gradient(145deg, var(--bg-dark), var(--bg-mid));
        }

        .wrap {
            width: 100%;
            max-width: 520px;
            padding: 36px;
            border-radius: 28px;
            background: var(--card);
            border: 1px solid rgba(255,255,255,0.08);
            box-shadow: 0 28px 64px rgba(2, 6, 23, 0.45);
            backdrop-filter: blur(18px);
        }

        .badge-line {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 8px 14px;
            border-radius: 999px;
            background: rgba(14,165,233,0.14);
            color: #dbeafe;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }

        h1 {
            margin: 18px 0 8px;
            font-size: 34px;
            font-weight: 700;
            color: white;
        }

        p {
            color: var(--muted);
            margin-bottom: 28px;
        }

        .form-label { color: #f8fafc; font-weight: 500; }

        .form-control {
            height: 52px;
            border-radius: 14px;
            border: 1px solid rgba(255,255,255,0.1);
            background: rgba(255,255,255,0.05);
            color: white;
        }

        .form-control:focus {
            background: rgba(255,255,255,0.08);
            color: white;
            border-color: rgba(14,165,233,0.68);
            box-shadow: 0 0 0 0.2rem rgba(14,165,233,0.18);
        }

        .form-control::placeholder { color: #94a3b8; }

        .form-control.is-invalid {
            border-color: #f87171;
            box-shadow: 0 0 0 0.2rem rgba(248, 113, 113, 0.15);
        }

        .form-control.is-valid {
            border-color: #34d399;
            box-shadow: 0 0 0 0.2rem rgba(52, 211, 153, 0.15);
        }

        .field-feedback {
            min-height: 20px;
            margin-top: 8px;
            font-size: 13px;
            color: #fca5a5;
        }

        .field-feedback.valid {
            color: #86efac;
        }

        .btn-auth {
            height: 54px;
            width: 100%;
            border: 0;
            border-radius: 14px;
            color: white;
            font-weight: 600;
            background: linear-gradient(135deg, var(--accent), var(--accent-deep));
            box-shadow: 0 18px 34px rgba(3,105,161,0.25);
        }

        .btn-auth:hover { color: white; }

        .note {
            margin-top: 18px;
            text-align: center;
            color: var(--muted);
            font-size: 14px;
        }

        .note a {
            color: #7dd3fc;
            text-decoration: none;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="wrap">
        <span class="badge-line"><i class="fas fa-user-shield"></i> Admin Registration</span>
        <h1>Create Admin Account</h1>
        <p>Register a dedicated admin account for the hotel management dashboard.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" novalidate id="adminRegisterForm">
            <div class="mb-3">
                <label class="form-label" for="name">Full Name</label>
                <input type="text" class="form-control" id="name" name="name" placeholder="Administrator Name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                <div class="field-feedback" id="nameFeedback" aria-live="polite"></div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="email">Email Address</label>
                <input type="email" class="form-control" id="email" name="email" placeholder="admin@hotel.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                <div class="field-feedback" id="emailFeedback" aria-live="polite"></div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <input type="password" class="form-control" id="password" name="password" placeholder="At least 6 characters" required>
                <div class="field-feedback" id="passwordFeedback" aria-live="polite"></div>
            </div>

            <div class="mb-4">
                <label class="form-label" for="confirm_password">Confirm Password</label>
                <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Repeat password" required>
                <div class="field-feedback" id="confirmPasswordFeedback" aria-live="polite"></div>
            </div>

            <button type="submit" class="btn btn-auth">Create Admin Account</button>
        </form>

        <div class="note">
            Already have an admin account? <a href="login.php">Go to login</a>
        </div>
    </div>
    <script>
        const registerForm = document.getElementById('adminRegisterForm');
        const registerName = document.getElementById('name');
        const registerEmail = document.getElementById('email');
        const registerPassword = document.getElementById('password');
        const registerConfirmPassword = document.getElementById('confirm_password');
        const nameFeedback = document.getElementById('nameFeedback');
        const registerEmailFeedback = document.getElementById('emailFeedback');
        const registerPasswordFeedback = document.getElementById('passwordFeedback');
        const confirmPasswordFeedback = document.getElementById('confirmPasswordFeedback');
        const registerEmailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

        function setRegisterFieldState(field, feedback, message, isValid) {
            field.classList.remove('is-valid', 'is-invalid');
            feedback.classList.remove('valid');
            feedback.textContent = message;

            if (!message) {
                return;
            }

            if (isValid) {
                field.classList.add('is-valid');
                feedback.classList.add('valid');
            } else {
                field.classList.add('is-invalid');
            }
        }

        function validateRegisterName() {
            const value = registerName.value.trim();

            if (value === '') {
                setRegisterFieldState(registerName, nameFeedback, 'Full name is required.', false);
                return false;
            }

            if (value.length < 3) {
                setRegisterFieldState(registerName, nameFeedback, 'Name must be at least 3 characters.', false);
                return false;
            }

            setRegisterFieldState(registerName, nameFeedback, 'Name looks good.', true);
            return true;
        }

        function validateRegisterEmail() {
            const value = registerEmail.value.trim();

            if (value === '') {
                setRegisterFieldState(registerEmail, registerEmailFeedback, 'Email is required.', false);
                return false;
            }

            if (!registerEmailPattern.test(value)) {
                setRegisterFieldState(registerEmail, registerEmailFeedback, 'Enter a valid email address.', false);
                return false;
            }

            setRegisterFieldState(registerEmail, registerEmailFeedback, 'Email format looks good.', true);
            return true;
        }

        function validateRegisterPassword() {
            const value = registerPassword.value;

            if (value.trim() === '') {
                setRegisterFieldState(registerPassword, registerPasswordFeedback, 'Password is required.', false);
                return false;
            }

            if (value.length < 6) {
                setRegisterFieldState(registerPassword, registerPasswordFeedback, 'Password must be at least 6 characters.', false);
                return false;
            }

            setRegisterFieldState(registerPassword, registerPasswordFeedback, 'Password length looks good.', true);
            return true;
        }

        function validateRegisterConfirmPassword() {
            const value = registerConfirmPassword.value;

            if (value.trim() === '') {
                setRegisterFieldState(registerConfirmPassword, confirmPasswordFeedback, 'Please confirm your password.', false);
                return false;
            }

            if (value !== registerPassword.value) {
                setRegisterFieldState(registerConfirmPassword, confirmPasswordFeedback, 'Passwords do not match.', false);
                return false;
            }

            setRegisterFieldState(registerConfirmPassword, confirmPasswordFeedback, 'Passwords match.', true);
            return true;
        }

        registerName.addEventListener('input', validateRegisterName);
        registerName.addEventListener('blur', validateRegisterName);
        registerEmail.addEventListener('input', validateRegisterEmail);
        registerEmail.addEventListener('blur', validateRegisterEmail);
        registerPassword.addEventListener('input', function () {
            validateRegisterPassword();
            if (registerConfirmPassword.value !== '') {
                validateRegisterConfirmPassword();
            }
        });
        registerPassword.addEventListener('blur', validateRegisterPassword);
        registerConfirmPassword.addEventListener('input', validateRegisterConfirmPassword);
        registerConfirmPassword.addEventListener('blur', validateRegisterConfirmPassword);

        registerForm.addEventListener('submit', function (event) {
            const isNameValid = validateRegisterName();
            const isEmailValid = validateRegisterEmail();
            const isPasswordValid = validateRegisterPassword();
            const isConfirmPasswordValid = validateRegisterConfirmPassword();

            if (!isNameValid || !isEmailValid || !isPasswordValid || !isConfirmPasswordValid) {
                event.preventDefault();
            }
        });
    </script>
</body>
</html>
