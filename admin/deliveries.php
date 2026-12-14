
<?php
require_once __DIR__ . '/../config/auth.php';

require_admin();

$allowed = [
    'pending',
    'confirmed',
    'preparing',
    'ready',
    'out_for_delivery',
    'completed',
    'cancelled'
];

$notice = '';

/* =========================================
   UPDATE DELIVERY INFORMATION
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $id = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $person = trim($_POST['delivery_person'] ?? '');
    $notes = trim($_POST['delivery_notes'] ?? '');

    if ($id <= 0) {
        $notice = 'Invalid order selected.';

    } elseif (!in_array($status, $allowed, true)) {
        $notice = 'Invalid order status.';

    } else {

        $q = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
        $q->execute([$id]);

        $order = $q->fetch();

        if ($order) {

            $up = $pdo->prepare(
                'UPDATE orders
                 SET status = ?,
                     delivery_person = ?,
                     delivery_notes = ?,
                     delivered_at = IF(? = "completed", NOW(), delivered_at)
                 WHERE id = ?'
            );

            $up->execute([
                $status,
                $person ?: null,
                $notes ?: null,
                $status,
                $id
            ]);

            /* Send status notification when status changes */

            if ($order['status'] !== $status) {

                require_once __DIR__ . '/../includes/notifications.php';

                try {
                    send_order_status_email($pdo, $order, $status);

                } catch (Throwable $e) {
                    error_log('Order email log: ' . $e->getMessage());
                }
            }

            header('Location: deliveries.php?updated=1');
            exit;

        } else {
            $notice = 'Order not found.';
        }
    }
}

/* =========================================
   FETCH ACTIVE DELIVERIES
========================================= */

$rows = $pdo->query(
    "SELECT *
     FROM orders
     WHERE status NOT IN ('completed', 'cancelled')
     ORDER BY
        FIELD(
            status,
            'out_for_delivery',
            'ready',
            'preparing',
            'confirmed',
            'pending'
        ),
        created_at ASC"
)->fetchAll();

/* =========================================
   DELIVERY STATISTICS
========================================= */

$totalActive = count($rows);
$pendingCount = 0;
$preparingCount = 0;
$readyCount = 0;
$outForDeliveryCount = 0;
$assignedCount = 0;

foreach ($rows as $r) {

    switch ($r['status']) {

        case 'pending':
        case 'confirmed':
            $pendingCount++;
            break;

        case 'preparing':
            $preparingCount++;
            break;

        case 'ready':
            $readyCount++;
            break;

        case 'out_for_delivery':
            $outForDeliveryCount++;
            break;
    }

    if (!empty($r['delivery_person'])) {
        $assignedCount++;
    }
}

function deliveryStatusClass($status) {

    $classes = [
        'pending' => 'pending',
        'confirmed' => 'confirmed',
        'preparing' => 'preparing',
        'ready' => 'ready',
        'out_for_delivery' => 'delivery',
        'completed' => 'completed',
        'cancelled' => 'cancelled'
    ];

    return $classes[$status] ?? 'pending';
}

function deliveryStatusLabel($status) {
    return ucwords(str_replace('_', ' ', $status));
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Delivery Management | KwaNdlovu Restaurant</title>

    <link rel="stylesheet" href="../assets/css/account.css">
    <link rel="stylesheet" href="../assets/css/phase4.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>

        :root {
            --green: #174D35;
            --green-dark: #103B29;
            --orange: #D97732;
            --cream: #F8F6F0;
            --white: #FFFFFF;
            --text: #242B26;
            --muted: #7C857F;
            --border: #EAECE7;
            --light-green: #E8F4EC;
            --red: #C94343;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--cream);
            color: var(--text);
            font-family: 'DM Sans', sans-serif;
        }

        /* HEADER */

        .admin-header {
            background: var(--green-dark);
            color: white;
            padding: 0 5%;
            min-height: 76px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 25px;
            flex-wrap: wrap;
        }

        .admin-brand {
            text-decoration: none;
            color: white;
            font-family: 'Playfair Display', serif;
            font-size: 23px;
            font-weight: 800;
            letter-spacing: .5px;
        }

        .admin-brand span {
            display: block;
            color: #E7B18A;
            font-family: 'DM Sans', sans-serif;
            font-size: 10px;
            letter-spacing: 3px;
            margin-top: 2px;
        }

        .admin-nav {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .admin-nav a {
            color: #E8EFEA;
            text-decoration: none;
            padding: 11px 13px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            transition: .2s;
        }

        .admin-nav a:hover,
        .admin-nav a.active {
            background: rgba(255,255,255,.13);
            color: white;
        }

        .admin-nav a.logout {
            background: var(--orange);
            color: white;
            margin-left: 5px;
        }

        .admin-nav a.logout:hover {
            background: #C36525;
        }

        /* MAIN CONTENT */

        .delivery-container {
            max-width: 1500px;
            margin: auto;
            padding: 38px 5% 70px;
        }

        .page-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 20px;
            margin-bottom: 28px;
            flex-wrap: wrap;
        }

        .page-heading h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(28px, 4vw, 38px);
            color: var(--green-dark);
            margin: 0 0 7px;
        }

        .page-heading p {
            margin: 0;
            color: var(--muted);
            font-size: 14px;
        }

        .page-tag {
            background: var(--light-green);
            color: var(--green);
            padding: 10px 15px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 700;
        }

        /* ALERTS */

        .alert {
            padding: 14px 17px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert.success {
            color: #237444;
            background: #E8F4EC;
            border: 1px solid #CDE7D4;
        }

        .alert.error {
            color: #B13E3E;
            background: #FCEAEA;
            border: 1px solid #F3CCCC;
        }

        /* STATISTICS */

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 15px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 19px;
            display: flex;
            align-items: center;
            gap: 13px;
            box-shadow: 0 5px 20px rgba(20,50,30,.035);
        }

        .stat-icon {
            width: 43px;
            height: 43px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            font-size: 17px;
            background: var(--light-green);
            color: var(--green);
            flex-shrink: 0;
        }

        .stat-icon.orange {
            background: #FFF0E5;
            color: var(--orange);
        }

        .stat-icon.red {
            background: #FCEAEA;
            color: var(--red);
        }

        .stat-icon.blue {
            background: #EAF1FA;
            color: #4776B5;
        }

        .stat-card h3 {
            margin: 0;
            font-size: 25px;
            color: var(--green-dark);
        }

        .stat-card p {
            margin: 4px 0 0;
            font-size: 11px;
            color: var(--muted);
        }

        /* PANEL */

        .delivery-panel {
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(20,50,30,.035);
        }

        .panel-heading {
            margin-bottom: 20px;
        }

        .panel-heading h2 {
            font-family: 'Playfair Display', serif;
            color: var(--green-dark);
            font-size: 22px;
            margin: 0 0 6px;
        }

        .panel-heading p {
            color: var(--muted);
            font-size: 13px;
            margin: 0;
        }

        /* TOOLBAR */

        .delivery-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .search-box {
            position: relative;
            flex: 1;
            min-width: 220px;
            max-width: 400px;
        }

        .search-box i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--muted);
        }

        .search-box input {
            width: 100%;
            padding: 12px 14px 12px 40px;
            border: 1px solid var(--border);
            border-radius: 9px;
            font-family: inherit;
            outline: none;
        }

        .search-box input:focus {
            border-color: var(--green);
        }

        .status-filter {
            padding: 12px;
            border: 1px solid var(--border);
            border-radius: 9px;
            background: white;
            font-family: inherit;
            min-width: 180px;
        }

        /* TABLE */

        .table-scroll {
            overflow-x: auto;
            width: 100%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1150px;
        }

        th {
            background: #F5F7F3;
            color: #66736A;
            text-align: left;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .7px;
            padding: 15px 13px;
            font-weight: 800;
        }

        td {
            padding: 17px 13px;
            border-bottom: 1px solid var(--border);
            font-size: 12px;
            vertical-align: top;
        }

        tbody tr:hover {
            background: #FCFDFB;
        }

        .order-number {
            color: var(--green);
            font-size: 14px;
            font-weight: 800;
        }

        .order-date {
            display: block;
            color: var(--muted);
            margin-top: 6px;
            font-size: 11px;
        }

        .order-total {
            display: block;
            color: var(--green-dark);
            font-size: 13px;
            font-weight: 800;
            margin-top: 6px;
        }

        .customer-name {
            display: block;
            font-weight: 800;
            color: var(--green-dark);
            margin-bottom: 7px;
        }

        .contact-details {
            color: #56635A;
            line-height: 1.9;
        }

        .contact-details i {
            width: 16px;
            color: var(--green);
        }

        .delivery-address {
            max-width: 220px;
            line-height: 1.7;
            color: #56635A;
            overflow-wrap: anywhere;
        }

        .delivery-person {
            display: inline-block;
            margin-top: 8px;
            padding: 7px 10px;
            background: #F0F3EF;
            border-radius: 7px;
            color: var(--green-dark);
            font-size: 11px;
            font-weight: 700;
        }

        .delivery-person.unassigned {
            background: #FFF4D8;
            color: #9A6500;
        }

        .delivery-notes {
            display: block;
            margin-top: 7px;
            max-width: 190px;
            color: var(--muted);
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        /* STATUS BADGES */

        .status {
            display: inline-block;
            padding: 7px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 800;
            white-space: nowrap;
        }

        .status.pending {
            color: #9A6500;
            background: #FFF4D8;
        }

        .status.confirmed {
            color: #3569A6;
            background: #E8F1FC;
        }

        .status.preparing {
            color: #A45C20;
            background: #FFF0E5;
        }

        .status.ready {
            color: #26734A;
            background: #E5F5E9;
        }

        .status.delivery {
            color: #6545A0;
            background: #F0EAFE;
        }

        .status.completed {
            color: #237444;
            background: #E8F4EC;
        }

        .status.cancelled {
            color: #B13E3E;
            background: #FCEAEA;
        }

        /* DELIVERY FORM */

        .delivery-form {
            min-width: 220px;
            background: #FCFDFB;
            border: 1px solid var(--border);
            border-radius: 11px;
            padding: 13px;
        }

        .delivery-form label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            color: var(--green-dark);
            margin-bottom: 7px;
        }

        .delivery-form input,
        .delivery-form textarea,
        .delivery-form select {
            width: 100%;
            padding: 10px 11px;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: white;
            font-family: inherit;
            font-size: 11px;
            outline: none;
            margin-bottom: 12px;
            color: var(--text);
        }

        .delivery-form input:focus,
        .delivery-form textarea:focus,
        .delivery-form select:focus {
            border-color: var(--green);
            box-shadow: 0 0 0 3px rgba(23,77,53,.07);
        }

        .delivery-form textarea {
            resize: vertical;
            min-height: 65px;
        }

        .btn-save {
            width: 100%;
            border: none;
            border-radius: 8px;
            padding: 11px;
            cursor: pointer;
            background: var(--green);
            color: white;
            font-family: inherit;
            font-size: 11px;
            font-weight: 800;
            transition: .2s;
        }

        .btn-save:hover {
            background: var(--green-dark);
        }

        /* EMPTY STATE */

        .empty-state {
            text-align: center;
            padding: 55px 15px;
            color: var(--muted);
        }

        .empty-state i {
            font-size: 40px;
            color: #A9B8AD;
            margin-bottom: 12px;
        }

        .empty-state h3 {
            color: var(--green-dark);
            margin: 8px 0;
        }

        .no-results {
            display: none;
            text-align: center;
            padding: 25px;
            color: var(--muted);
        }

        /* RESPONSIVE */

        @media (max-width: 1150px) {
            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 800px) {
            .admin-header {
                padding: 16px 5%;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 600px) {
            .admin-header {
                align-items: flex-start;
            }

            .admin-nav {
                width: 100%;
            }

            .admin-nav a {
                padding: 9px 10px;
                font-size: 11px;
            }

            .delivery-container {
                padding: 27px 4% 50px;
            }

            .delivery-panel {
                padding: 17px;
            }

            .stat-card {
                padding: 13px;
                gap: 9px;
            }

            .stat-icon {
                width: 36px;
                height: 36px;
                font-size: 14px;
            }

            .stat-card h3 {
                font-size: 21px;
            }

            .stat-card p {
                font-size: 10px;
            }
        }

    </style>

</head>

<body>

<!-- =========================================
     ADMIN HEADER
========================================= -->

<header class="admin-header">

    <a href="../index.php" class="admin-brand">
        KWANDLOVU
        <span>RESTAURANT ADMINISTRATION</span>
    </a>

    <nav class="admin-nav">

        <a href="../index.php">
            <i class="fa-solid fa-house"></i> Home
        </a>

        <a href="index.php">
            <i class="fa-solid fa-gauge-high"></i> Dashboard
        </a>

        <a href="orders.php">
            <i class="fa-solid fa-receipt"></i> Orders
        </a>

        <a href="deliveries.php" class="active">
            <i class="fa-solid fa-truck"></i> Deliveries
        </a>

        <a href="reviews.php">
            <i class="fa-solid fa-star"></i> Reviews
        </a>

        <a href="analytics.php">
            <i class="fa-solid fa-chart-line"></i> Analytics
        </a>

        <a href="menu.php">
            <i class="fa-solid fa-utensils"></i> Menu
        </a>

        <a href="../pages/logout.php" class="logout"
           onclick="return confirm('Are you sure you want to log out?')">
            <i class="fa-solid fa-right-from-bracket"></i> Log Out
        </a>

    </nav>

</header>

<main class="delivery-container">

    <!-- PAGE HEADING -->

    <div class="page-heading">

        <div>
            <h1>Delivery Management</h1>
            <p>Assign delivery staff, monitor progress and keep customers informed.</p>
        </div>

        <span class="page-tag">
            <i class="fa-solid fa-truck-fast"></i>
            Delivery Administration
        </span>

    </div>

    <!-- SUCCESS MESSAGE -->

    <?php if (isset($_GET['updated'])): ?>

        <div class="alert success">
            <i class="fa-solid fa-circle-check"></i>
            Delivery details updated successfully.
        </div>

    <?php endif; ?>

    <!-- ERROR MESSAGE -->

    <?php if ($notice): ?>

        <div class="alert error">
            <i class="fa-solid fa-circle-exclamation"></i>
            <?= e($notice) ?>
        </div>

    <?php endif; ?>

    <!-- STATISTICS -->

    <section class="stats-grid">

        <div class="stat-card">

            <div class="stat-icon">
                <i class="fa-solid fa-truck-fast"></i>
            </div>

            <div>
                <h3><?= $totalActive ?></h3>
                <p>Active Deliveries</p>
            </div>

        </div>

        <div class="stat-card">

            <div class="stat-icon orange">
                <i class="fa-solid fa-clock"></i>
            </div>

            <div>
                <h3><?= $pendingCount ?></h3>
                <p>Pending / Confirmed</p>
            </div>

        </div>

        <div class="stat-card">

            <div class="stat-icon blue">
                <i class="fa-solid fa-fire-burner"></i>
            </div>

            <div>
                <h3><?= $preparingCount ?></h3>
                <p>Preparing Orders</p>
            </div>

        </div>

        <div class="stat-card">

            <div class="stat-icon">
                <i class="fa-solid fa-box-open"></i>
            </div>

            <div>
                <h3><?= $readyCount ?></h3>
                <p>Ready for Delivery</p>
            </div>

        </div>

        <div class="stat-card">

            <div class="stat-icon orange">
                <i class="fa-solid fa-motorcycle"></i>
            </div>

            <div>
                <h3><?= $outForDeliveryCount ?></h3>
                <p>Out for Delivery</p>
            </div>

        </div>

    </section>

    <!-- DELIVERY TABLE -->

    <section class="delivery-panel">

        <div class="panel-heading">

            <h2>Active Delivery Orders</h2>

            <p>
                Assign delivery personnel, add instructions and update order progress.
            </p>

        </div>

        <!-- SEARCH AND FILTER -->

        <div class="delivery-toolbar">

            <div class="search-box">

                <i class="fa-solid fa-magnifying-glass"></i>

                <input type="search"
                       id="deliverySearch"
                       placeholder="Search order, customer or delivery person...">

            </div>

            <select id="statusFilter" class="status-filter">

                <option value="">All Active Statuses</option>

                <?php foreach ($allowed as $s): ?>

                    <?php if (!in_array($s, ['completed', 'cancelled'], true)): ?>

                        <option value="<?= e($s) ?>">
                            <?= e(deliveryStatusLabel($s)) ?>
                        </option>

                    <?php endif; ?>

                <?php endforeach; ?>

            </select>

        </div>

        <?php if (empty($rows)): ?>

            <div class="empty-state">

                <i class="fa-solid fa-truck-fast"></i>

                <h3>No active deliveries</h3>

                <p>
                    All current orders have been completed or cancelled.
                </p>

            </div>

        <?php else: ?>

            <div class="table-scroll">

                <table id="deliveryTable">

                    <thead>

                        <tr>
                            <th>Order Details</th>
                            <th>Customer</th>
                            <th>Delivery Address</th>
                            <th>Assigned Delivery</th>
                            <th>Current Status</th>
                            <th>Manage Delivery</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($rows as $r): ?>

                        <tr class="delivery-row"

                            data-search="<?= e(strtolower(
                                $r['id'] . ' ' .
                                $r['customer_name'] . ' ' .
                                $r['phone'] . ' ' .
                                $r['email'] . ' ' .
                                ($r['delivery_person'] ?? '')
                            )) ?>"

                            data-status="<?= e($r['status']) ?>">

                            <!-- ORDER DETAILS -->

                            <td>

                                <span class="order-number">
                                    #<?= (int)$r['id'] ?>
                                </span>

                                <span class="order-date">
                                    <i class="fa-regular fa-calendar"></i>
                                    <?= e($r['created_at']) ?>
                                </span>

                                <span class="order-total">
                                    R<?= number_format((float)$r['total'], 2) ?>
                                </span>

                            </td>

                            <!-- CUSTOMER -->

                            <td>

                                <span class="customer-name">
                                    <?= e($r['customer_name']) ?>
                                </span>

                                <div class="contact-details">

                                    <div>
                                        <i class="fa-solid fa-phone"></i>
                                        <?= e($r['phone']) ?>
                                    </div>

                                    <div>
                                        <i class="fa-solid fa-envelope"></i>
                                        <?= e($r['email']) ?>
                                    </div>

                                </div>

                            </td>

                            <!-- DELIVERY ADDRESS -->

                            <td>

                                <div class="delivery-address">
                                    <?= nl2br(e($r['address'] ?? 'No address provided')) ?>
                                </div>

                            </td>

                            <!-- ASSIGNED DELIVERY -->

                            <td>

                                <?php if (!empty($r['delivery_person'])): ?>

                                    <span class="delivery-person">
                                        <i class="fa-solid fa-user-check"></i>
                                        <?= e($r['delivery_person']) ?>
                                    </span>

                                <?php else: ?>

                                    <span class="delivery-person unassigned">
                                        <i class="fa-solid fa-user-clock"></i>
                                        Not assigned
                                    </span>

                                <?php endif; ?>

                                <?php if (!empty($r['delivery_notes'])): ?>

                                    <span class="delivery-notes">
                                        <i class="fa-solid fa-note-sticky"></i>
                                        <?= e($r['delivery_notes']) ?>
                                    </span>

                                <?php endif; ?>

                            </td>

                            <!-- CURRENT STATUS -->

                            <td>

                                <span class="status <?= e(deliveryStatusClass($r['status'])) ?>">
                                    <?= e(deliveryStatusLabel($r['status'])) ?>
                                </span>

                            </td>

                            <!-- UPDATE DELIVERY -->

                            <td>

                                <form method="post" class="delivery-form"
                                      onsubmit="return confirm('Save these delivery updates?')">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= e(csrf_token()) ?>">

                                    <input type="hidden"
                                           name="id"
                                           value="<?= (int)$r['id'] ?>">

                                    <label>
                                        <i class="fa-solid fa-user"></i>
                                        Delivery Person
                                    </label>

                                    <input
                                        name="delivery_person"
                                        value="<?= e($r['delivery_person'] ?? '') ?>"
                                        placeholder="Enter delivery person's name"
                                    >

                                    <label>
                                        <i class="fa-solid fa-note-sticky"></i>
                                        Delivery Notes
                                    </label>

                                    <textarea
                                        name="delivery_notes"
                                        rows="2"
                                        placeholder="Add delivery instructions..."
                                    ><?= e($r['delivery_notes'] ?? '') ?></textarea>

                                    <label>
                                        <i class="fa-solid fa-list-check"></i>
                                        Order Status
                                    </label>

                                    <select name="status" required>

                                        <?php foreach ($allowed as $s): ?>

                                            <option
                                                value="<?= e($s) ?>"
                                                <?= $r['status'] === $s ? 'selected' : '' ?>
                                            >
                                                <?= e(deliveryStatusLabel($s)) ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <button type="submit" class="btn-save">
                                        <i class="fa-solid fa-floppy-disk"></i>
                                        Save Delivery Update
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <div class="no-results" id="noResults">
                <i class="fa-solid fa-magnifying-glass"></i>
                <p>No deliveries match your search or selected status.</p>
            </div>

        <?php endif; ?>

    </section>

</main>

<script>

    const searchInput = document.getElementById('deliverySearch');
    const statusFilter = document.getElementById('statusFilter');
    const deliveryRows = document.querySelectorAll('.delivery-row');
    const noResults = document.getElementById('noResults');

    function filterDeliveries() {

        const search = searchInput.value.toLowerCase().trim();
        const status = statusFilter.value.toLowerCase();

        let visible = 0;

        deliveryRows.forEach(row => {

            const searchableText = row.dataset.search;
            const rowStatus = row.dataset.status;

            const matchesSearch = searchableText.includes(search);
            const matchesStatus = !status || rowStatus === status;

            const show = matchesSearch && matchesStatus;

            row.style.display = show ? '' : 'none';

            if (show) {
                visible++;
            }

        });

        if (noResults) {
            noResults.style.display = visible === 0 ? 'block' : 'none';
        }

    }

    if (searchInput && statusFilter) {

        searchInput.addEventListener('input', filterDeliveries);

        statusFilter.addEventListener('change', filterDeliveries);

    }

</script>

</body>
</html>
