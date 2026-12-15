
<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (isset($_SESSION['user']) || isset($_SESSION['user_id'])) {
    $loggedInUser = $_SESSION['user'] ?? [
        'role' => $_SESSION['role'] ?? 'customer'
    ];

    $_SESSION['user'] = $loggedInUser;

    if (($loggedInUser['role'] ?? '') === 'admin') {
        header('Location: ../admin/index.php');
    } else {
        header('Location: ../customer/dashboard.php');
    }
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!$pdo) {
        $error = 'Database connection failed. Please try again.';
    } elseif (
        empty($fullName) ||
        empty($email) ||
        empty($phone) ||
        empty($password) ||
        empty($confirmPassword)
    ) {
        $error = 'Please complete all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Your password must contain at least 8 characters.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Your passwords do not match.';
    } else {
        try {
            $check = $pdo->prepare(
                "SELECT id FROM users WHERE email = ? LIMIT 1"
            );
            $check->execute([$email]);

            if ($check->fetch()) {
                $error = 'An account with this email already exists.';
            } else {
                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = $pdo->prepare(
                    "INSERT INTO users
                    (full_name, email, phone, password, role, is_active, created_at)
                    VALUES (?, ?, ?, ?, 'customer', 1, NOW())"
                );

                $stmt->execute([
                    $fullName,
                    $email,
                    $phone,
                    $hashedPassword
                ]);

                header('Location: login.php?registered=1');
                exit;
            }
        } catch (PDOException $e) {
            $error = 'Unable to create your account. Please check your database setup.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | KwaNdlovu Restaurant</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body.auth-page {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: var(--cream);
        }
        .auth-header { width: 100%; height: 82px; flex: 0 0 82px; background: #171512; border-bottom: 1px solid #ffffff18; }
        .auth-header .nav-wrap { height: 82px; }
        .auth-main { flex: 1; display: grid; place-items: center; padding: 35px 24px; }
        .auth-card {
            width: min(900px, 100%);
            min-height: 650px;
            display: grid;
            grid-template-columns: 0.85fr 1.15fr;
            background: #fff;
            border: 1px solid var(--line);
            box-shadow: 0 20px 55px rgba(33,27,23,.10);
        }
        .auth-story {
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 48px 42px;
            background: linear-gradient(rgba(23,21,18,.82), rgba(23,21,18,.82)),
                        url("https://images.unsplash.com/photo-1555396273-367ea4eb4db5?w=900") center/cover no-repeat;
            color: #fff;
        }
        .auth-story h2 { font: 700 38px/1.12 var(--serif); margin: 20px 0 16px; }
        .auth-story h2 em { color: var(--orange); }
        .auth-story p { max-width: 300px; color: #d3cbc3; font-size: 13px; line-height: 1.8; }
        .auth-story small { color: #b8a99a; font-size: 10px; letter-spacing: 1.2px; }
        .auth-form { display: flex; align-items: center; padding: 38px 65px; }
        .auth-form-inner { width: 100%; max-width: 420px; margin: auto; }
        .auth-eyebrow { color: var(--orange); font-size: 10px; font-weight: 700; letter-spacing: 2.2px; text-transform: uppercase; }
        .auth-form h1 { font: 700 36px/1.15 var(--serif); margin: 10px 0 12px; }
        .auth-description { color: var(--muted); font-size: 13px; line-height: 1.8; margin-bottom: 20px; }
        .auth-message {
            margin-bottom: 16px;
            padding: 12px 14px;
            border-radius: 3px;
            font-size: 12px;
            line-height: 1.6;
            color: #8b321e;
            background: #fff1eb;
            border-left: 3px solid var(--orange);
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 13px;
        }
        .form-group.full {
            grid-column: 1 / -1;
        }
        .auth-form label { display: block; margin-bottom: 7px; font-size: 11px; font-weight: 700; }
        .auth-form input {
            width: 100%;
            height: 48px;
            border: 1px solid var(--line);
            border-radius: 3px;
            padding: 0 15px;
            background: #fff;
            color: var(--ink);
            font-family: var(--sans);
            font-size: 12px;
            outline: none;
        }
        .auth-form input:focus {
            border-color: var(--orange);
            box-shadow: 0 0 0 3px rgba(230,109,46,.10);
        }
        .auth-form .btn {
            width: 100%;
            height: 52px;
            margin-top: 16px;
            border: 0;
        }
        .auth-links {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-top: 18px;
            font-size: 11px;
            font-weight: 700;
        }
        .auth-links a { color: var(--muted); }
        .auth-links a:hover { color: var(--orange); }
        @media (max-width: 800px) {
            .auth-card { max-width: 520px; grid-template-columns: 1fr; }
            .auth-story { min-height: 220px; padding: 30px; }
            .auth-story h2 { font-size: 29px; }
            .auth-story p, .auth-story small { display: none; }
            .auth-form { padding: 40px 30px; }
        }
        @media (max-width: 480px) {
            .auth-header { height: 70px; flex-basis: 70px; }
            .auth-header .nav-wrap { height: 70px; }
            .auth-main { padding: 20px 12px; }
            .auth-story { min-height: 190px; }
            .auth-form { padding: 35px 22px; }
            .auth-form h1 { font-size: 29px; }
            .form-grid { grid-template-columns: 1fr; }
            .form-group.full { grid-column: auto; }
            .auth-links { flex-direction: column; text-align: center; }
        }
    </style>
</head>
<body class="auth-page">
    <header class="auth-header">
        <div class="container nav-wrap">
            <a class="brand" href="../index.php">
                <span class="brand-mark">K</span>
                <span>KWANDLOVU<small>RESTAURANT</small></span>
            </a>
            <div class="nav-actions">
                <a class="nav-login" href="../index.php">Home</a>
                <a class="nav-login" href="login.php">Sign in</a>
            </div>
        </div>
    </header>

    <main class="auth-main">
        <section class="auth-card">
            <aside class="auth-story">
                <div>
                    <span class="eyebrow">JOIN KWANDLOVU</span>
                    <h2>Good food brings people <em>together.</em></h2>
                    <p>Create an account to order your favourite meals and keep track of every delivery.</p>
                </div>
                <small>Fresh food. Great taste.</small>
            </aside>

            <div class="auth-form">
                <div class="auth-form-inner">
                    <span class="auth-eyebrow">New account</span>
                    <h1>Create account</h1>
                    <p class="auth-description">
                        Complete your details to start ordering.
                    </p>

                    <?php if ($error): ?>
                        <div class="auth-message">
                            <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="register.php">
                        <div class="form-grid">
                            <div class="form-group full">
                                <label for="full_name">Full name</label>
                                <input
                                    type="text"
                                    id="full_name"
                                    name="full_name"
                                    placeholder="Enter your full name"
                                    value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>"
                                    autocomplete="name"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label for="email">Email address</label>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    placeholder="Email address"
                                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                    autocomplete="email"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label for="phone">Phone number</label>
                                <input
                                    type="tel"
                                    id="phone"
                                    name="phone"
                                    placeholder="Phone number"
                                    value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                                    autocomplete="tel"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label for="password">Password</label>
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    placeholder="Minimum 8 characters"
                                    minlength="8"
                                    autocomplete="new-password"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label for="confirm_password">Confirm password</label>
                                <input
                                    type="password"
                                    id="confirm_password"
                                    name="confirm_password"
                                    placeholder="Confirm password"
                                    minlength="8"
                                    autocomplete="new-password"
                                    required
                                >
                            </div>
                        </div>

                        <button type="submit" class="btn">
                            Create account <span>→</span>
                        </button>
                    </form>

                    <div class="auth-links">
                        <a href="login.php">Already have an account?</a>
                        <a href="../index.php">Back to restaurant</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

</body>
</html>
