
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

/* =========================================
   UPDATE ORDER STATUS
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $status = $_POST['status'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($id > 0 && in_array($status, $allowed, true)) {
        $q = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $q->execute([$status, $id]);
    }

    header('Location: orders.php');
    exit;
}

/* =========================================
   FETCH ORDERS
========================================= */

$rows = $pdo->query(
    'SELECT * FROM orders ORDER BY created_at DESC'
)->fetchAll();

/* =========================================
   ORDER STATISTICS
========================================= */

$totalOrders = count($rows);
$pendingOrders = 0;
$preparingOrders = 0;
$completedOrders = 0;
$cancelledOrders = 0;

foreach ($rows as $order) {
    switch ($order['status']) {
        case 'pending':
            $pendingOrders++;
            break;

        case 'confirmed':
        case 'preparing':
        case 'ready':
        case 'out_for_delivery':
            $preparingOrders++;
            break;

        case 'completed':
            $completedOrders++;
            break;

        case 'cancelled':
            $cancelledOrders++;
            break;
    }
}

function orderStatusClass($status) {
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

function orderStatusLabel($status) {
    return ucwords(str_replace('_', ' ', $status));
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Order Management | KwaNdlovu Restaurant</title>

    <link rel="stylesheet" href="../assets/css/account.css">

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
            padding: 11px 14px;
            border-radius: 8px;
            font-size: 13px;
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
            margin-left: 8px;
        }

        .admin-nav a.logout:hover {
            background: #C36525;
        }

        /* MAIN */

        .orders-container {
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

        .orders-panel {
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

        .orders-toolbar {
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
            min-width: 1100px;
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

        .customer-name {
            font-weight: 700;
            color: var(--green-dark);
            margin-top: 5px;
            display: block;
        }

        .order-date {
            color: var(--muted);
            display: block;
            margin-top: 5px;
            font-size: 11px;
        }

        .contact-details {
            line-height: 1.9;
            color: #56635A;
        }

        .contact-details i {
            color: var(--green);
            width: 15px;
        }

        .delivery-type {
            display: inline-block;
            background: #F0F3EF;
            color: #53665A;
            padding: 6px 9px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            margin-bottom: 7px;
        }

        .delivery-address {
            color: #68746C;
            line-height: 1.7;
            max-width: 200px;
            overflow-wrap: anywhere;
        }

        .order-total {
            font-weight: 800;
            color: var(--green-dark);
            font-size: 14px;
        }

        .payment-label {
            display: inline-block;
            color: #237444;
            background: #E8F4EC;
            padding: 7px 9px;
            border-radius: 7px;
            font-size: 10px;
            font-weight: 700;
        }

        .payment-sub {
            display: block;
            color: var(--muted);
            font-size: 10px;
            margin-top: 6px;
        }

        /* STATUS LABELS */

        .status {
            display: inline-block;
            padding: 7px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 800;
            white-space: nowrap;
            text-transform: capitalize;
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

        /* STATUS FORM */

        .status-form {
            min-width: 180px;
        }

        .status-form select {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: white;
            font-family: inherit;
            font-size: 11px;
            margin-bottom: 8px;
            outline: none;
        }

        .status-form select:focus {
            border-color: var(--green);
        }

        .btn {
            border: none;
            border-radius: 8px;
            padding: 10px 13px;
            cursor: pointer;
            font-family: inherit;
            font-size: 11px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            transition: .2s;
        }

        .btn-primary {
            background: var(--green);
            color: white;
            width: 100%;
        }

        .btn-primary:hover {
            background: var(--green-dark);
        }

        .empty-state {
            text-align: center;
            padding: 55px 15px;
            color: var(--muted);
        }

        .empty-state i {
            font-size: 38px;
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

        @media (max-width: 1100px) {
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

            .orders-container {
                padding: 27px 4% 50px;
            }

            .orders-panel {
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

<!-- HEADER -->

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

        <a href="orders.php" class="active">
            <i class="fa-solid fa-receipt"></i> Orders
        </a>

        <a href="menu.php">
            <i class="fa-solid fa-utensils"></i> Menu
        </a>

        <a href="reports.php">
            <i class="fa-solid fa-chart-line"></i> Reports
        </a>

        <a href="../pages/logout.php" class="logout"
           onclick="return confirm('Are you sure you want to log out?')">
            <i class="fa-solid fa-right-from-bracket"></i> Log Out
        </a>

    </nav>

</header>

<main class="orders-container">

    <!-- PAGE HEADING -->

    <div class="page-heading">

        <div>
            <h1>Order Management</h1>
            <p>Monitor customer orders and manage their progress.</p>
        </div>

        <span class="page-tag">
            <i class="fa-solid fa-clipboard-list"></i>
            Order Administration
        </span>

    </div>

    <!-- STATISTICS -->

    <section class="stats-grid">

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-receipt"></i>
            </div>

            <div>
                <h3><?= $totalOrders ?></h3>
                <p>Total Orders</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon orange">
                <i class="fa-solid fa-clock"></i>
            </div>

            <div>
                <h3><?= $pendingOrders ?></h3>
                <p>Pending Orders</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fa-solid fa-fire-burner"></i>
            </div>

            <div>
                <h3><?= $preparingOrders ?></h3>
                <p>In Progress</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-circle-check"></i>
            </div>

            <div>
                <h3><?= $completedOrders ?></h3>
                <p>Completed Orders</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon red">
                <i class="fa-solid fa-circle-xmark"></i>
            </div>

            <div>
                <h3><?= $cancelledOrders ?></h3>
                <p>Cancelled Orders</p>
            </div>
        </div>

    </section>

    <!-- ORDERS TABLE -->

    <section class="orders-panel">

        <div class="panel-heading">
            <h2>All Customer Orders</h2>
            <p>Review order details, payment information and update order status.</p>
        </div>

        <!-- SEARCH AND FILTER -->

        <div class="orders-toolbar">

            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>

                <input type="search"
                       id="orderSearch"
                       placeholder="Search order number, customer or phone...">
            </div>

            <select id="statusFilter" class="status-filter">
                <option value="">All Order Statuses</option>

                <?php foreach ($allowed as $status): ?>
                    <option value="<?= e($status) ?>">
                        <?= e(orderStatusLabel($status)) ?>
                    </option>
                <?php endforeach; ?>

            </select>

        </div>

        <?php if (empty($rows)): ?>

            <div class="empty-state">
                <i class="fa-solid fa-receipt"></i>
                <h3>No orders available</h3>
                <p>Customer orders will appear here when they place an order.</p>
            </div>

        <?php else: ?>

            <div class="table-scroll">

                <table id="ordersTable">

                    <thead>
                        <tr>
                            <th>Order / Customer</th>
                            <th>Contact Details</th>
                            <th>Delivery Information</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Current Status</th>
                            <th>Update Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($rows as $r): ?>

                        <tr class="order-row"
                            data-search="<?= e(strtolower(
                                $r['customer_name'] . ' ' .
                                $r['phone'] . ' ' .
                                $r['email'] . ' ' .
                                $r['id']
                            )) ?>"
                            data-status="<?= e($r['status']) ?>">

                            <!-- ORDER / CUSTOMER -->

                            <td>

                                <span class="order-number">
                                    #<?= (int)$r['id'] ?>
                                </span>

                                <span class="customer-name">
                                    <?= e($r['customer_name']) ?>
                                </span>

                                <span class="order-date">
                                    <i class="fa-regular fa-calendar"></i>
                                    <?= e($r['created_at']) ?>
                                </span>

                            </td>

                            <!-- CONTACT -->

                            <td class="contact-details">

                                <div>
                                    <i class="fa-solid fa-phone"></i>
                                    <?= e($r['phone']) ?>
                                </div>

                                <div>
                                    <i class="fa-solid fa-envelope"></i>
                                    <?= e($r['email']) ?>
                                </div>

                            </td>

                            <!-- DELIVERY -->

                            <td>

                                <span class="delivery-type">
                                    <i class="fa-solid fa-truck"></i>
                                    <?= e(ucwords(str_replace('_', ' ', $r['order_type']))) ?>
                                </span>

                                <div class="delivery-address">
                                    <?= e($r['address']) ?>
                                </div>

                            </td>

                            <!-- TOTAL -->

                            <td>
                                <span class="order-total">
                                    R<?= number_format((float)$r['total'], 2) ?>
                                </span>
                            </td>

                            <!-- PAYMENT -->

                            <td>

                                <span class="payment-label">
                                    <i class="fa-solid fa-money-bill-wave"></i>
                                    Cash on Delivery
                                </span>

                                <span class="payment-sub">
                                    Pay on delivery
                                </span>

                            </td>

                            <!-- CURRENT STATUS -->

                            <td>

                                <span class="status <?= e(orderStatusClass($r['status'])) ?>">
                                    <?= e(orderStatusLabel($r['status'])) ?>
                                </span>

                            </td>

                            <!-- UPDATE STATUS -->

                            <td>

                                <form method="post" class="status-form"
                                      onsubmit="return confirm('Save this order status update?')">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= e(csrf_token()) ?>">

                                    <input type="hidden" name="id"
                                           value="<?= (int)$r['id'] ?>">

                                    <select name="status" required>

                                        <?php foreach ($allowed as $s): ?>

                                            <option value="<?= e($s) ?>"
                                                <?= $r['status'] === $s ? 'selected' : '' ?>>

                                                <?= e(orderStatusLabel($s)) ?>

                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa-solid fa-floppy-disk"></i>
                                        Save Status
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
                <p>No orders match your search or selected filter.</p>
            </div>

        <?php endif; ?>

    </section>

</main>

<script>

    const searchInput = document.getElementById('orderSearch');
    const statusFilter = document.getElementById('statusFilter');
    const orderRows = document.querySelectorAll('.order-row');
    const noResults = document.getElementById('noResults');

    function filterOrders() {

        const search = searchInput.value.toLowerCase().trim();
        const status = statusFilter.value.toLowerCase();

        let visible = 0;

        orderRows.forEach(row => {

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
        searchInput.addEventListener('input', filterOrders);
        statusFilter.addEventListener('change', filterOrders);
    }

</script>

</body>
</html>