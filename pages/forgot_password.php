<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$message = '';
$messageType = '';
$email = '';

if (empty($_SESSION['forgot_password_csrf'])) {
    $_SESSION['forgot_password_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['forgot_password_csrf'];

function resetEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['forgot_password_csrf'], $_POST['csrf_token'])) {
        $message = 'Your session has expired. Please refresh the page and try again.';
        $messageType = 'error';
    } else {
        $email = strtolower(trim($_POST['email'] ?? ''));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Please enter a valid email address.';
            $messageType = 'error';
        } elseif (!$pdo) {
            $message = 'Password reset is temporarily unavailable. Please try again later.';
            $messageType = 'error';
        } else {
            try {
                $statement = $pdo->prepare(
                    'SELECT id, full_name, email
                     FROM users
                     WHERE LOWER(email) = ?
                     LIMIT 1'
                );
                $statement->execute([$email]);
                $user = $statement->fetch(PDO::FETCH_ASSOC);

                if ($user) {
                    $rawToken = bin2hex(random_bytes(32));
                    $tokenHash = hash('sha256', $rawToken);

                    $pdo->beginTransaction();
                    $delete = $pdo->prepare('DELETE FROM password_resets WHERE user_id = ?');
                    $delete->execute([$user['id']]);

                    $insert = $pdo->prepare(
                        'INSERT INTO password_resets (user_id, token, expires_at)
                         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))'
                    );
                    $insert->execute([$user['id'], $tokenHash]);
                    $pdo->commit();

                    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
                    $protocol = $isHttps ? 'https' : 'http';
                    $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
                    $resetLink = $protocol . '://' . $_SERVER['HTTP_HOST']
                        . $basePath . '/reset_password.php?token=' . urlencode($rawToken);

                    $serverName = strtolower((string) ($_SERVER['SERVER_NAME'] ?? ''));
                    $isLocal = in_array($serverName, ['localhost', '127.0.0.1', '::1'], true);

                    if ($isLocal) {
                        header('Location: reset_password.php?token=' . urlencode($rawToken));
                        exit;
                    }

                    $subject = 'Reset your KwaNdlovu Restaurant password';
                    $body = "Hello {$user['full_name']},\n\n";
                    $body .= "Use this secure link to reset your password:\n{$resetLink}\n\n";
                    $body .= "This link expires in one hour.\n";
                    $headers = "From: KwaNdlovu Restaurant <no-reply@kwandlovu.co.za>\r\n"
                        . "Content-Type: text/plain; charset=UTF-8\r\n";
                    @mail($user['email'], $subject, $body, $headers);
                }

                if (!isset($message) || $message === '') {
                    $message = 'If an account exists with that email address, a password reset link has been sent.';
                    $messageType = 'success';
                }
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $message = 'Password reset is temporarily unavailable. Please try again later.';
                $messageType = 'error';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | KwaNdlovu Restaurant</title>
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
        .auth-main { flex: 1; display: grid; place-items: center; padding: 55px 24px; }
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
            background: linear-gradient(rgba(23,21,18,.82), rgba(23,21,18,.82)),
                        url("https://images.unsplash.com/photo-1555396273-367ea4eb4db5?w=900") center/cover no-repeat;
            color: #fff;
        }
        .auth-story h2 { font: 700 38px/1.12 var(--serif); margin: 20px 0 16px; }
        .auth-story h2 em { color: var(--orange); }
        .auth-story p { max-width: 300px; color: #d3cbc3; font-size: 13px; line-height: 1.8; }
        .auth-story small { color: #b8a99a; font-size: 10px; letter-spacing: 1.2px; }
        .auth-form { display: flex; align-items: center; padding: 55px 65px; }
        .auth-form-inner { width: 100%; max-width: 420px; margin: auto; }
        .auth-eyebrow { color: var(--orange); font-size: 10px; font-weight: 700; letter-spacing: 2.2px; text-transform: uppercase; }
        .auth-form h1 { font: 700 36px/1.15 var(--serif); margin: 10px 0 12px; }
        .auth-description { color: var(--muted); font-size: 13px; line-height: 1.8; margin-bottom: 28px; }
        .auth-message { margin-bottom: 18px; padding: 12px 14px; border-radius: 3px; font-size: 12px; line-height: 1.6; }
        .auth-message.success { color: #1f6a45; background: #edf7f0; border-left: 3px solid #3d9a67; }
        .auth-message.error { color: #8b321e; background: #fff1eb; border-left: 3px solid var(--orange); }
        .auth-form label { display: block; margin-bottom: 8px; font-size: 11px; font-weight: 700; }
        .auth-form input {
            width: 100%; height: 52px; border: 1px solid var(--line); border-radius: 3px;
            padding: 0 15px; background: #fff; color: var(--ink); font-family: var(--sans); font-size: 13px; outline: none;
        }
        .auth-form input:focus { border-color: var(--orange); box-shadow: 0 0 0 3px rgba(230,109,46,.10); }
        .auth-form .btn { width: 100%; height: 52px; margin-top: 18px; border: 0; }
        .auth-links { display: flex; justify-content: space-between; gap: 15px; margin-top: 22px; font-size: 11px; font-weight: 700; }
        .auth-links a { color: var(--muted); }
        .auth-links a:hover { color: var(--orange); }
        @media (max-width: 800px) {
            .auth-card { max-width: 520px; grid-template-columns: 1fr; }
            .auth-story { min-height: 220px; padding: 30px; }
            .auth-story h2 { font-size: 29px; }
            .auth-story p, .auth-story small { display: none; }
            .auth-form { padding: 45px 30px; }
        }
        @media (max-width: 480px) {
            .auth-header { height: 70px; flex-basis: 70px; }
            .auth-header .nav-wrap { height: 70px; }
            .auth-main { padding: 20px 12px; }
            .auth-story { min-height: 190px; }
            .auth-form { padding: 35px 22px; }
            .auth-form h1 { font-size: 29px; }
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
                    <span class="eyebrow">ACCOUNT RECOVERY</span>
                    <h2>Good food brings people <em>together.</em></h2>
                    <p>Recover your account and get back to your favourite KwaNdlovu meals.</p>
                </div>
                <small>Secure password recovery</small>
            </aside>

            <div class="auth-form">
                <div class="auth-form-inner">
                    <span class="auth-eyebrow">Forgot password</span>
                    <h1>Reset your password</h1>
                    <p class="auth-description">
                        Enter the email address connected to your account.
                        Continue to choose a secure new password.
                    </p>

                    <?php if ($message): ?>
                        <div class="auth-message <?= resetEscape($messageType) ?>">
                            <?= resetEscape($message) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="forgot_password.php">
                        <input type="hidden" name="csrf_token" value="<?= resetEscape($csrfToken) ?>">
                        <label for="email">Email address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?= resetEscape($email) ?>"
                            placeholder="Enter your registered email"
                            autocomplete="email"
                            required
                        >
                        <button type="submit" class="btn">Continue to reset password <span>→</span></button>
                    </form>

                    <div class="auth-links">
                        <a href="login.php">← Back to login</a>
                        <a href="../index.php">Back to restaurant</a>
                    </div>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
