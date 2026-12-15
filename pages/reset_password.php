<?php
session_start();
require_once __DIR__ . '/../config/database.php';

header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store, no-cache, must-revalidate');

$error = '';
$success = '';
$validReset = null;
$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));

if (empty($_SESSION['reset_password_csrf'])) {
    $_SESSION['reset_password_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['reset_password_csrf'];

function resetPageEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if (!$pdo) {
    $error = 'Password reset is temporarily unavailable. Please try again later.';
} elseif (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    $error = 'This password reset link is invalid or has expired.';
} else {
    try {
        $statement = $pdo->prepare(
            'SELECT r.id, r.user_id, u.full_name, u.email
             FROM password_resets r
             INNER JOIN users u ON u.id = r.user_id
             WHERE r.token = ? AND r.expires_at > NOW()
             LIMIT 1'
        );
        $statement->execute([hash('sha256', $token)]);
        $validReset = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$validReset) {
            $error = 'This password reset link is invalid or has expired.';
        }
    } catch (Throwable $e) {
        $error = 'Unable to verify this reset link. Please try again later.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$success) {
    if (!isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['reset_password_csrf'], $_POST['csrf_token'])) {
        $error = 'Your session has expired. Please refresh the page and try again.';
    } elseif (!$validReset) {
        $error = 'This password reset link is invalid or has expired.';
    } else {
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (strlen($password) < 8) {
            $error = 'Your password must contain at least 8 characters.';
        } elseif ($password !== $confirmPassword) {
            $error = 'The passwords do not match.';
        } else {
            try {
                $pdo->beginTransaction();

                $current = $pdo->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
                $current->execute([$validReset['user_id']]);
                $currentHash = $current->fetchColumn();

                if ($currentHash && password_verify($password, $currentHash)) {
                    $pdo->rollBack();
                    $error = 'Choose a password that is different from your current password.';
                } else {
                $update = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
                $update->execute([
                    password_hash($password, PASSWORD_DEFAULT),
                    $validReset['user_id']
                ]);

                $delete = $pdo->prepare('DELETE FROM password_resets WHERE id = ? AND user_id = ?');
                $delete->execute([$validReset['id'], $validReset['user_id']]);

                if ($delete->rowCount() !== 1) {
                    throw new RuntimeException('Reset link has already been used.');
                }

                $pdo->commit();

                $success = 'Your password has been reset successfully.';
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'Unable to reset your password. Please try again.';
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
    <meta name="referrer" content="no-referrer">
    <title>Reset Password | KwaNdlovu Restaurant</title>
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
        .auth-form .form-group + .form-group { margin-top: 18px; }
        .password-hint { color: var(--muted); font-size: 10px; margin-top: 7px; }
        .auth-form .btn { width: 100%; height: 52px; margin-top: 18px; border: 0; }
        .auth-links { display: flex; justify-content: space-between; gap: 15px; margin-top: 22px; font-size: 11px; font-weight: 700; }
        .auth-links a { color: var(--muted); }
        .auth-links a:hover { color: var(--orange); }
        .success-icon {
            width: 68px; height: 68px; border-radius: 50%; display: grid; place-items: center;
            margin-bottom: 20px; background: #edf7f0; color: #1f6a45; font-size: 30px;
        }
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
                    <p>Choose a secure new password and get back to your favourite KwaNdlovu meals.</p>
                </div>
                <small>Secure password recovery</small>
            </aside>

            <div class="auth-form">
                <div class="auth-form-inner">
                    <?php if ($success): ?>
                        <div class="success-icon">✓</div>
                        <span class="auth-eyebrow">Password updated</span>
                        <h1>All done</h1>
                        <p class="auth-description">Your password has been reset successfully.</p>
                        <div class="auth-message success">
                            <?= resetPageEscape($success) ?>
                        </div>
                        <a class="btn" style="width:100%" href="login.php">
                            Continue to login <span>→</span>
                        </a>
                    <?php elseif ($validReset): ?>
                        <span class="auth-eyebrow">Create a new password</span>
                        <h1>Reset your password</h1>
                        <p class="auth-description">
                            Use at least 8 characters for a strong new password.
                        </p>

                        <?php if ($error): ?>
                            <div class="auth-message error">
                                <?= resetPageEscape($error) ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="reset_password.php">
                            <input type="hidden" name="csrf_token" value="<?= resetPageEscape($csrfToken) ?>">
                            <input type="hidden" name="token" value="<?= resetPageEscape($token) ?>">
                            <div class="form-group">
                                <label for="password">New password</label>
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    minlength="8"
                                    autocomplete="new-password"
                                    required
                                >
                                <p class="password-hint">Use at least 8 characters.</p>
                            </div>
                            <div class="form-group">
                                <label for="confirm_password">Confirm new password</label>
                                <input
                                    type="password"
                                    id="confirm_password"
                                    name="confirm_password"
                                    minlength="8"
                                    autocomplete="new-password"
                                    required
                                >
                            </div>
                            <button type="submit" class="btn">Update password <span>→</span></button>
                        </form>
                        <div class="auth-links">
                            <a href="forgot_password.php">Request another link</a>
                            <a href="login.php">Back to login</a>
                        </div>
                    <?php else: ?>
                        <span class="auth-eyebrow">Link unavailable</span>
                        <h1>Reset link invalid</h1>
                        <div class="auth-message error">
                            <?= resetPageEscape($error) ?>
                        </div>
                        <div class="auth-links">
                            <a href="forgot_password.php">Request a new link</a>
                            <a href="login.php">Back to login</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
