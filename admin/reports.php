
<?php
require_once __DIR__ . '/../config/auth.php';
require_admin();

/*
|--------------------------------------------------------------------------
| REPORTING PERIOD
|--------------------------------------------------------------------------
*/

$range = $_GET['range'] ?? '30';

if (!in_array($range, ['7', '30', '90', '365'], true)) {
    $range = '30';
}

/*
|--------------------------------------------------------------------------
| SALES SUMMARY
|--------------------------------------------------------------------------
*/

$summary = $pdo->prepare("
    SELECT
        COUNT(*) AS orders_count,
        COALESCE(SUM(total), 0) AS revenue
    FROM orders
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
");

$summary->execute([(int) $range]);
$stats = $summary->fetch();

/*
|--------------------------------------------------------------------------
| DAILY SALES
|--------------------------------------------------------------------------
*/

$daily = $pdo->prepare("
    SELECT
        DATE(created_at) AS day,
        COUNT(*) AS orders_count,
        COALESCE(SUM(total), 0) AS revenue
    FROM orders
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
    GROUP BY DATE(created_at)
    ORDER BY day DESC
");

$daily->execute([(int) $range]);
$days = $daily->fetchAll();

/*
|--------------------------------------------------------------------------
| BEST-SELLING ITEMS
|--------------------------------------------------------------------------
*/

$best = $pdo->prepare("
    SELECT
        item_name,
        SUM(quantity) AS sold
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id
    WHERE o.created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
    GROUP BY item_name
    ORDER BY sold DESC
    LIMIT 10
");

$best->execute([(int) $range]);
$tops = $best->fetchAll();

/*
|--------------------------------------------------------------------------
| CHART DATA
|--------------------------------------------------------------------------
*/

$chartDays = array_reverse($days);

$maxRevenue = 0;

foreach ($chartDays as $day) {
    $maxRevenue = max($maxRevenue, (float) $day['revenue']);
}

$totalSold = 0;

foreach ($tops as $item) {
    $totalSold += (int) $item['sold'];
}

$averageOrder = (int) $stats['orders_count'] > 0
    ? (float) $stats['revenue'] / (int) $stats['orders_count']
    : 0;

$periodLabels = [
    '7' => 'Last 7 days',
    '30' => 'Last 30 days',
    '90' => 'Last 90 days',
    '365' => 'Last 12 months'
];

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sales Reports | KwaNdlovu Restaurant</title>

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

        /* HEADER */

        .report-header {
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

        .report-brand {
            color: white;
            text-decoration: none;
            font-size: 21px;
            font-weight: 800;
            letter-spacing: 1.5px;
        }

        .report-brand small {
            display: block;
            color: #E9B17D;
            font-size: 10px;
            letter-spacing: 3px;
            margin-top: 5px;
        }

        .report-nav {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 5px;
        }

        .report-nav a {
            color: rgba(255,255,255,.9);
            text-decoration: none;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 13px;
            transition: .2s;
        }

        .report-nav a:hover,
        .report-nav a.active {
            background: rgba(255,255,255,.15);
            color: white;
        }

        .report-nav a.logout {
            background: var(--orange);
            color: white;
            margin-left: 5px;
        }

        .report-nav a.logout:hover {
            background: #C46627;
        }

        /* MAIN */

        .report-main {
            width: min(1400px, 92%);
            margin: 35px auto 60px;
        }

        /* WELCOME */

        .report-welcome {
            background: linear-gradient(120deg, #174D35, #103B29);
            color: white;
            border-radius: 18px;
            padding: 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            position: relative;
            overflow: hidden;
            margin-bottom: 27px;
        }

        .report-welcome::after {
            content: "";
            position: absolute;
            width: 240px;
            height: 240px;
            border: 1px solid rgba(255,255,255,.1);
            border-radius: 50%;
            right: -60px;
            top: -110px;
            box-shadow: 0 0 0 35px rgba(255,255,255,.025),
                        0 0 0 70px rgba(255,255,255,.025);
        }

        .welcome-content {
            position: relative;
            z-index: 1;
        }

        .welcome-content span {
            color: #E9B17D;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .welcome-content h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(27px, 4vw, 37px);
            margin: 10px 0;
            color: white;
        }

        .welcome-content p {
            color: rgba(255,255,255,.76);
            font-size: 14px;
            margin: 0;
            line-height: 1.7;
        }

        .report-date {
            position: relative;
            z-index: 1;
            background: rgba(255,255,255,.1);
            border: 1px solid rgba(255,255,255,.2);
            padding: 15px 19px;
            border-radius: 11px;
        }

        .report-date small {
            display: block;
            color: rgba(255,255,255,.7);
            margin-bottom: 6px;
        }

        .report-date strong {
            color: white;
            font-size: 14px;
        }

        /* FILTER */

        .report-filter {
            background: white;
            border: 1px solid var(--border);
            padding: 20px 23px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        .filter-info strong {
            display: block;
            color: var(--primary);
            font-size: 14px;
        }

        .filter-info small {
            display: block;
            color: var(--muted);
            margin-top: 5px;
            font-size: 12px;
        }

        .filter-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filter-controls select {
            min-width: 170px;
            padding: 11px 13px;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: white;
            color: var(--text);
            font-family: inherit;
            font-size: 13px;
            outline: none;
        }

        .filter-controls select:focus {
            border-color: var(--primary);
        }

        .filter-button {
            border: none;
            background: var(--primary);
            color: white;
            padding: 12px 19px;
            border-radius: 8px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s;
        }

        .filter-button:hover {
            background: var(--primary-dark);
        }

        /* SECTION HEADINGS */

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin: 30px 0 17px;
        }

        .section-heading h2 {
            color: var(--primary);
            font-family: 'Playfair Display', serif;
            font-size: 21px;
            margin: 0;
        }

        .section-heading p {
            color: var(--muted);
            font-size: 12px;
            margin: 5px 0 0;
        }

        .period-badge {
            background: var(--green-light);
            color: var(--primary);
            border-radius: 20px;
            padding: 7px 12px;
            font-size: 11px;
            font-weight: 700;
        }

        /* SUMMARY CARDS */

        .report-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 17px;
        }

        .report-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 23px;
            box-shadow: 0 5px 18px rgba(0,0,0,.025);
            transition: .2s;
            min-width: 0;
        }

        .report-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 9px 22px rgba(0,0,0,.06);
        }

        .report-card-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .report-icon {
            width: 43px;
            height: 43px;
            border-radius: 11px;
            background: var(--green-light);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .report-card.orange .report-icon {
            background: #FFF0E5;
        }

        .report-card span.label {
            display: block;
            color: var(--muted);
            font-size: 12px;
            font-weight: 600;
            margin-top: 17px;
        }

        .report-card strong {
            display: block;
            color: var(--primary);
            font-size: clamp(25px, 3vw, 32px);
            margin-top: 7px;
            overflow-wrap: anywhere;
        }

        .report-card small {
            display: block;
            color: var(--muted);
            font-size: 11px;
            margin-top: 6px;
        }

        /* PANELS */

        .report-panel {
            background: white;
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 25px;
            margin-top: 25px;
            box-shadow: 0 5px 18px rgba(0,0,0,.025);
        }

        .panel-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 23px;
        }

        .panel-heading h2 {
            color: var(--primary);
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            margin: 0;
        }

        .panel-heading span {
            color: var(--muted);
            font-size: 12px;
        }

        /* CHART */

        .sales-chart {
            display: flex;
            align-items: flex-end;
            gap: 12px;
            min-height: 250px;
            padding: 15px 5px 0;
            border-bottom: 1px solid var(--border);
            overflow-x: auto;
        }

        .chart-column {
            flex: 1;
            min-width: 48px;
            height: 225px;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            align-items: center;
        }

        .chart-value {
            color: var(--muted);
            font-size: 10px;
            text-align: center;
            margin-bottom: 7px;
            white-space: nowrap;
        }

        .chart-bar {
            width: min(48px, 75%);
            min-height: 4px;
            background: linear-gradient(180deg, #2F8056, #174D35);
            border-radius: 7px 7px 0 0;
            transition: height .3s ease;
        }

        .chart-date {
            color: var(--muted);
            font-size: 10px;
            margin-top: 10px;
            text-align: center;
            white-space: nowrap;
        }

        .chart-empty {
            width: 100%;
            text-align: center;
            color: var(--muted);
            padding: 60px 10px;
            font-size: 13px;
        }

        /* TABLES */

        .table-scroll {
            width: 100%;
            overflow-x: auto;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 550px;
        }

        .report-table th {
            background: #F5F7F3;
            color: var(--muted);
            text-align: left;
            padding: 14px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .5px;
        }

        .report-table td {
            padding: 15px 14px;
            border-bottom: 1px solid var(--border);
            font-size: 13px;
        }

        .report-table tbody tr:last-child td {
            border-bottom: none;
        }

        .report-table tbody tr:hover {
            background: #FBFCF9;
        }

        .report-table td strong {
            color: var(--primary);
        }

        .rank {
            display: inline-flex;
            width: 30px;
            height: 30px;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            background: var(--green-light);
            color: var(--primary);
            font-size: 12px;
            font-weight: 800;
        }

        .top-seller {
            display: inline-block;
            margin-left: 7px;
            padding: 5px 8px;
            background: #FFF0E5;
            color: #A64D16;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
        }

        .empty-row {
            text-align: center;
            padding: 30px !important;
            color: var(--muted);
        }

        /* PAYMENT NOTICE */

        .cash-notice {
            display: flex;
            align-items: center;
            gap: 13px;
            background: #E8F4EC;
            border: 1px solid #D7E9DB;
            border-radius: 12px;
            padding: 17px 19px;
            margin-top: 23px;
        }

        .cash-notice-icon {
            width: 39px;
            height: 39px;
            flex-shrink: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            background: white;
            border-radius: 10px;
            font-size: 19px;
        }

        .cash-notice strong {
            display: block;
            color: var(--primary);
            font-size: 13px;
            margin-bottom: 4px;
        }

        .cash-notice small {
            color: #587364;
            font-size: 11px;
            line-height: 1.6;
        }

        /* FOOTER */

        .report-footer {
            text-align: center;
            color: var(--muted);
            font-size: 11px;
            padding: 25px 10px 5px;
        }

        @media(max-width: 900px) {
            .report-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media(max-width: 650px) {
            .report-header {
                padding: 17px 4%;
            }

            .report-nav {
                width: 100%;
                gap: 4px;
            }

            .report-nav a {
                padding: 8px 9px;
                font-size: 11px;
            }

            .report-main {
                width: 94%;
                margin-top: 23px;
            }

            .report-welcome {
                padding: 24px 20px;
            }

            .report-date {
                width: 100%;
            }

            .report-filter {
                align-items: flex-start;
                flex-direction: column;
            }

            .filter-controls {
                width: 100%;
            }

            .filter-controls select {
                flex: 1;
                min-width: 0;
            }

            .report-panel {
                padding: 17px;
            }

            .sales-chart {
                gap: 7px;
            }

            .chart-column {
                min-width: 45px;
            }
        }

        @media(max-width: 480px) {
            .report-stats {
                grid-template-columns: 1fr;
            }

            .report-card {
                padding: 19px;
            }

            .filter-controls {
                flex-wrap: wrap;
            }

            .filter-controls select,
            .filter-button {
                width: 100%;
            }
        }

    </style>

</head>

<body>

<!-- HEADER -->

<header class="report-header">

    <a href="../index.php" class="report-brand">
        KWANDLOVU
        <small>RESTAURANT ADMIN</small>
    </a>

    <nav class="report-nav">
        <a href="../index.php">Home</a>
        <a href="index.php">Dashboard</a>
        <a href="orders.php">Orders</a>
        <a href="deliveries.php">Deliveries</a>
        <a href="reviews.php">Reviews</a>
        <a href="menu.php">Menu</a>
        <a href="analytics.php">Analytics</a>
        <a href="reports.php" class="active">Reports</a>
        <a href="../pages/logout.php" class="logout">Sign Out</a>
    </nav>

</header>

<main class="report-main">

    <!-- WELCOME -->

    <section class="report-welcome">

        <div class="welcome-content">
            <span>Business Performance</span>

            <h1>Sales Reports</h1>

            <p>
                Track your restaurant's sales, order activity and
                best-selling meals over your selected reporting period.
            </p>
        </div>

        <div class="report-date">
            <small>Report generated</small>
            <strong><?= date('d F Y') ?></strong>
        </div>

    </section>

    <!-- REPORT FILTER -->

    <form method="get" class="report-filter">

        <div class="filter-info">
            <strong>Reporting Period</strong>
            <small>Select the period you want to analyse.</small>
        </div>

        <div class="filter-controls">

            <select name="range" aria-label="Reporting period">

                <option value="7" <?= $range === '7' ? 'selected' : '' ?>>
                    Last 7 days
                </option>

                <option value="30" <?= $range === '30' ? 'selected' : '' ?>>
                    Last 30 days
                </option>

                <option value="90" <?= $range === '90' ? 'selected' : '' ?>>
                    Last 90 days
                </option>

                <option value="365" <?= $range === '365' ? 'selected' : '' ?>>
                    Last 12 months
                </option>

            </select>

            <button type="submit" class="filter-button">
                Apply Filter
            </button>

        </div>

    </form>

    <!-- SUMMARY -->

    <div class="section-heading">
        <div>
            <h2>Sales Overview</h2>
            <p>Summary of recorded orders and sales.</p>
        </div>

        <span class="period-badge">
            <?= e($periodLabels[$range]) ?>
        </span>
    </div>

    <section class="report-stats">

        <article class="report-card">

            <div class="report-card-top">
                <span class="report-icon">📦</span>
            </div>

            <span class="label">Total Orders</span>

            <strong>
                <?= number_format((int) $stats['orders_count']) ?>
            </strong>

            <small>Orders recorded in this period</small>

        </article>

        <article class="report-card orange">

            <div class="report-card-top">
                <span class="report-icon">💰</span>
            </div>

            <span class="label">Recorded Sales</span>

            <strong>
                R<?= number_format((float) $stats['revenue'], 2) ?>
            </strong>

            <small>Value of orders recorded</small>

        </article>

        <article class="report-card">

            <div class="report-card-top">
                <span class="report-icon">📊</span>
            </div>

            <span class="label">Average Order Value</span>

            <strong>
                R<?= number_format($averageOrder, 2) ?>
            </strong>

            <small>Average total per order</small>

        </article>

    </section>

    <!-- DAILY SALES CHART -->

    <section class="report-panel">

        <div class="panel-heading">
            <h2>Daily Sales Performance</h2>
            <span><?= e($periodLabels[$range]) ?></span>
        </div>

        <?php if (!empty($chartDays)): ?>

            <div class="sales-chart">

                <?php foreach ($chartDays as $day): ?>

                    <?php
                    $revenue = (float) $day['revenue'];

                    $height = $maxRevenue > 0
                        ? max(4, ($revenue / $maxRevenue) * 160)
                        : 4;
                    ?>

                    <div class="chart-column">

                        <span class="chart-value">
                            R<?= number_format($revenue, 0) ?>
                        </span>

                        <div
                            class="chart-bar"
                            style="height: <?= (float) $height ?>px;"
                            title="R<?= number_format($revenue, 2) ?>"
                        ></div>

                        <span class="chart-date">
                            <?= date('d M', strtotime($day['day'])) ?>
                        </span>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="chart-empty">
                No sales data available for this reporting period.
            </div>

        <?php endif; ?>

    </section>

    <!-- DAILY SALES TABLE -->

    <section class="report-panel">

        <div class="panel-heading">
            <h2>Daily Sales Details</h2>
            <span><?= count($days) ?> recorded days</span>
        </div>

        <div class="table-scroll">

            <table class="report-table">

                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Orders</th>
                        <th>Recorded Sales</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!empty($days)): ?>

                        <?php foreach ($days as $day): ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?= e(date('d F Y', strtotime($day['day']))) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= number_format((int) $day['orders_count']) ?>
                                </td>

                                <td>
                                    <strong>
                                        R<?= number_format((float) $day['revenue'], 2) ?>
                                    </strong>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3" class="empty-row">
                                No daily sales records found for this period.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <!-- BEST SELLING ITEMS -->

    <section class="report-panel">

        <div class="panel-heading">
            <h2>Best-Selling Items</h2>
            <span>Top 10 meals by quantity sold</span>
        </div>

        <div class="table-scroll">

            <table class="report-table">

                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Meal Name</th>
                        <th>Quantity Sold</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!empty($tops)): ?>

                        <?php foreach ($tops as $index => $item): ?>

                            <tr>

                                <td>
                                    <span class="rank">
                                        <?= $index + 1 ?>
                                    </span>
                                </td>

                                <td>
                                    <strong>
                                        <?= e($item['item_name']) ?>
                                    </strong>

                                    <?php if ($index === 0): ?>
                                        <span class="top-seller">Top Seller</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= number_format((int) $item['sold']) ?>
                                    </strong>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3" class="empty-row">
                                No meal sales recorded during this period.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <!-- PAYMENT INFORMATION -->

    <div class="cash-notice">

        <div class="cash-notice-icon">💵</div>

        <div>
            <strong>Cash on Delivery Payment System</strong>

            <small>
                All customer orders are payable in cash on delivery.
                Recorded sales represent order values and should not
                automatically be treated as confirmed cash collected.
            </small>
        </div>

    </div>

    <footer class="report-footer">
        © <?= date('Y') ?> KwaNdlovu Restaurant. All rights reserved.
    </footer>

</main>

</body>
</html>