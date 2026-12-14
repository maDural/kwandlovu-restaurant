
<?php
require_once __DIR__ . '/../config/auth.php';
require_admin();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $id = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $reply = trim($_POST['admin_reply'] ?? '');

    if ($id <= 0) {
        $error = 'Invalid review selected.';
    } elseif (!in_array($status, ['pending', 'approved', 'rejected'], true)) {
        $error = 'Invalid moderation status.';
    } else {
        $check = $pdo->prepare('SELECT id FROM reviews WHERE id = ?');
        $check->execute([$id]);

        if (!$check->fetch()) {
            $error = 'Review not found.';
        } else {
            $q = $pdo->prepare(
                'UPDATE reviews SET status = ?, admin_reply = ? WHERE id = ?'
            );
            $q->execute([$status, $reply !== '' ? $reply : null, $id]);

            header('Location: reviews.php?updated=1');
            exit;
        }
    }
}

if (isset($_GET['updated'])) {
    $success = 'Review successfully updated.';
}

$rows = $pdo->query("
    SELECT r.*, u.full_name, o.id AS order_number
    FROM reviews r
    JOIN users u ON u.id = r.user_id
    JOIN orders o ON o.id = r.order_id
    ORDER BY r.created_at DESC
")->fetchAll();

$totalReviews = count($rows);
$pendingReviews = 0;
$approvedReviews = 0;
$rejectedReviews = 0;
$totalRating = 0;

foreach ($rows as $review) {
    $totalRating += (int)$review['rating'];

    if ($review['status'] === 'pending') {
        $pendingReviews++;
    } elseif ($review['status'] === 'approved') {
        $approvedReviews++;
    } elseif ($review['status'] === 'rejected') {
        $rejectedReviews++;
    }
}

$averageRating = $totalReviews > 0
    ? number_format($totalRating / $totalReviews, 1)
    : '0.0';

function reviewStatusClass($status) {
    return match ($status) {
        'approved' => 'approved',
        'rejected' => 'rejected',
        default => 'pending'
    };
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Customer Reviews | KwaNdlovu Restaurant Admin</title>

    <link rel="stylesheet" href="../assets/css/account.css">
    <link rel="stylesheet" href="../assets/css/phase4.css">

    <style>
        :root {
            --review-green: #174D35;
            --review-dark: #103B29;
            --review-orange: #D97732;
            --review-cream: #F8F6F0;
            --review-border: #EAECE7;
            --review-muted: #7C857F;
        }

        * {
            box-sizing: border-box;
        }

        body.dashboard-page {
            background: var(--review-cream);
            color: #242B26;
        }

        .reviews-top {
            background: var(--review-green);
            color: white;
            padding: 18px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .reviews-brand {
            color: white;
            text-decoration: none;
            font-size: 20px;
            font-weight: 800;
            letter-spacing: 1px;
        }

        .reviews-brand small {
            display: block;
            font-size: 10px;
            letter-spacing: 3px;
            color: #F5C69E;
            margin-top: 3px;
        }

        .reviews-nav {
            display: flex;
            align-items: center;
            gap: 9px;
            flex-wrap: wrap;
        }

        .reviews-nav a {
            color: white;
            text-decoration: none;
            padding: 9px 12px;
            border-radius: 7px;
            font-size: 13px;
            transition: .2s;
        }

        .reviews-nav a:hover,
        .reviews-nav a.active {
            background: rgba(255,255,255,.15);
        }

        .reviews-nav a.logout {
            background: var(--review-orange);
        }

        .reviews-container {
            width: min(1200px, 92%);
            margin: 35px auto;
        }

        .reviews-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        .reviews-heading h1 {
            font-size: 30px;
            margin: 0 0 7px;
            color: var(--review-dark);
        }

        .reviews-heading p {
            color: var(--review-muted);
            margin: 0;
            font-size: 14px;
        }

        .reviews-date {
            background: white;
            border: 1px solid var(--review-border);
            border-radius: 10px;
            padding: 12px 17px;
            font-size: 13px;
            color: var(--review-muted);
        }

        .reviews-alert {
            padding: 14px 17px;
            border-radius: 9px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .reviews-alert.success {
            background: #E8F4EC;
            color: #174D35;
            border: 1px solid #C9E5D2;
        }

        .reviews-alert.error {
            background: #FCEAEA;
            color: #A52C2C;
            border: 1px solid #F2CACA;
        }

        .reviews-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 17px;
            margin-bottom: 28px;
        }

        .review-stat {
            background: white;
            border: 1px solid var(--review-border);
            border-radius: 13px;
            padding: 21px;
            box-shadow: 0 3px 12px rgba(0,0,0,.025);
        }

        .review-stat .stat-label {
            color: var(--review-muted);
            font-size: 13px;
            margin-bottom: 12px;
        }

        .review-stat .stat-value {
            font-size: 29px;
            font-weight: 800;
            color: var(--review-dark);
        }

        .review-stat .stat-icon {
            font-size: 20px;
            margin-bottom: 12px;
        }

        .review-stat.rating .stat-value {
            color: var(--review-orange);
        }

        .reviews-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 13px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .reviews-toolbar h2 {
            font-size: 20px;
            color: var(--review-dark);
            margin: 0;
        }

        .review-filters {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .review-filters input,
        .review-filters select {
            background: white;
            border: 1px solid var(--review-border);
            border-radius: 8px;
            padding: 11px 13px;
            font-size: 13px;
            outline: none;
        }

        .review-filters input {
            min-width: 230px;
        }

        .review-filters input:focus,
        .review-filters select:focus {
            border-color: var(--review-green);
        }

        .reviews-list {
            display: grid;
            gap: 18px;
        }

        .review-card {
            background: white;
            border: 1px solid var(--review-border);
            border-radius: 13px;
            padding: 23px;
            box-shadow: 0 3px 12px rgba(0,0,0,.025);
        }

        .review-card-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
            flex-wrap: wrap;
            padding-bottom: 17px;
            border-bottom: 1px solid #F0F1ED;
        }

        .review-customer {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .review-avatar {
            width: 44px;
            height: 44px;
            background: #E8F4EC;
            color: var(--review-green);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 17px;
            font-weight: 800;
        }

        .review-customer h3 {
            font-size: 15px;
            margin: 0 0 5px;
            color: var(--review-dark);
        }

        .review-customer small {
            color: var(--review-muted);
            font-size: 12px;
        }

        .review-status {
            display: inline-block;
            border-radius: 30px;
            padding: 7px 12px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .4px;
        }

        .review-status.pending {
            background: #FFF2D9;
            color: #98620C;
        }

        .review-status.approved {
            background: #E5F4E9;
            color: #1B7040;
        }

        .review-status.rejected {
            background: #FCE8E8;
            color: #B33333;
        }

        .review-rating {
            color: #E5A12B;
            font-size: 21px;
            letter-spacing: 2px;
            margin: 17px 0 9px;
        }

        .review-rating .empty-star {
            color: #DADDD7;
        }

        .review-text {
            color: #4D5750;
            font-size: 14px;
            line-height: 1.8;
            overflow-wrap: anywhere;
            margin: 0 0 18px;
        }

        .review-order {
            display: inline-block;
            background: #F5F7F3;
            color: var(--review-green);
            border-radius: 6px;
            padding: 6px 10px;
            font-size: 12px;
            font-weight: 700;
        }

        .review-form {
            background: #FAFBF8;
            border: 1px solid var(--review-border);
            border-radius: 10px;
            padding: 17px;
            display: grid;
            grid-template-columns: 1fr 2fr auto;
            gap: 14px;
            align-items: end;
            margin-top: 18px;
        }

        .review-form label {
            display: block;
            color: #455149;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 7px;
        }

        .review-form select,
        .review-form textarea {
            width: 100%;
            border: 1px solid #DDE3DC;
            background: white;
            border-radius: 7px;
            padding: 10px;
            font: inherit;
            font-size: 13px;
            outline: none;
        }

        .review-form textarea {
            resize: vertical;
            min-height: 42px;
        }

        .review-form select:focus,
        .review-form textarea:focus {
            border-color: var(--review-green);
        }

        .review-form button {
            background: var(--review-green);
            color: white;
            border: 0;
            border-radius: 7px;
            padding: 12px 17px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s;
            white-space: nowrap;
        }

        .review-form button:hover {
            background: var(--review-dark);
            transform: translateY(-1px);
        }

        .review-empty {
            background: white;
            border: 1px solid var(--review-border);
            border-radius: 13px;
            padding: 55px 20px;
            text-align: center;
            color: var(--review-muted);
        }

        .review-empty .empty-icon {
            font-size: 38px;
            margin-bottom: 12px;
        }

        .review-empty h3 {
            color: var(--review-dark);
            margin: 0 0 8px;
        }

        .review-card.hidden {
            display: none;
        }

        @media(max-width: 900px) {
            .reviews-stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .review-form {
                grid-template-columns: 1fr 1fr;
            }

            .review-form button {
                grid-column: 1 / -1;
            }
        }

        @media(max-width: 600px) {
            .reviews-container {
                width: 94%;
                margin: 24px auto;
            }

            .reviews-heading h1 {
                font-size: 25px;
            }

            .reviews-stats {
                gap: 10px;
            }

            .review-stat {
                padding: 15px;
            }

            .review-stat .stat-value {
                font-size: 24px;
            }

            .reviews-toolbar {
                align-items: stretch;
            }

            .review-filters,
            .review-filters input,
            .review-filters select {
                width: 100%;
            }

            .review-card {
                padding: 16px;
            }

            .review-form {
                grid-template-columns: 1fr;
            }

            .review-form button {
                grid-column: auto;
            }

            .reviews-nav {
                gap: 3px;
            }

            .reviews-nav a {
                padding: 8px;
                font-size: 12px;
            }
        }
    </style>
</head>

<body class="dashboard-page">

<header class="reviews-top">
    <a class="reviews-brand" href="index.php">
        KWANDLOVU
        <small>ADMINISTRATION</small>
    </a>

    <nav class="reviews-nav">
        <a href="../index.php">Home</a>
        <a href="index.php">Dashboard</a>
        <a href="orders.php">Orders</a>
        <a href="deliveries.php">Deliveries</a>
        <a href="reviews.php" class="active">Reviews</a>
        <a href="menu.php">Menu</a>
        <a href="analytics.php">Analytics</a>
        <a href="reports.php">Reports</a>
        <a href="../pages/logout.php" class="logout">Sign Out</a>
    </nav>
</header>

<main class="reviews-container">

    <div class="reviews-heading">
        <div>
            <h1>Customer Reviews</h1>
            <p>Manage customer feedback, moderate reviews and respond to customers.</p>
        </div>

        <div class="reviews-date">
            <?= date('l, d F Y') ?>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="reviews-alert success">
            ✓ <?= e($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="reviews-alert error">
            ⚠ <?= e($error) ?>
        </div>
    <?php endif; ?>

    <section class="reviews-stats">

        <div class="review-stat">
            <div class="stat-icon">💬</div>
            <div class="stat-label">Total Reviews</div>
            <div class="stat-value"><?= $totalReviews ?></div>
        </div>

        <div class="review-stat">
            <div class="stat-icon">⏳</div>
            <div class="stat-label">Awaiting Approval</div>
            <div class="stat-value"><?= $pendingReviews ?></div>
        </div>

        <div class="review-stat">
            <div class="stat-icon">✓</div>
            <div class="stat-label">Approved Reviews</div>
            <div class="stat-value"><?= $approvedReviews ?></div>
        </div>

        <div class="review-stat rating">
            <div class="stat-icon">⭐</div>
            <div class="stat-label">Average Rating</div>
            <div class="stat-value"><?= e($averageRating) ?>/5</div>
        </div>

    </section>

    <div class="reviews-toolbar">
        <h2>All Customer Feedback</h2>

        <div class="review-filters">
            <input
                type="search"
                id="reviewSearch"
                placeholder="Search customer or order..."
            >

            <select id="reviewStatusFilter">
                <option value="all">All Reviews</option>
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
            </select>
        </div>
    </div>

    <section class="reviews-list" id="reviewsList">

        <?php foreach ($rows as $r): ?>
            <?php
                $status = $r['status'] ?? 'pending';
                $statusClass = reviewStatusClass($status);
                $rating = max(0, min(5, (int)$r['rating']));
                $customerName = $r['full_name'] ?? 'Customer';
                $initial = strtoupper(substr($customerName, 0, 1));
            ?>

            <article
                class="review-card"
                data-status="<?= e($status) ?>"
                data-search="<?= e(strtolower($customerName . ' ' . $r['order_number'])) ?>"
            >

                <div class="review-card-top">

                    <div class="review-customer">
                        <div class="review-avatar">
                            <?= e($initial) ?>
                        </div>

                        <div>
                            <h3><?= e($customerName) ?></h3>
                            <small>
                                Submitted
                                <?= !empty($r['created_at'])
                                    ? e(date('d M Y, H:i', strtotime($r['created_at'])))
                                    : 'Date unavailable' ?>
                            </small>
                        </div>
                    </div>

                    <span class="review-status <?= e($statusClass) ?>">
                        <?= e(ucfirst($status)) ?>
                    </span>

                </div>

                <div class="review-rating" aria-label="<?= $rating ?> out of 5 stars">
                    <?= str_repeat('★', $rating) ?><span class="empty-star"><?= str_repeat('☆', 5 - $rating) ?></span>
                </div>

                <p class="review-text">
                    <?= nl2br(e($r['review_text'] ?? 'No written feedback provided.')) ?>
                </p>

                <span class="review-order">
                    Order #<?= (int)$r['order_number'] ?>
                </span>

                <form method="post" class="review-form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(csrf_token()) ?>"
                    >

                    <input
                        type="hidden"
                        name="id"
                        value="<?= (int)$r['id'] ?>"
                    >

                    <div>
                        <label>Moderation Status</label>

                        <select name="status" required>
                            <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>
                                Pending
                            </option>

                            <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>
                                Approved
                            </option>

                            <option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>>
                                Rejected
                            </option>
                        </select>
                    </div>

                    <div>
                        <label>Admin Reply</label>

                        <textarea
                            name="admin_reply"
                            rows="2"
                            placeholder="Write a response to this customer..."
                        ><?= e($r['admin_reply'] ?? '') ?></textarea>
                    </div>

                    <button type="submit">
                        Save Changes
                    </button>

                </form>

            </article>

        <?php endforeach; ?>

    </section>

    <div class="review-empty" id="noReviewsFound" style="display:none;">
        <div class="empty-icon">🔎</div>
        <h3>No matching reviews</h3>
        <p>Try changing your search or status filter.</p>
    </div>

    <?php if (!$rows): ?>
        <div class="review-empty">
            <div class="empty-icon">⭐</div>
            <h3>No Customer Reviews Yet</h3>
            <p>Customer feedback will appear here when customers submit reviews.</p>
        </div>
    <?php endif; ?>

</main>

<script>
    const reviewSearch = document.getElementById('reviewSearch');
    const reviewStatusFilter = document.getElementById('reviewStatusFilter');
    const reviewCards = document.querySelectorAll('.review-card');
    const noReviewsFound = document.getElementById('noReviewsFound');

    function filterReviews() {
        const searchValue = reviewSearch.value.toLowerCase().trim();
        const statusValue = reviewStatusFilter.value;

        let visibleCount = 0;

        reviewCards.forEach(card => {
            const searchText = card.dataset.search || '';
            const status = card.dataset.status || '';

            const matchesSearch = searchText.includes(searchValue);
            const matchesStatus = statusValue === 'all' || status === statusValue;

            if (matchesSearch && matchesStatus) {
                card.classList.remove('hidden');
                visibleCount++;
            } else {
                card.classList.add('hidden');
            }
        });

        if (noReviewsFound) {
            noReviewsFound.style.display =
                reviewCards.length > 0 && visibleCount === 0 ? 'block' : 'none';
        }
    }

    reviewSearch.addEventListener('input', filterReviews);
    reviewStatusFilter.addEventListener('change', filterReviews);
</script>

</body>
</html>