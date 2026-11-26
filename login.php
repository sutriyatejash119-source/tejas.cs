<?php
require_once 'auth.php';

if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true && !empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit();
}

admin_auth_ensure_admins_table($conn);

$error = '';
$success = '';

if (isset($_GET['registered'])) {
    $success = 'Admin account created successfully. Please log in.';
} elseif (isset($_GET['deleted'])) {
    $success = 'Admin account removed successfully.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($password === '') {
        $error = 'Password is required.';
    } else {
        $admin = admin_auth_find_by_email($conn, $email);

        if (!$admin || !password_verify($password, $admin['password'])) {
            $error = 'Invalid admin email or password.';
        } else {
            $stmt = $conn->prepare('UPDATE admins SET last_login = NOW() WHERE id = ?');
            $stmt->bind_param('i', $admin['id']);
            $stmt->execute();
            $stmt->close();

            $admin['last_login'] = date('Y-m-d H:i:s');
            session_regenerate_id(true);
            admin_auth_sync_session($admin);

            header('Location: dashboard.php');
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-dark: #0f172a;
            --bg-mid: #1e293b;
            --card: rgba(15, 23, 42, 0.78);
            --accent: #f97316;
            --accent-deep: #ea580c;
            --text: #e2e8f0;
            --muted: #94a3b8;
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
                radial-gradient(circle at top left, rgba(249,115,22,0.24), transparent 32%),
                radial-gradient(circle at bottom right, rgba(59,130,246,0.16), transparent 28%),
                linear-gradient(140deg, var(--bg-dark), var(--bg-mid));
        }

        .auth-shell {
            width: 100%;
            max-width: 1024px;
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
            border-radius: 28px;
            overflow: hidden;
            background: rgba(15, 23, 42, 0.5);
            border: 1px solid rgba(255,255,255,0.08);
            box-shadow: 0 30px 70px rgba(2, 6, 23, 0.45);
            backdrop-filter: blur(18px);
        }

        .auth-hero {
            padding: 56px;
            background:
                linear-gradient(160deg, rgba(249,115,22,0.14), rgba(15,23,42,0.12)),
                url('https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1400&q=80') center/cover;
            position: relative;
            min-height: 640px;
            display: flex;
            align-items: flex-end;
        }

        .auth-hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(15,23,42,0.18), rgba(15,23,42,0.88));
        }

        .hero-copy {
            position: relative;
            z-index: 1;
            max-width: 420px;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 8px 14px;
            border-radius: 999px;
            background: rgba(255,255,255,0.12);
            color: #fff7ed;
            font-size: 13px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .hero-copy h1 {
            margin: 20px 0 14px;
            font-size: clamp(34px, 5vw, 52px);
            line-height: 1.05;
            font-weight: 700;
        }

        .hero-copy p {
            margin: 0;
            color: rgba(226,232,240,0.88);
            font-size: 15px;
            line-height: 1.8;
        }

        .auth-panel {
            padding: 48px 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--card);
        }

        .auth-card {
            width: 100%;
            max-width: 380px;
        }

        .brand {
            font-size: 28px;
            font-weight: 700;
            color: white;
            text-decoration: none;
        }

        .brand span { color: var(--accent); }

        .auth-card h2 {
            margin: 28px 0 8px;
            font-size: 32px;
            font-weight: 700;
            color: white;
        }

        .auth-card p {
            color: var(--muted);
            margin-bottom: 26px;
        }

        .form-label {
            font-weight: 500;
            color: #f8fafc;
        }

        .form-control {
            height: 52px;
            border-radius: 14px;
            border: 1px solid rgba(255,255,255,0.1);
            background: rgba(255,255,255,0.06);
            color: white;
            padding: 0 16px;
        }

        .form-control:focus {
            background: rgba(255,255,255,0.08);
            color: white;
            border-color: rgba(249,115,22,0.7);
            box-shadow: 0 0 0 0.2rem rgba(249,115,22,0.18);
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
            border: 0;
            border-radius: 14px;
            width: 100%;
            font-weight: 600;
            color: white;
            background: linear-gradient(135deg, var(--accent), var(--accent-deep));
            box-shadow: 0 18px 34px rgba(234,88,12,0.25);
        }

        .btn-auth:hover { color: white; }

        .auth-links {
            margin-top: 20px;
            color: var(--muted);
            text-align: center;
            font-size: 14px;
        }

        .auth-links a {
            color: #fdba74;
            text-decoration: none;
            font-weight: 600;
        }

        @media (max-width: 900px) {
            .auth-shell { grid-template-columns: 1fr; }
            .auth-hero { min-height: 280px; padding: 32px; }
            .auth-panel { padding: 32px 24px; }
        }
    </style>
</head>
<body>
    <div class="auth-shell">
        <section class="auth-hero">
            <div class="hero-copy">
                <span class="eyebrow"><i class="fas fa-shield-halved"></i> Admin Access</span>
                <h1>Run the hotel panel from one secure place.</h1>
                <p>Sign in with your admin account to manage hotels, offers, bookings, and customer activity across the dashboard.</p>
            </div>
        </section>

        <section class="auth-panel">
            <div class="auth-card">
                <a href="../g/index.php" class="brand">ROYAL<span>STAY</span></a>
                <h2>Admin Login</h2>
                <p>Use your admin email and password to continue to the dashboard.</p>

                <?php if ($success !== ''): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST" novalidate id="adminLoginForm">
                    <div class="mb-3">
                        <label class="form-label" for="email">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" placeholder="admin@hotel.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                        <div class="field-feedback" id="emailFeedback" aria-live="polite"></div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="password">Password</label>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required>
                        <div class="field-feedback" id="passwordFeedback" aria-live="polite"></div>
                    </div>

                    <button type="submit" class="btn btn-auth">Login to Admin Panel</button>
                </form>

                <div class="auth-links">
                    Need an admin account? <a href="register.php">Create one</a>
                </div>
            </div>
        </section>
    </div>
    <script>
        const loginForm = document.getElementById('adminLoginForm');
        const loginEmail = document.getElementById('email');
        const loginPassword = document.getElementById('password');
        const loginEmailFeedback = document.getElementById('emailFeedback');
        const loginPasswordFeedback = document.getElementById('passwordFeedback');
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

        function setFieldState(field, feedback, message, isValid) {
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

        function validateLoginEmail() {
            const value = loginEmail.value.trim();

            if (value === '') {
                setFieldState(loginEmail, loginEmailFeedback, 'Email is required.', false);
                return false;
            }

            if (!emailPattern.test(value)) {
                setFieldState(loginEmail, loginEmailFeedback, 'Enter a valid email address.', false);
                return false;
            }

            setFieldState(loginEmail, loginEmailFeedback, 'Email format looks good.', true);
            return true;
        }

        function validateLoginPassword() {
            const value = loginPassword.value;

            if (value.trim() === '') {
                setFieldState(loginPassword, loginPasswordFeedback, 'Password is required.', false);
                return false;
            }

            if (value.length < 6) {
                setFieldState(loginPassword, loginPasswordFeedback, 'Password should be at least 6 characters.', false);
                return false;
            }

            setFieldState(loginPassword, loginPasswordFeedback, 'Password length looks good.', true);
            return true;
        }

        loginEmail.addEventListener('input', validateLoginEmail);
        loginEmail.addEventListener('blur', validateLoginEmail);
        loginPassword.addEventListener('input', validateLoginPassword);
        loginPassword.addEventListener('blur', validateLoginPassword);

        loginForm.addEventListener('submit', function (event) {
            const isEmailValid = validateLoginEmail();
            const isPasswordValid = validateLoginPassword();

            if (!isEmailValid || !isPasswordValid) {
                event.preventDefault();
            }
        });
    </script>
</body>
</html>
