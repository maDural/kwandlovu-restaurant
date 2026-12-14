<?php
require_once __DIR__ . '/../config/auth.php';

$u = require_login();

$reviewError = '';
$reviewSuccess = $_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['review'] ?? '') === 'success';

// Kept so the form stays filled in if validation fails.
$orderId = 0;
$rating = 0;
$comment = '';

// Create a CSRF token for the review form.
if (empty($_SESSION['review_csrf'])) {
    $_SESSION['review_csrf'] = bin2hex(random_bytes(32));
}

// Handle review submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_review') {
    $token = $_POST['review_csrf'] ?? '';
    $orderId = (int)($_POST['order_id'] ?? 0);
    $rating = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if (!hash_equals($_SESSION['review_csrf'], $token)) {
        $reviewError = 'Your session has expired. Please refresh the page and try again.';
    } elseif ($orderId <= 0) {
        $reviewError = 'Please select a valid order.';
    } elseif ($rating < 1 || $rating > 5) {
        $reviewError = 'Please select a rating between 1 and 5 stars.';
    } elseif ($comment === '') {
        $reviewError = 'Please write a comment before submitting your review.';
    } elseif (mb_strlen($comment) > 2000) {
        $reviewError = 'Your review cannot exceed 2,000 characters.';
    } else {
        try {
            // The order must belong to this customer and be completed.
            $checkOrder = $pdo->prepare(
                "SELECT id FROM orders
                 WHERE id = ? AND user_id = ? AND status = 'completed'
                 LIMIT 1"
            );
            $checkOrder->execute([$orderId, $u['id']]);

            if (!$checkOrder->fetch()) {
                $reviewError = 'You can only review your own completed orders.';
            } else {
                $checkReview = $pdo->prepare(
                    'SELECT id FROM reviews WHERE order_id = ? AND user_id = ? LIMIT 1'
                );
                $checkReview->execute([$orderId, $u['id']]);

                if ($checkReview->fetch()) {
                    $reviewError = 'You have already submitted a review for this order.';
                } else {
                    // Save the review for administrator approval.
                    $insertReview = $pdo->prepare(
                        "INSERT INTO reviews
                         (order_id, user_id, rating, review_text, status, created_at)
                         VALUES (?, ?, ?, ?, 'pending', NOW())"
                    );
                    $insertReview->execute([$orderId, $u['id'], $rating, $comment]);

                    // Prevent accidental resubmission.
                    unset($_SESSION['review_csrf']);
                    header('Location: dashboard.php?review=success#my-reviews');
                    exit;
                }
            }
        } catch (PDOException $ex) {
            error_log('Review submission failed: ' . $ex->getMessage());
            $reviewError = $ex->getCode() === '23000'
                ? 'A review for this order has already been submitted.'
                : 'Unable to submit your review. Please try again.';
        }
    }
}

$q = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC');
$q->execute([$u['id']]);
$orders = $q->fetchAll();

// Load every order item in one query instead of one query per order
$it = $pdo->prepare(
    'SELECT oi.order_id, oi.item_name, oi.quantity, oi.unit_price
     FROM order_items oi
     INNER JOIN orders o ON o.id = oi.order_id
     WHERE o.user_id = ?'
);
$it->execute([$u['id']]);

$itemsByOrder = [];
foreach ($it->fetchAll() as $line) {
    $itemsByOrder[$line['order_id']][] = $line;
}

// Completed orders that have not been reviewed yet.
$reviewableQuery = $pdo->prepare(
    "SELECT o.id, o.created_at, o.total
     FROM orders o
     LEFT JOIN reviews r ON r.order_id = o.id
     WHERE o.user_id = ? AND o.status = 'completed' AND r.id IS NULL
     ORDER BY o.created_at DESC"
);
$reviewableQuery->execute([$u['id']]);
$reviewableOrders = $reviewableQuery->fetchAll();

// This customer's submitted reviews.
$reviewsQuery = $pdo->prepare(
    'SELECT r.id, r.order_id, r.rating, r.review_text, r.status,
            r.admin_reply, r.created_at, o.created_at AS order_date
     FROM reviews r
     INNER JOIN orders o ON o.id = r.order_id
     WHERE r.user_id = ?
     ORDER BY r.created_at DESC'
);
$reviewsQuery->execute([$u['id']]);
$customerReviews = $reviewsQuery->fetchAll();

$steps = [
    'pending'          => 'Order received',
    'confirmed'        => 'Confirmed',
    'preparing'        => 'Preparing',
    'ready'            => 'Ready',
    'out_for_delivery' => 'Out for delivery',
    'completed'        => 'Completed',
    'cancelled'        => 'Cancelled'
];

$totalOrders = count($orders);
$completedOrders = 0;
$activeOrders = 0;
$totalSpent = 0;

foreach ($orders as $order) {
    if ($order['status'] === 'completed') {
        $completedOrders++;
        $totalSpent += (float)$order['total'];
    } elseif ($order['status'] !== 'cancelled') {
        $activeOrders++;
    }
}

function statusLabel($status, $steps) {
    return $steps[$status] ?? ucfirst(str_replace('_', ' ', $status));
}

function statusClass($status) {
    if ($status === 'completed') return 'success';
    if ($status === 'cancelled') return 'cancelled';
    if ($status === 'out_for_delivery') return 'delivery';
    return 'active';
}

$firstName = explode(' ', trim($u['full_name']))[0];

$hour = (int)(new DateTime('now', new DateTimeZone('Africa/Johannesburg')))->format('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard | KwaNdlovu Restaurant</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/account.css">

    <!-- Dashboard layout and review styles -->
    <style>
        .dashboard-page { margin: 0; font-family: 'DM Sans', sans-serif; line-height: 1.5; }
        .dashboard-page *, .dashboard-page *::before, .dashboard-page *::after { box-sizing: border-box; }
        .dashboard-page h1, .dashboard-page h2 { font-family: 'Playfair Display', serif; line-height: 1.2; }
        .dashboard-page h1, .dashboard-page h2, .dashboard-page h3, .dashboard-page h4, .dashboard-page p { margin: 0; }

        .dash-top { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 14px clamp(16px, 4vw, 48px); }
        .dash-nav { display: flex !important; flex-wrap: wrap; gap: 6px; opacity: 1 !important; visibility: visible !important; }
        .dash-nav a {
            display: inline-flex !important;
            align-items: center;
            gap: 8px;
            padding: 10px 14px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: .92rem;
            opacity: 1 !important;
            visibility: visible !important;
            color: #626B65 !important;
        }
        .dash-nav i { display: inline-block !important; opacity: 1 !important; visibility: visible !important; }
        .dash-nav .nav-active { color: var(--primary) !important; background: var(--green-light); }
        .dash-nav .signout-link { color: #B94F27 !important; background: #FFF0E9; }
        .dashboard-brand {
            display: inline-flex !important;
            align-items: center !important;
            flex-direction: row !important;
            gap: 10px;
            min-width: 175px;
            min-height: 44px;
            margin: 0 !important;
            opacity: 1 !important;
            visibility: visible !important;
            color: var(--primary) !important;
            text-decoration: none !important;
        }
        .dashboard-brand .brand-mark {
            display: grid !important;
            flex: 0 0 38px;
            width: 38px !important;
            height: 38px !important;
            place-items: center;
            opacity: 1 !important;
            visibility: visible !important;
            border: 1px solid var(--orange);
            border-radius: 50%;
            color: var(--orange) !important;
            font: 700 24px 'Playfair Display', serif;
        }
        .dashboard-brand-name,
        .dashboard-brand-name small {
            display: block !important;
            opacity: 1 !important;
            visibility: visible !important;
        }

        @media (max-width: 700px) {
            .dash-top { align-items: flex-start; }
            .dash-nav { width: 100%; display: flex !important; }
            .dash-nav a { display: inline-flex !important; opacity: 1 !important; visibility: visible !important; }
        }

        .dash-wrap { width: min(1120px, 100% - 32px); margin: 32px auto; }
        .welcome-section { display: flex; align-items: center; justify-content: space-between; gap: 24px; padding: clamp(22px, 4vw, 36px); border-radius: 16px; }
        .welcome-section h1 { font-size: clamp(1.6rem, 3.5vw, 2.3rem); margin: 6px 0 8px; }
        .welcome-section p { max-width: 56ch; }
        .welcome-label { font-size: .78rem; font-weight: 700; letter-spacing: .06em; }

        .stats-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin: 20px 0 36px; }
        .stat-card { display: flex; align-items: center; gap: 14px; padding: 18px; border-radius: 14px; }
        .stat-card h2 { font-family: 'DM Sans', sans-serif; font-size: 1.5rem; font-weight: 800; font-variant-numeric: tabular-nums; }
        .stat-card span { font-weight: 600; font-size: .9rem; }
        .stat-card small { display: block; font-size: .8rem; }
        .stat-icon { flex: 0 0 46px; height: 46px; display: grid; place-items: center; border-radius: 12px; }

        .orders-heading { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; margin-bottom: 18px; scroll-margin-top: 16px; }
        .order-food-btn { display: inline-flex; align-items: center; gap: 8px; padding: 12px 20px; border-radius: 10px; text-decoration: none; font-weight: 700; }

        .orders-list { display: grid; grid-template-columns: minmax(0, 1fr); gap: 20px; }
        .order-card { padding: clamp(16px, 3vw, 26px); border-radius: 16px; }
        .order-card-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
        .order-reference { display: flex; align-items: center; gap: 12px; }
        .order-icon { flex: 0 0 44px; height: 44px; display: grid; place-items: center; border-radius: 12px; }
        .order-status { display: inline-flex; align-items: center; gap: 7px; padding: 6px 13px; border-radius: 999px; font-weight: 700; font-size: .83rem; }
        .order-status i { font-size: .45rem; }

        .order-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 14px; margin: 18px 0; padding: 16px; border-radius: 12px; }
        .order-summary span { display: block; font-size: .82rem; }
        .order-total { font-size: 1.15rem; font-variant-numeric: tabular-nums; }

        .tracking-section h4 { margin-bottom: 14px; }
        .status-track { display: grid; grid-template-columns: none; grid-auto-flow: column; grid-auto-columns: minmax(82px, 1fr); overflow-x: auto; padding-bottom: 6px; }
        .track-step { display: flex; flex-direction: column; align-items: center; text-align: center; gap: 8px; font-size: .82rem; }
        .track-step.current span { font-weight: 800; }

        .ordered-items { margin-top: 20px; }
        .ordered-items summary { cursor: pointer; display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 8px 0; }
        .ordered-item { display: flex; justify-content: space-between; gap: 16px; padding: 10px 0; font-variant-numeric: tabular-nums; }
        .item-quantity { display: inline-block; min-width: 34px; font-weight: 700; }

        .payment-notice, .cancelled-notice { display: flex; align-items: center; gap: 12px; margin-top: 16px; padding: 14px 16px; border-radius: 12px; }
        .empty-orders { text-align: center; padding: 48px 20px; border-radius: 16px; }
        .empty-orders p { max-width: 46ch; margin: 8px auto 22px; }
        .dashboard-footer { text-align: center; margin-top: 40px; font-size: .85rem; }

        .reviews-section { margin-top: 45px; scroll-margin-top: 25px; }
        .reviews-heading { margin-bottom: 20px; }
        .reviews-heading h2 { font-size: 1.7rem; margin-bottom: 7px; }
        .reviews-heading p { font-size: .9rem; }
        .review-panel, .review-card { background: white; border: 1px solid #EAECE7; border-radius: 14px; }
        .review-panel { padding: clamp(18px, 3vw, 28px); margin-bottom: 36px; }
        .review-panel h3 { font-family: 'Playfair Display', serif; font-size: 1.35rem; margin-bottom: 7px; }
        .review-description { font-size: .88rem; }
        .dashboard-page .review-description { margin-bottom: 22px; }
        .review-alert { display: flex; align-items: center; gap: 10px; padding: 13px 16px; border-radius: 10px; margin-bottom: 18px; font-size: .88rem; }
        .review-alert.success { background: #E8F4EC; color: #174D35; border: 1px solid #B8DCC3; }
        .review-alert.error { background: #FDECEC; color: #A42323; border: 1px solid #F5CACA; }
        .review-form-group { margin: 0 0 18px; padding: 0; border: 0; }
        .review-form-group > label, .review-form-group legend { display: block; padding: 0; font-size: .88rem; font-weight: 700; margin-bottom: 9px; }
        .review-form-group select, .review-form-group textarea { display: block; width: 100%; padding: 13px 14px; border: 1px solid #EAECE7; border-radius: 9px; font: inherit; font-size: 1rem; background: #fff; color: #242B26; }
        .review-form-group select:focus, .review-form-group textarea:focus { outline: 2px solid rgba(23, 77, 53, .2); border-color: #174D35; }
        .review-form-group textarea { min-height: 125px; resize: vertical; }
        .rating-input { position: relative; display: flex; flex-direction: row-reverse; justify-content: flex-end; gap: 8px; }
        .rating-input input { position: absolute; opacity: 0; pointer-events: none; }
        .rating-input label { cursor: pointer; font-size: 2rem; color: #D7D7D7; transition: color .15s; }
        .rating-input label:hover, .rating-input label:hover ~ label, .rating-input input:checked ~ label { color: #E6A12C; }
        .rating-input input:focus-visible + label { outline: 2px solid #174D35; outline-offset: 3px; }
        .submit-review-btn { display: inline-flex; align-items: center; justify-content: center; gap: 9px; border: 0; border-radius: 9px; padding: 13px 22px; background: #174D35; color: white; font-family: inherit; font-weight: 700; font-size: .9rem; cursor: pointer; transition: .2s; }
        .submit-review-btn:hover { background: #103B29; transform: translateY(-2px); }
        .review-list { display: grid; gap: 16px; }
        .review-card { padding: 20px; }
        .review-card-top { display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-bottom: 12px; }
        .review-card h4 { font-size: 1rem; margin-bottom: 5px; }
        .review-date { font-size: .78rem; }
        .review-stars { color: #E6A12C; letter-spacing: 2px; font-size: 1.05rem; margin-bottom: 10px; }
        .review-comment { font-size: .9rem; line-height: 1.8; white-space: pre-wrap; overflow-wrap: anywhere; }
        .review-status { display: inline-block; padding: 6px 11px; border-radius: 30px; font-size: .75rem; font-weight: 800; text-transform: capitalize; }
        .review-status.pending { background: #FFF4D8; color: #936600; }
        .review-status.approved { background: #E8F4EC; color: #174D35; }
        .review-status.rejected { background: #FDECEC; color: #A42323; }
        .admin-reply { margin-top: 17px; padding: 14px 16px; background: #F5F7F3; border-left: 4px solid #174D35; border-radius: 7px; }
        .admin-reply strong { display: block; font-size: .85rem; margin-bottom: 6px; }
        .admin-reply p { font-size: .85rem; line-height: 1.7; white-space: pre-wrap; overflow-wrap: anywhere; }
        .no-reviews { padding: 28px 20px; text-align: center; border-radius: 13px; border: 1px dashed #D5DDD5; }
        .no-reviews i { font-size: 1.8rem; margin-bottom: 12px; }
        .no-reviews p { font-size: .88rem; }
        @media (prefers-reduced-motion: reduce) { .submit-review-btn, .rating-input label { transition: none; } .submit-review-btn:hover { transform: none; } }

        .dashboard-page a:focus-visible, .dashboard-page summary:focus-visible { outline: 2px solid currentColor; outline-offset: 3px; }

        @media (max-width: 900px) { .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 520px) {
            .stats-grid { grid-template-columns: 1fr; }
            .welcome-icon { display: none; }
            .review-card-top { flex-direction: column; }
            .orders-heading .order-food-btn { width: 100%; justify-content: center; }
        }
    </style>
</head>

<body class="dashboard-page">

<header class="dash-top">
    <a class="account-brand dashboard-brand" href="../index.php">
        <span class="brand-mark">K</span>
        <span class="dashboard-brand-name">KWANDLOVU<small>RESTAURANT</small></span>
    </a>

    <nav class="dash-nav" aria-label="Main">
        <a href="../index.php"><i class="fa-solid fa-house" aria-hidden="true"></i> Home</a>
        <a href="../index.php#menu"><i class="fa-solid fa-utensils" aria-hidden="true"></i> Menu</a>
        <a href="#my-orders" class="nav-active" aria-current="page"><i class="fa-solid fa-receipt" aria-hidden="true"></i> My Orders</a>
        <a href="#my-reviews"><i class="fa-solid fa-star" aria-hidden="true"></i> My Reviews</a>
        <a href="../pages/logout.php" class="signout-link"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Sign Out</a>
    </nav>
</header>

<main class="dash-wrap">

    <section class="welcome-section">
        <div>
            <span class="welcome-label">CUSTOMER DASHBOARD</span>
            <h1><?= $greeting ?>, <?= e($firstName) ?></h1>
            <p>
                <?php if ($activeOrders): ?>
                    You have <?= $activeOrders ?> active <?= $activeOrders === 1 ? 'order' : 'orders' ?>. Follow the progress below.
                <?php else: ?>
                    You have no active orders. Browse the menu whenever you're ready to eat.
                <?php endif; ?>
            </p>
        </div>
        <div class="welcome-icon" aria-hidden="true"><i class="fa-solid fa-bowl-food"></i></div>
    </section>

    <section class="stats-grid" aria-label="Order summary">
        <?php
        $stats = [
            ['orange', 'fa-receipt',      'Total Orders',  $totalOrders,     'Since you joined'],
            ['green',  'fa-circle-check', 'Completed',     $completedOrders, 'Fulfilled orders'],
            ['blue',   'fa-truck-fast',   'Active Orders', $activeOrders,    'In progress now'],
            ['purple', 'fa-wallet',       'Total Spent',   'R' . number_format($totalSpent, 2), 'On completed orders']
        ];
        foreach ($stats as [$colour, $icon, $title, $value, $note]): ?>
            <div class="stat-card">
                <div class="stat-icon <?= e($colour) ?>" aria-hidden="true"><i class="fa-solid <?= e($icon) ?>"></i></div>
                <div>
                    <span><?= e($title) ?></span>
                    <h2><?= e((string)$value) ?></h2>
                    <small><?= e($note) ?></small>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="orders-heading" id="my-orders">
        <div>
            <h2>My Orders</h2>
            <p>Your order history and live progress, newest first.</p>
        </div>
        <a href="../index.php#menu" class="order-food-btn"><i class="fa-solid fa-plus" aria-hidden="true"></i> Order Food</a>
    </section>

    <?php if (!$orders): ?>

        <section class="empty-orders">
            <div class="empty-icon" aria-hidden="true"><i class="fa-solid fa-bag-shopping"></i></div>
            <h2>No orders yet</h2>
            <p>Explore the menu and place your first order. You'll be able to track it here.</p>
            <a href="../index.php#menu" class="order-food-btn">Explore the menu</a>
        </section>

    <?php else: ?>

        <div class="orders-list">
            <?php foreach ($orders as $o): ?>
                <?php
                $status = $o['status'];
                $cancelled = $status === 'cancelled';
                $isActive = !$cancelled && $status !== 'completed';
                $isDelivery = !in_array($o['order_type'], ['pickup', 'pick_up', 'collection', 'takeaway', 'dine_in'], true);
                $items = $itemsByOrder[$o['id']] ?? [];
                $itemCount = (int)array_sum(array_column($items, 'quantity'));

                $trackingSteps = [
                    'pending'          => 'Received',
                    'confirmed'        => 'Confirmed',
                    'preparing'        => 'Preparing',
                    'ready'            => 'Ready',
                    'out_for_delivery' => 'On the way',
                    'completed'        => $isDelivery ? 'Delivered' : 'Completed'
                ];
                if (!$isDelivery) {
                    unset($trackingSteps['out_for_delivery']);
                }
                $position = array_search($status, array_keys($trackingSteps), true);
                ?>

                <article class="order-card">

                    <div class="order-card-header">
                        <div class="order-reference">
                            <div class="order-icon" aria-hidden="true"><i class="fa-solid fa-bag-shopping"></i></div>
                            <div>
                                <h3>Order #<?= (int)$o['id'] ?></h3>
                                <p>Placed <?= e(date('d M Y, h:i A', strtotime($o['created_at']))) ?></p>
                            </div>
                        </div>
                        <span class="order-status <?= e(statusClass($status)) ?>">
                            <i class="fa-solid fa-circle" aria-hidden="true"></i>
                            <?= e(statusLabel($status, $steps)) ?>
                        </span>
                    </div>

                    <div class="order-summary">
                        <div>
                            <span>Order Type</span>
                            <strong><?= e(ucfirst(str_replace('_', ' ', $o['order_type']))) ?></strong>
                        </div>
                        <div>
                            <span>Payment Method</span>
                            <strong><?= $isDelivery ? 'Cash on Delivery' : 'Cash at the restaurant' ?></strong>
                        </div>
                        <div>
                            <span>Total Amount</span>
                            <strong class="order-total">R<?= number_format((float)$o['total'], 2) ?></strong>
                        </div>
                    </div>

                    <?php if ($cancelled): ?>

                        <div class="cancelled-notice">
                            <i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>
                            This order was cancelled.
                        </div>

                    <?php else: ?>

                        <div class="tracking-section">
                            <h4><i class="fa-solid fa-location-dot" aria-hidden="true"></i> Order Progress</h4>
                            <div class="status-track">
                                <?php $i = 0; foreach ($trackingSteps as $key => $label): ?>
                                    <?php $isDone = $position !== false && $position >= $i++; ?>
                                    <div class="track-step <?= $isDone ? 'done' : '' ?> <?= $status === $key ? 'current' : '' ?>"
                                        <?= $status === $key ? 'aria-current="step"' : '' ?>>
                                        <div class="track-circle" aria-hidden="true">
                                            <i class="fa-solid <?= $isDone ? 'fa-check' : 'fa-circle' ?>"></i>
                                        </div>
                                        <span><?= e($label) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                    <?php endif; ?>

                    <details class="ordered-items" <?= $isActive ? 'open' : '' ?>>
                        <summary>
                            <h4><i class="fa-solid fa-utensils" aria-hidden="true"></i> Order items (<?= $itemCount ?>)</h4>
                            <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                        </summary>

                        <?php foreach ($items as $line): ?>
                            <div class="ordered-item">
                                <div class="item-name">
                                    <span class="item-quantity"><?= (int)$line['quantity'] ?>x</span>
                                    <?= e($line['item_name']) ?>
                                </div>
                                <strong>R<?= number_format((float)$line['unit_price'] * (int)$line['quantity'], 2) ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </details>

                    <?php if ($isActive): ?>
                        <div class="payment-notice">
                            <i class="fa-solid fa-money-bill-wave" aria-hidden="true"></i>
                            <div>
                                <strong>Payment due: R<?= number_format((float)$o['total'], 2) ?></strong>
                                <p>Please have your cash ready when you <?= $isDelivery ? 'receive' : 'pay for' ?> your order.</p>
                            </div>
                        </div>
                    <?php endif; ?>

                </article>
            <?php endforeach; ?>
        </div>

    <?php endif; ?>

    <section class="reviews-section" id="my-reviews">

        <div class="reviews-heading">
            <h2>My Reviews</h2>
            <p>Share your experience and tell us what you think about KwaNdlovu Restaurant.</p>
        </div>

        <?php if ($reviewSuccess): ?>
            <div class="review-alert success" role="status">
                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                Thank you! Your review has been submitted successfully and is awaiting administrator approval.
            </div>
        <?php endif; ?>

        <?php if ($reviewError): ?>
            <div class="review-alert error" role="alert">
                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                <?= e($reviewError) ?>
            </div>
        <?php endif; ?>

        <div class="review-panel">
            <h3>Write a Review</h3>
            <p class="review-description">
                You can review an order after it has been marked as completed.
                Each completed order can only receive one review.
            </p>

            <?php if ($reviewableOrders): ?>

                <form method="POST" action="#my-reviews">
                    <input type="hidden" name="action" value="submit_review">
                    <input type="hidden" name="review_csrf" value="<?= e($_SESSION['review_csrf']) ?>">

                    <div class="review-form-group">
                        <label for="order_id">Select Completed Order</label>
                        <select name="order_id" id="order_id" required>
                            <option value="">Choose an order</option>
                            <?php foreach ($reviewableOrders as $reviewOrder): ?>
                                <option value="<?= (int)$reviewOrder['id'] ?>" <?= $orderId === (int)$reviewOrder['id'] ? 'selected' : '' ?>>
                                    Order #<?= (int)$reviewOrder['id'] ?>
                                    - <?= e(date('d M Y', strtotime($reviewOrder['created_at']))) ?>
                                    - R<?= number_format((float)$reviewOrder['total'], 2) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <fieldset class="review-form-group">
                        <legend>How would you rate your experience?</legend>
                        <div class="rating-input">
                            <?php for ($star = 5; $star >= 1; $star--): ?>
                                <input type="radio" id="star<?= $star ?>" name="rating" value="<?= $star ?>"
                                    aria-label="<?= $star ?> out of 5 stars" <?= $rating === $star ? 'checked' : '' ?> required>
                                <label for="star<?= $star ?>" title="<?= $star ?> out of 5 stars">
                                    <i class="fa-solid fa-star" aria-hidden="true"></i>
                                </label>
                            <?php endfor; ?>
                        </div>
                    </fieldset>

                    <div class="review-form-group">
                        <label for="comment">Your Review</label>
                        <textarea name="comment" id="comment" maxlength="2000" required
                            placeholder="Tell us about the food, service and your overall experience..."><?= e($comment) ?></textarea>
                    </div>

                    <button type="submit" class="submit-review-btn">
                        <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Submit Review
                    </button>
                </form>

            <?php else: ?>

                <div class="no-reviews">
                    <i class="fa-solid fa-star" aria-hidden="true"></i>
                    <h3>No Orders Available for Review</h3>
                    <p>Once one of your orders is completed, you will be able to share your experience here.</p>
                </div>

            <?php endif; ?>
        </div>

        <div class="reviews-heading">
            <h2>Your Submitted Reviews</h2>
            <p>Check the approval status and read replies from the restaurant.</p>
        </div>

        <?php if ($customerReviews): ?>

            <div class="review-list">
                <?php foreach ($customerReviews as $review): ?>
                    <article class="review-card">
                        <div class="review-card-top">
                            <div>
                                <h4>Review for Order #<?= (int)$review['order_id'] ?></h4>
                                <span class="review-date">Submitted <?= e(date('d M Y, h:i A', strtotime($review['created_at']))) ?></span>
                            </div>
                            <span class="review-status <?= e($review['status']) ?>"><?= e(ucfirst($review['status'])) ?></span>
                        </div>

                        <div class="review-stars" role="img" aria-label="<?= (int)$review['rating'] ?> out of 5 stars">
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <i class="fa-solid fa-star" aria-hidden="true" style="<?= $s <= (int)$review['rating'] ? '' : 'opacity:.25;' ?>"></i>
                            <?php endfor; ?>
                        </div>

                        <p class="review-comment"><?= e($review['review_text']) ?></p>

                        <?php if (!empty($review['admin_reply'])): ?>
                            <div class="admin-reply">
                                <strong><i class="fa-solid fa-reply" aria-hidden="true"></i> KwaNdlovu Restaurant replied:</strong>
                                <p><?= e($review['admin_reply']) ?></p>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>

        <?php else: ?>

            <div class="no-reviews">
                <i class="fa-regular fa-comment" aria-hidden="true"></i>
                <h3>No Reviews Submitted Yet</h3>
                <p>Your submitted reviews will appear here.</p>
            </div>

        <?php endif; ?>

    </section>

    <footer class="dashboard-footer">
        <p>&copy; <?= date('Y') ?> KwaNdlovu Restaurant. Made with <i class="fa-solid fa-heart" role="img" aria-label="love"></i> for our customers.</p>
    </footer>

</main>

</body>
</html>