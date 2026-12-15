
<?php
require_once __DIR__ . '/../config/auth.php';
require_admin();

/*
|--------------------------------------------------------------------------
| ANALYTICS DATA
|--------------------------------------------------------------------------
*/

$summary = $pdo->query("
    SELECT
        COUNT(*) AS orders_count,
        COALESCE(SUM(
            CASE WHEN status = 'completed' THEN total ELSE 0 END
        ), 0) AS completed_sales,
        COALESCE(AVG(total), 0) AS average_order,
        SUM(status = 'pending') AS pending_count,
        SUM(status = 'out_for_delivery') AS delivery_count
    FROM orders
")->fetch();

$monthly = $pdo->query("
    SELECT
        DATE_FORMAT(created_at, '%Y-%m') AS month_label,
        COUNT(*) AS order_count,
        COALESCE(SUM(
            CASE WHEN status = 'completed' THEN total ELSE 0 END
        ), 0) AS sales
    FROM orders
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month_label ASC
")->fetchAll();

$popular = $pdo->query("
    SELECT
        item_name,
        SUM(quantity) AS quantity,
        SUM(quantity * unit_price) AS value_total
    FROM order_items
    GROUP BY item_name
    ORDER BY quantity DESC
    LIMIT 10
")->fetchAll();

$ratings = $pdo->query("
    SELECT
        COUNT(*) AS review_count,
        COALESCE(AVG(rating), 0) AS average_rating
    FROM reviews
    WHERE status = 'approved'
")->fetch();

/*
|--------------------------------------------------------------------------
| CHART DATA
|--------------------------------------------------------------------------
*/

$chartLabels = [];
$chartSales = [];
$chartOrders = [];

foreach ($monthly as $month) {
    $chartLabels[] = date('M Y', strtotime($month['month_label'] . '-01'));
    $chartSales[] = (float) $month['sales'];
    $chartOrders[] = (int) $month['order_count'];
}

$maxSales = !empty($chartSales) ? max($chartSales) : 0;
$totalPopularQuantity = 0;

foreach ($popular as $item) {
    $totalPopularQuantity += (int) $item['quantity'];
}

$topMeal = !empty($popular) ? $popular[0]['item_name'] : 'No sales yet';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Restaurant Analytics | KwaNdlovu</title>

    <link rel="stylesheet" href="../assets/css/account.css">
    <link rel="stylesheet" href="../assets/css/phase4.css">

    <style>
        :root {
            --analytics-green: #174D35;
            --analytics-dark: #103B29;
            --analytics-orange: #D97732;
            --analytics-cream: #F8F6F0;
            --analytics-white: #FFFFFF;
            --analytics-text: #242B26;
            --analytics-muted: #7C857F;
            --analytics-border: #EAECE7;
        }

        * {
            box-sizing: border-box;
        }

        body.dashboard-page {
            background: var(--analytics-cream);
            color: var(--analytics-text);
        }

        .analytics-header {
            background: var(--analytics-green);
            color: white;
            padding: 17px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 25px;
            flex-wrap: wrap;
        }

        .analytics-brand {
            color: white;
            text-decoration: none;
            font-size: 21px;
            font-weight: 800;
            letter-spacing: 1px;
        }

        .analytics-brand small {
            display: block;
            font-size: 10px;
            letter-spacing: 3px;
            color: #E9B17D;
            margin-top: 3px;
        }

        .analytics-nav {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 7px;
        }

        .analytics-nav a {
            color: white;
            text-decoration: none;
            padding: 10px 13px;
            border-radius: 8px;
            font-size: 13px;
            transition: .2s;
        }

        .analytics-nav a:hover,
        .analytics-nav a.active {
            background: rgba(255,255,255,.15);
        }

        .analytics-nav a.logout {
            background: var(--analytics-orange);
        }

        .analytics-container {
            width: min(1400px, 92%);
            margin: 35px auto 60px;
        }

        .analytics-welcome {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .analytics-welcome h1 {
            color: var(--analytics-green);
            font-size: clamp(26px, 4vw, 35px);
            margin: 0 0 8px;
        }

        .analytics-welcome p {
            color: var(--analytics-muted);
            margin: 0;
            font-size: 14px;
        }

        .analytics-date {
            background: white;
            border: 1px solid var(--analytics-border);
            padding: 12px 17px;
            border-radius: 10px;
            color: var(--analytics-muted);
            font-size: 13px;
        }

        .analytics-section-title {
            color: var(--analytics-green);
            font-size: 19px;
            margin: 35px 0 17px;
        }

        .analytics-metrics {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
        }

        .analytics-card {
            background: white;
            border: 1px solid var(--analytics-border);
            border-radius: 15px;
            padding: 23px;
            box-shadow: 0 5px 18px rgba(20, 50, 30, .04);
            min-width: 0;
            position: relative;
            overflow: hidden;
        }

        .analytics-card::after {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--analytics-green);
        }

        .analytics-card.orange::after {
            background: var(--analytics-orange);
        }

        .analytics-card-label {
            display: block;
            color: var(--analytics-muted);
            font-size: 13px;
            margin-bottom: 12px;
        }

        .analytics-card strong {
            display: block;
            color: var(--analytics-green);
            font-size: clamp(23px, 3vw, 30px);
            font-weight: 800;
            overflow-wrap: anywhere;
        }

        .analytics-card small {
            display: block;
            margin-top: 9px;
            color: var(--analytics-muted);
            font-size: 12px;
        }

        .analytics-panel {
            background: white;
            border: 1px solid var(--analytics-border);
            border-radius: 15px;
            padding: 25px;
            margin-top: 25px;
            box-shadow: 0 5px 18px rgba(20, 50, 30, .04);
        }

        .analytics-panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 23px;
        }

        .analytics-panel-header h2 {
            color: var(--analytics-green);
            font-size: 19px;
            margin: 0;
        }

        .analytics-panel-header span {
            color: var(--analytics-muted);
            font-size: 12px;
        }

        .analytics-chart {
            display: flex;
            align-items: flex-end;
            gap: 15px;
            min-height: 230px;
            padding: 15px 5px 0;
            border-bottom: 1px solid var(--analytics-border);
        }

        .chart-column {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            align-items: center;
            height: 210px;
        }

        .chart-value {
            color: var(--analytics-muted);
            font-size: 11px;
            margin-bottom: 7px;
            text-align: center;
            overflow-wrap: anywhere;
        }

        .chart-bar {
            width: min(55px, 75%);
            min-height: 4px;
            background: linear-gradient(
                180deg,
                #2F8056,
                var(--analytics-green)
            );
            border-radius: 7px 7px 0 0;
            transition: height .3s ease;
        }

        .chart-month {
            font-size: 11px;
            color: var(--analytics-muted);
            margin-top: 10px;
            text-align: center;
            white-space: nowrap;
        }

        .analytics-table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .analytics-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 550px;
        }

        .analytics-table th {
            background: #F3F6F1;
            color: var(--analytics-green);
            text-align: left;
            padding: 15px;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .5px;
        }

        .analytics-table td {
            padding: 16px 15px;
            border-bottom: 1px solid var(--analytics-border);
            font-size: 13px;
        }

        .analytics-table tr:last-child td {
            border-bottom: none;
        }

        .analytics-table tbody tr:hover {
            background: #FAFCF9;
        }

        .analytics-table td strong {
            color: var(--analytics-green);
        }

        .analytics-empty {
            text-align: center;
            padding: 30px !important;
            color: var(--analytics-muted);
        }

        .meal-rank {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            width: 29px;
            height: 29px;
            border-radius: 8px;
            background: #E8F4EC;
            color: var(--analytics-green);
            font-weight: 800;
        }

        .meal-highlight {
            background: #FFF5EC;
            color: #A6531D;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        .analytics-insight {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
            margin-top: 25px;
        }

        .insight-box {
            background: #E8F4EC;
            border-radius: 13px;
            padding: 20px;
        }

        .insight-box.orange {
            background: #FFF1E6;
        }

        .insight-box span {
            color: var(--analytics-muted);
            font-size: 12px;
        }

        .insight-box strong {
            display: block;
            color: var(--analytics-green);
            font-size: 20px;
            margin-top: 7px;
        }

        @media (max-width: 900px) {
            .analytics-metrics {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            .analytics-header {
                padding: 17px 4%;
            }

            .analytics-nav {
                width: 100%;
            }

            .analytics-nav a {
                padding: 8px 9px;
                font-size: 12px;
            }

            .analytics-container {
                width: 94%;
                margin-top: 25px;
            }

            .analytics-metrics {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .analytics-card {
                padding: 19px;
            }

            .analytics-panel {
                padding: 17px;
            }

            .analytics-chart {
                gap: 7px;
            }

            .chart-month {
                font-size: 9px;
            }

            .analytics-insight {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body class="dashboard-page">

<header class="analytics-header">

    <a href="../index.php" class="analytics-brand">
        KWANDLOVU
        <small>ADMINISTRATION</small>
    </a>

    <nav class="analytics-nav">
        <a href="../index.php">Home</a>
        <a href="index.php">Dashboard</a>
        <a href="orders.php">Orders</a>
        <a href="deliveries.php">Deliveries</a>
        <a href="reviews.php">Reviews</a>
        <a href="menu.php">Menu</a>
        <a href="analytics.php" class="active">Analytics</a>
        <a href="../pages/logout.php" class="logout">Sign Out</a>
    </nav>

</header>

<main class="analytics-container">

    <section class="analytics-welcome">

        <div>
            <h1>Restaurant Analytics</h1>
            <p>
                Monitor your restaurant's performance, sales and popular meals.
            </p>
        </div>

        <div class="analytics-date">
            <strong>Today:</strong>
            <?= date('d F Y') ?>
        </div>

    </section>

    <h2 class="analytics-section-title">Performance Overview</h2>

    <section class="analytics-metrics">

        <article class="analytics-card">
            <span class="analytics-card-label">Total Orders</span>
            <strong><?= number_format((int) $summary['orders_count']) ?></strong>
            <small>All orders received</small>
        </article>

        <article class="analytics-card orange">
            <span class="analytics-card-label">Completed Sales</span>
            <strong>R<?= number_format((float) $summary['completed_sales'], 2) ?></strong>
            <small>Revenue from completed orders</small>
        </article>

        <article class="analytics-card">
            <span class="analytics-card-label">Average Order Value</span>
            <strong>R<?= number_format((float) $summary['average_order'], 2) ?></strong>
            <small>Average across all orders</small>
        </article>

        <article class="analytics-card orange">
            <span class="analytics-card-label">Pending Orders</span>
            <strong><?= number_format((int) $summary['pending_count']) ?></strong>
            <small>Waiting for confirmation</small>
        </article>

        <article class="analytics-card">
            <span class="analytics-card-label">Out for Delivery</span>
            <strong><?= number_format((int) $summary['delivery_count']) ?></strong>
            <small>Currently with delivery staff</small>
        </article>

        <article class="analytics-card orange">
            <span class="analytics-card-label">Customer Rating</span>
            <strong><?= number_format((float) $ratings['average_rating'], 1) ?> / 5</strong>
            <small>
                Based on <?= number_format((int) $ratings['review_count']) ?> approved reviews
            </small>
        </article>

    </section>

    <section class="analytics-insight">

        <div class="insight-box">
            <span>Best-selling meal</span>
            <strong><?= e($topMeal) ?></strong>
        </div>

        <div class="insight-box orange">
            <span>Total quantities sold across the top 10 meals</span>
            <strong><?= number_format($totalPopularQuantity) ?> meals</strong>
        </div>

    </section>

    <section class="analytics-panel">

        <div class="analytics-panel-header">
            <h2>Monthly Sales Performance</h2>
            <span>Last 6 months</span>
        </div>

        <?php if (!empty($monthly)): ?>

            <div class="analytics-chart">

                <?php foreach ($monthly as $month): ?>

                    <?php
                    $sales = (float) $month['sales'];

                    $height = $maxSales > 0
                        ? max(4, ($sales / $maxSales) * 155)
                        : 4;
                    ?>

                    <div class="chart-column">

                        <span class="chart-value">
                            R<?= number_format($sales, 0) ?>
                        </span>

                        <div
                            class="chart-bar"
                            style="height: <?= (float) $height ?>px;"
                            title="R<?= number_format($sales, 2) ?>"
                        ></div>

                        <span class="chart-month">
                            <?= date('M Y', strtotime($month['month_label'] . '-01')) ?>
                        </span>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <p class="analytics-empty">No monthly sales data available yet.</p>

        <?php endif; ?>

    </section>

    <section class="analytics-panel">

        <div class="analytics-panel-header">
            <h2>Monthly Performance Details</h2>
            <span>Orders and completed sales</span>
        </div>

        <div class="analytics-table-wrapper">

            <table class="analytics-table">

                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Orders Received</th>
                        <th>Completed Sales</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!empty($monthly)): ?>

                        <?php foreach ($monthly as $month): ?>

                            <tr>
                                <td>
                                    <strong>
                                        <?= e(date('F Y', strtotime($month['month_label'] . '-01'))) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= number_format((int) $month['order_count']) ?>
                                </td>

                                <td>
                                    <strong>
                                        R<?= number_format((float) $month['sales'], 2) ?>
                                    </strong>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3" class="analytics-empty">
                                No monthly performance records found.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <section class="analytics-panel">

        <div class="analytics-panel-header">
            <h2>Best-Selling Meals</h2>
            <span>Top 10 meals by quantity sold</span>
        </div>

        <div class="analytics-table-wrapper">

            <table class="analytics-table">

                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Meal Name</th>
                        <th>Quantity Sold</th>
                        <th>Total Order Value</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!empty($popular)): ?>

                        <?php foreach ($popular as $index => $item): ?>

                            <tr>

                                <td>
                                    <span class="meal-rank">
                                        <?= $index + 1 ?>
                                    </span>
                                </td>

                                <td>
                                    <strong><?= e($item['item_name']) ?></strong>

                                    <?php if ($index === 0): ?>
                                        <span class="meal-highlight">Top Seller</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= number_format((int) $item['quantity']) ?>
                                </td>

                                <td>
                                    <strong>
                                        R<?= number_format((float) $item['value_total'], 2) ?>
                                    </strong>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="analytics-empty">
                                No meal sales recorded yet.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

</body>
</html>
