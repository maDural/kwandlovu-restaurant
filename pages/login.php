<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (isset($_SESSION['user']) || isset($_SESSION['user_id'])) {
    $loggedInUser = $_SESSION['user'] ?? [
        'id' => $_SESSION['user_id'] ?? null,
        'full_name' => $_SESSION['full_name'] ?? '',
        'email' => $_SESSION['email'] ?? '',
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
$success = isset($_GET['registered'])
    ? 'Your account has been created successfully. Please sign in.'
    : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!$pdo) {
        $error = 'Database connection failed.';
    } elseif (empty($email) || empty($password)) {
        $error = 'Please enter your email and password.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'SELECT id, full_name, email, password, role, is_active
                 FROM users
                 WHERE email = ?
                 LIMIT 1'
            );
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                if (isset($user['is_active']) && !$user['is_active']) {
                    $error = 'Your account has been deactivated. Please contact the restaurant.';
                } else {
                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['user'] = [
                        'id' => (int) $user['id'],
                        'full_name' => $user['full_name'],
                        'email' => $user['email'],
                        'role' => $user['role']
                    ];

                    header('Location: ' . (
                        $user['role'] === 'admin'
                            ? '../admin/index.php'
                            : '../customer/dashboard.php'
                    ));
                    exit;
                }
            } else {
                $error = 'Invalid email address or password.';
            }
        } catch (PDOException $e) {
            $error = 'Unable to sign in. Please check your database setup.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | KwaNdlovu Restaurant</title>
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
        .auth-header {
            width: 100%;
            height: 82px;
            flex: 0 0 82px;
            background: #171512;
            border-bottom: 1px solid #ffffff18;
        }
        .auth-header .nav-wrap {
            height: 82px;
        }
        .auth-main {
            flex: 1;
            display: grid;
            place-items: center;
            padding: 55px 24px;
        }
        .auth-card {
            width: min(900px, 100%);
            min-height: 520px;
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
            background:
                linear-gradient(rgba(23,21,18,.82), rgba(23,21,18,.82)),
                url("https://images.unsplash.com/photo-1555396273-367ea4eb4db5?w=900") center/cover no-repeat;
            color: #fff;
        }
        .auth-story h2 {
            font: 700 38px/1.12 var(--serif);
            margin: 20px 0 16px;
        }
        .auth-story h2 em {
            color: var(--orange);
        }
        .auth-story p {
            max-width: 300px;
            color: #d3cbc3;
            font-size: 13px;
            line-height: 1.8;
        }
        .auth-story small {
            color: #b8a99a;
            font-size: 10px;
            letter-spacing: 1.2px;
        }
        .auth-form {
            display: flex;
            align-items: center;
            padding: 55px 65px;
        }
        .auth-form-inner {
            width: 100%;
            max-width: 420px;
            margin: auto;
        }
        .auth-eyebrow {
            color: var(--orange);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 2.2px;
            text-transform: uppercase;
        }
        .auth-form h1 {
            font: 700 36px/1.15 var(--serif);
            margin: 10px 0 12px;
        }
        .auth-description {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.8;
            margin-bottom: 28px;
        }
        .auth-message {
            margin-bottom: 18px;
            padding: 12px 14px;
            border-radius: 3px;
            font-size: 12px;
            line-height: 1.6;
        }
        .auth-message.success {
            color: #1f6a45;
            background: #edf7f0;
            border-left: 3px solid #3d9a67;
        }
        .auth-message.error {
            color: #8b321e;
            background: #fff1eb;
            border-left: 3px solid var(--orange);
        }
        .auth-form label {
            display: block;
            margin-bottom: 8px;
            font-size: 11px;
            font-weight: 700;
        }
        .password-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .forgot-password {
            margin-bottom: 8px;
            color: var(--orange);
            font-size: 11px;
            font-weight: 700;
        }
        .forgot-password:hover {
            color: #c95720;
        }
        .auth-form input {
            width: 100%;
            height: 52px;
            border: 1px solid var(--line);
            border-radius: 3px;
            padding: 0 15px;
            background: #fff;
            color: var(--ink);
            font-family: var(--sans);
            font-size: 13px;
            outline: none;
        }
        .auth-form input:focus {
            border-color: var(--orange);
            box-shadow: 0 0 0 3px rgba(230,109,46,.10);
        }
        .auth-form .form-group + .form-group {
            margin-top: 18px;
        }
        .auth-form .btn {
            width: 100%;
            height: 52px;
            margin-top: 18px;
            border: 0;
        }
        .auth-links {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-top: 22px;
            font-size: 11px;
            font-weight: 700;
        }
        .auth-links a {
            color: var(--muted);
        }
        .auth-links a:hover {
            color: var(--orange);
        }
        @media (max-width: 800px) {
            .auth-card {
                max-width: 520px;
                grid-template-columns: 1fr;
            }
            .auth-story {
                min-height: 220px;
                padding: 30px;
            }
            .auth-story h2 {
                font-size: 29px;
            }
            .auth-story p,
            .auth-story small {
                display: none;
            }
            .auth-form {
                padding: 45px 30px;
            }
        }
        @media (max-width: 480px) {
            .auth-header {
                height: 70px;
                flex-basis: 70px;
            }
            .auth-header .nav-wrap {
                height: 70px;
            }
            .auth-main {
                padding: 20px 12px;
            }
            .auth-story {
                min-height: 190px;
            }
            .auth-form {
                padding: 35px 22px;
            }
            .auth-form h1 {
                font-size: 29px;
            }
            .auth-links {
                flex-direction: column;
                text-align: center;
            }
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
                <a class="nav-login" href="register.php">Create account</a>
            </div>
        </div>
    </header>

    <main class="auth-main">
        <section class="auth-card">
            <aside class="auth-story">
                <div>
                    <span class="eyebrow">WELCOME BACK</span>
                    <h2>Good food brings people <em>together.</em></h2>
                    <p>Sign in to order your favourite meals and keep track of your restaurant orders.</p>
                </div>
                <small>Fresh food. Great taste.</small>
            </aside>

            <div class="auth-form">
                <div class="auth-form-inner">
                    <span class="auth-eyebrow">Account access</span>
                    <h1>Sign in</h1>
                    <p class="auth-description">
                        Enter your email and password to continue.
                    </p>

                    <?php if ($success): ?>
                        <div class="auth-message success">
                            <?= htmlspecialchars($success) ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="auth-message error">
                            <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="login.php">
                        <div class="form-group">
                            <label for="email">Email address</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                placeholder="Enter your email address"
                                autocomplete="email"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <div class="password-label">
                                <label for="password">Password</label>
                                <a class="forgot-password" href="forgot_password.php">
                                    Forgot password?
                                </a>
                            </div>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                            >
                        </div>

                        <button type="submit" class="btn">
                            Sign in <span>→</span>
                        </button>
                    </form>

                    <div class="auth-links">
                        <a href="register.php">Create an account</a>
                        <a href="../index.php">Back to restaurant</a>
                    </div>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
