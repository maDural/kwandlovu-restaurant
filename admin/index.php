
<?php
require_once __DIR__ . '/../config/auth.php';

// Only logged-in administrators can access this page.
$user = require_admin();

$pageTitle = 'Admin Dashboard';
$databaseError = '';

if (!$pdo) {
    $databaseError = 'Unable to load dashboard information. Please check your database.';
    $totalUsers = $totalCustomers = $totalAdmins = $activeUsers = 0;
    $totalOrders = $pendingOrders = $completedOrders = 0;
    $recentUsers = [];
} else {
    try {
    // Registered user statistics
    $totalUsers = (int) $pdo->query(
        "SELECT COUNT(*) FROM users"
    )->fetchColumn();

    $totalCustomers = (int) $pdo->query(
        "SELECT COUNT(*) FROM users WHERE role = 'customer'"
    )->fetchColumn();

    $totalAdmins = (int) $pdo->query(
        "SELECT COUNT(*) FROM users WHERE role = 'admin'"
    )->fetchColumn();

    $activeUsers = (int) $pdo->query(
        "SELECT COUNT(*) FROM users WHERE is_active = 1"
    )->fetchColumn();

    // Order statistics
    $totalOrders = (int) $pdo->query(
        "SELECT COUNT(*) FROM orders"
    )->fetchColumn();

    $pendingOrders = (int) $pdo->query(
        "SELECT COUNT(*) FROM orders WHERE status = 'pending'"
    )->fetchColumn();

    $completedOrders = (int) $pdo->query(
        "SELECT COUNT(*) FROM orders WHERE status = 'completed'"
    )->fetchColumn();

    // Recent registered users
    $recentUsers = $pdo->query(
        "SELECT id, full_name, email, phone, role, is_active, created_at
         FROM users
         ORDER BY created_at DESC
         LIMIT 10"
    )->fetchAll();

    } catch (PDOException $e) {
        $databaseError = 'Unable to load dashboard information. Please check your database.';
        $totalUsers = $totalCustomers = $totalAdmins = $activeUsers = 0;
        $totalOrders = $pendingOrders = $completedOrders = 0;
        $recentUsers = [];
    }
}

function adminDate($date) {
    return $date ? date('d M Y', strtotime($date)) : '—';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?> | KwaNdlovu Restaurant</title>

    <link rel="stylesheet" href="../assets/css/account.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #174D35;
            --primary-dark: #103B29;
            --orange: #D97732;
            --cream: #F8F6F0;
            --white: #FFFFFF;
            --text: #242B26;
            --muted: #7C857F;
            --border: #EAECE7;
            --green-light: #E8F4EC;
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

        a {
            -webkit-tap-highlight-color: transparent;
        }

        /* HEADER */

        .admin-header {
            background: var(--primary);
            color: white;
            padding: 17px 5%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 22px;
            flex-wrap: wrap;
            box-shadow: 0 4px 18px rgba(0,0,0,.08);
        }

        .admin-brand {
            color: white;
            text-decoration: none;
            font-weight: 800;
            font-size: 21px;
            letter-spacing: 1.5px;
            line-height: 1.2;
        }

        .admin-brand small {
            display: block;
            color: #E9B17D;
            font-size: 10px;
            letter-spacing: 3px;
            margin-top: 5px;
        }

        .admin-nav {
            display: flex;
            align-items: center;
            gap: 5px;
            flex-wrap: wrap;
        }

        .admin-nav a {
            color: rgba(255,255,255,.9);
            text-decoration: none;
            font-size: 13px;
            padding: 10px 12px;
            border-radius: 8px;
            transition: .2s;
        }

        .admin-nav a:hover,
        .admin-nav a.active {
            color: white;
            background: rgba(255,255,255,.15);
        }

        .admin-nav a.logout {
            background: var(--orange);
            color: white;
            margin-left: 5px;
        }

        .admin-nav a.logout:hover {
            background: #C46627;
        }

        /* MAIN */

        .admin-main {
            width: min(1400px, 92%);
            margin: 35px auto 60px;
        }

        /* WELCOME */

        .welcome-banner {
            background: linear-gradient(120deg, #174D35, #103B29);
            color: white;
            padding: 35px;
            border-radius: 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 25px;
            flex-wrap: wrap;
            position: relative;
            overflow: hidden;
            margin-bottom: 30px;
        }

        .welcome-banner::after {
            content: "";
            position: absolute;
            width: 260px;
            height: 260px;
            border: 1px solid rgba(255,255,255,.1);
            border-radius: 50%;
            right: -65px;
            top: -110px;
            box-shadow: 0 0 0 35px rgba(255,255,255,.025),
                        0 0 0 70px rgba(255,255,255,.025);
        }

        .welcome-content {
            position: relative;
            z-index: 1;
        }

        .welcome-label {
            color: #E9B17D;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-size: 11px;
            font-weight: 800;
        }

        .welcome-banner h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(27px, 4vw, 39px);
            margin: 10px 0;
            color: white;
        }

        .welcome-banner p {
            color: rgba(255,255,255,.76);
            font-size: 14px;
            margin: 0;
            line-height: 1.7;
        }

        .welcome-date {
            position: relative;
            z-index: 1;
            background: rgba(255,255,255,.1);
            border: 1px solid rgba(255,255,255,.2);
            border-radius: 12px;
            padding: 15px 20px;
            min-width: 150px;
        }

        .welcome-date span {
            display: block;
            color: rgba(255,255,255,.7);
            font-size: 11px;
            margin-bottom: 5px;
        }

        .welcome-date strong {
            color: white;
            font-size: 15px;
        }

        /* SECTION HEADINGS */

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin: 32px 0 17px;
        }

        .section-heading h2 {
            font-family: 'Playfair Display', serif;
            color: var(--primary);
            font-size: 22px;
            margin: 0;
        }

        .section-heading p {
            color: var(--muted);
            font-size: 12px;
            margin: 5px 0 0;
        }

        .section-count {
            color: var(--muted);
            font-size: 12px;
            background: white;
            border: 1px solid var(--border);
            padding: 8px 12px;
            border-radius: 8px;
        }

        /* STATISTICS */

        .admin-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 17px;
        }

        .stat-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 21px;
            box-shadow: 0 5px 18px rgba(0,0,0,.025);
            transition: transform .2s, box-shadow .2s;
            min-width: 0;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 9px 22px rgba(0,0,0,.06);
        }

        .stat-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        .stat-icon {
            width: 42px;
            height: 42px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            background: var(--green-light);
            color: var(--primary);
            font-size: 19px;
        }

        .stat-card.orange .stat-icon {
            background: #FFF0E5;
            color: var(--orange);
        }

        .stat-card span.stat-label {
            display: block;
            color: var(--muted);
            font-size: 12px;
            font-weight: 600;
            margin-top: 17px;
        }

        .stat-card strong {
            display: block;
            color: var(--primary);
            font-size: 31px;
            font-weight: 800;
            margin-top: 5px;
            overflow-wrap: anywhere;
        }

        .stat-card small {
            display: block;
            color: var(--muted);
            font-size: 11px;
            margin-top: 5px;
        }

        /* DATABASE ERROR */

        .database-error {
            background: #FDECEC;
            color: #9B1C1C;
            border: 1px solid #F5CACA;
            padding: 15px 18px;
            border-radius: 10px;
            margin-bottom: 22px;
            font-size: 13px;
        }

        /* PANELS */

        .admin-section {
            background: white;
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 24px;
            margin-top: 25px;
            box-shadow: 0 5px 18px rgba(0,0,0,.025);
        }

        .panel-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .panel-heading h2 {
            color: var(--primary);
            font-family: 'Playfair Display', serif;
            font-size: 21px;
            margin: 0;
        }

        .panel-heading p {
            color: var(--muted);
            font-size: 12px;
            margin: 5px 0 0;
        }

        .table-scroll {
            overflow-x: auto;
        }

        .admin-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        .admin-table th {
            text-align: left;
            padding: 14px 12px;
            background: #F5F7F3;
            color: var(--muted);
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .5px;
        }

        .admin-table td {
            padding: 15px 12px;
            border-bottom: 1px solid var(--border);
            font-size: 12px;
            color: var(--text);
        }

        .admin-table tbody tr:last-child td {
            border-bottom: none;
        }

        .admin-table tbody tr:hover {
            background: #FBFCF9;
        }

        .user-name {
            color: var(--primary);
            font-weight: 700;
        }

        .user-email {
            color: var(--muted);
        }

        .role {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            background: var(--green-light);
            color: var(--primary);
            font-size: 10px;
            font-weight: 800;
            text-transform: capitalize;
        }

        .role.admin {
            background: #FFF0E5;
            color: #A64D16;
        }

        .status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            font-weight: 700;
        }

        .status::before {
            content: "";
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: currentColor;
        }

        .status-active {
            color: #21834D;
        }

        .status-inactive {
            color: #B42318;
        }

        .empty-row {
            text-align: center;
            padding: 30px !important;
            color: var(--muted) !important;
        }

        /* MANAGEMENT LINKS */

        .admin-links {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 15px;
        }

        .admin-link {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            padding: 19px;
            border: 1px solid var(--border);
            border-radius: 12px;
            color: var(--primary);
            text-decoration: none;
            transition: .2s;
            background: white;
        }

        .admin-link:hover {
            background: #F7FAF6;
            border-color: var(--primary);
            transform: translateY(-3px);
        }

        .management-icon {
            flex-shrink: 0;
            width: 43px;
            height: 43px;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 11px;
            background: var(--green-light);
            font-size: 20px;
        }

        .admin-link:nth-child(even) .management-icon {
            background: #FFF0E5;
        }

        .management-info strong {
            display: block;
            font-size: 13px;
            margin: 2px 0 6px;
        }

        .management-info small {
            display: block;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.6;
            font-weight: 400;
        }

        .management-arrow {
            margin-left: auto;
            color: var(--muted);
            font-size: 18px;
        }

        /* FOOTER */

        .admin-footer {
            text-align: center;
            color: var(--muted);
            font-size: 11px;
            padding: 20px 10px 5px;
        }

        @media(max-width: 1050px) {
            .admin-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .admin-links {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media(max-width: 700px) {
            .admin-header {
                padding: 17px 4%;
            }

            .admin-nav {
                width: 100%;
                gap: 4px;
            }

            .admin-nav a {
                padding: 8px 9px;
                font-size: 11px;
            }

            .admin-main {
                width: 94%;
                margin-top: 22px;
            }

            .welcome-banner {
                padding: 25px 21px;
            }

            .welcome-date {
                width: 100%;
            }

            .admin-section {
                padding: 17px;
            }
        }

        @media(max-width: 480px) {
            .admin-stats,
            .admin-links {
                grid-template-columns: 1fr;
            }

            .stat-card {
                padding: 18px;
            }

            .stat-card strong {
                font-size: 27px;
            }

            .welcome-banner h1 {
                font-size: 27px;
            }

            .section-heading h2 {
                font-size: 19px;
            }
        }
    </style>
</head>

<body>

<header class="admin-header">

    <a class="admin-brand" href="index.php">
        KWANDLOVU
        <small>RESTAURANT ADMIN</small>
    </a>

    <nav class="admin-nav">
        <a href="../index.php">Home</a>
        <a href="index.php" class="active">Dashboard</a>
        <a href="orders.php">Orders</a>
        <a href="deliveries.php">Deliveries</a>
        <a href="reviews.php">Reviews</a>
        <a href="menu.php">Menu</a>
        <a href="analytics.php">Analytics</a>
        <a href="../pages/logout.php" class="logout">Sign Out</a>
    </nav>

</header>

<main class="admin-main">

    <?php if (!empty($databaseError)): ?>
        <div class="database-error">
            <?= e($databaseError) ?>
        </div>
    <?php endif; ?>

    <!-- WELCOME SECTION -->

    <section class="welcome-banner">

        <div class="welcome-content">
            <span class="welcome-label">Restaurant Management</span>

            <h1>
                Welcome back, <?= e($user['full_name'] ?? 'Administrator') ?>!
            </h1>

            <p>
                Here's what's happening at KwaNdlovu Restaurant.
                Manage your customers, orders and daily operations from here.
            </p>
        </div>

        <div class="welcome-date">
            <span>Today's Date</span>
            <strong><?= date('l, d F Y') ?></strong>
        </div>

    </section>

    <!-- STATISTICS -->

    <div class="section-heading">
        <div>
            <h2>Dashboard Overview</h2>
            <p>A summary of your restaurant's activity.</p>
        </div>

        <span class="section-count">Live database figures</span>
    </div>

    <section class="admin-stats">

        <article class="stat-card">
            <div class="stat-top">
                <span class="stat-icon">👥</span>
            </div>
            <span class="stat-label">Total Registered Users</span>
            <strong><?= number_format($totalUsers) ?></strong>
            <small>All registered accounts</small>
        </article>

        <article class="stat-card">
            <div class="stat-top">
                <span class="stat-icon">🛍️</span>
            </div>
            <span class="stat-label">Registered Customers</span>
            <strong><?= number_format($totalCustomers) ?></strong>
            <small>Customer accounts</small>
        </article>

        <article class="stat-card orange">
            <div class="stat-top">
                <span class="stat-icon">🛡️</span>
            </div>
            <span class="stat-label">Administrators</span>
            <strong><?= number_format($totalAdmins) ?></strong>
            <small>Admin accounts</small>
        </article>

        <article class="stat-card">
            <div class="stat-top">
                <span class="stat-icon">✅</span>
            </div>
            <span class="stat-label">Active Users</span>
            <strong><?= number_format($activeUsers) ?></strong>
            <small>Currently active accounts</small>
        </article>

        <article class="stat-card orange">
            <div class="stat-top">
                <span class="stat-icon">📦</span>
            </div>
            <span class="stat-label">Total Orders</span>
            <strong><?= number_format($totalOrders) ?></strong>
            <small>All customer orders</small>
        </article>

        <article class="stat-card orange">
            <div class="stat-top">
                <span class="stat-icon">⏳</span>
            </div>
            <span class="stat-label">Pending Orders</span>
            <strong><?= number_format($pendingOrders) ?></strong>
            <small>Waiting for confirmation</small>
        </article>

        <article class="stat-card">
            <div class="stat-top">
                <span class="stat-icon">🎉</span>
            </div>
            <span class="stat-label">Completed Orders</span>
            <strong><?= number_format($completedOrders) ?></strong>
            <small>Successfully completed orders</small>
        </article>

    </section>

    <!-- RECENT USERS -->

    <section class="admin-section">

        <div class="panel-heading">
            <div>
                <h2>Recently Registered Users</h2>
                <p>Keep track of the latest accounts created on your website.</p>
            </div>

            <span class="section-count">
                <?= number_format($totalUsers) ?> users registered
            </span>
        </div>

        <div class="table-scroll">

            <table class="admin-table">

                <thead>
                    <tr>
                        <th>Full Name</th>
                        <th>Email Address</th>
                        <th>Phone Number</th>
                        <th>Role</th>
                        <th>Account Status</th>
                        <th>Registration Date</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($recentUsers): ?>

                        <?php foreach ($recentUsers as $registeredUser): ?>

                            <tr>

                                <td>
                                    <span class="user-name">
                                        <?= e($registeredUser['full_name']) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="user-email">
                                        <?= e($registeredUser['email']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= e($registeredUser['phone'] ?: 'Not provided') ?>
                                </td>

                                <td>
                                    <span class="role <?= $registeredUser['role'] === 'admin' ? 'admin' : '' ?>">
                                        <?= e($registeredUser['role']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ((int) $registeredUser['is_active'] === 1): ?>
                                        <span class="status status-active">Active</span>
                                    <?php else: ?>
                                        <span class="status status-inactive">Inactive</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= e(adminDate($registeredUser['created_at'])) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty-row">
                                No registered users found.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <!-- MANAGEMENT SHORTCUTS -->

    <div class="section-heading">
        <div>
            <h2>Restaurant Management</h2>
            <p>Quickly access the different sections of your restaurant.</p>
        </div>
    </div>

    <section class="admin-links">

        <a class="admin-link" href="orders.php">
            <span class="management-icon">📦</span>
            <span class="management-info">
                <strong>Manage Orders</strong>
                <small>View customer orders and update their progress.</small>
            </span>
            <span class="management-arrow">›</span>
        </a>

        <a class="admin-link" href="menu.php">
            <span class="management-icon">🍽️</span>
            <span class="management-info">
                <strong>Manage Menu</strong>
                <small>Add meals, edit prices and manage availability.</small>
            </span>
            <span class="management-arrow">›</span>
        </a>

        <a class="admin-link" href="deliveries.php">
            <span class="management-icon">🚚</span>
            <span class="management-info">
                <strong>Delivery Management</strong>
                <small>Assign delivery personnel and track deliveries.</small>
            </span>
            <span class="management-arrow">›</span>
        </a>

        <a class="admin-link" href="reviews.php">
            <span class="management-icon">⭐</span>
            <span class="management-info">
                <strong>Customer Reviews</strong>
                <small>Read and moderate customer feedback.</small>
            </span>
            <span class="management-arrow">›</span>
        </a>

        <a class="admin-link" href="analytics.php">
            <span class="management-icon">📊</span>
            <span class="management-info">
                <strong>Restaurant Analytics</strong>
                <small>Monitor sales, performance and popular meals.</small>
            </span>
            <span class="management-arrow">›</span>
        </a>

        <a class="admin-link" href="../index.php">
            <span class="management-icon">🏠</span>
            <span class="management-info">
                <strong>Visit Restaurant Website</strong>
                <small>View the public KwaNdlovu Restaurant homepage.</small>
            </span>
            <span class="management-arrow">›</span>
        </a>

    </section>

    <footer class="admin-footer">
        © <?= date('Y') ?> KwaNdlovu Restaurant. All rights reserved.
    </footer>

</main>

</body>
</html>
