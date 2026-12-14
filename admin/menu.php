
<?php
require_once __DIR__ . '/../config/auth.php';

require_admin();

/* =========================================
   HANDLE MENU ACTIONS
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle' && $id > 0) {
        $q = $pdo->prepare(
            'UPDATE menu_items SET is_available = 1 - is_available WHERE id = ?'
        );
        $q->execute([$id]);

    } elseif ($action === 'edit') {
        $name = trim($_POST['name'] ?? '');
        $cat = trim($_POST['category'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $image = trim($_POST['image'] ?? '');

        if ($id > 0 && $name !== '' && $cat !== '' && $price >= 0) {
            $q = $pdo->prepare(
                'UPDATE menu_items
                 SET name = ?, category = ?, description = ?, price = ?, image = ?
                 WHERE id = ?'
            );

            $q->execute([$name, $cat, $desc, $price, $image, $id]);
        }

    } elseif ($action === 'delete' && $id > 0) {
        $q = $pdo->prepare('DELETE FROM menu_items WHERE id = ?');
        $q->execute([$id]);

    } elseif ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $cat = trim($_POST['category'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $image = trim($_POST['image'] ?? '');

        if ($name !== '' && $cat !== '' && $price >= 0) {
            $q = $pdo->prepare(
                'INSERT INTO menu_items
                 (name, category, description, price, image, is_available)
                 VALUES (?, ?, ?, ?, ?, 1)'
            );

            $q->execute([$name, $cat, $desc, $price, $image]);
        }
    }

    header('Location: menu.php');
    exit;
}

/* =========================================
   GET MENU ITEMS AND STATISTICS
========================================= */

$items = $pdo->query(
    'SELECT * FROM menu_items ORDER BY category, name'
)->fetchAll();

$totalItems = count($items);
$availableItems = 0;
$unavailableItems = 0;
$categories = [];

foreach ($items as $item) {
    if ((int)$item['is_available'] === 1) {
        $availableItems++;
    } else {
        $unavailableItems++;
    }

    $categories[$item['category']] = true;
}

$totalCategories = count($categories);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Menu Management | KwaNdlovu Restaurant</title>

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

        /* MAIN CONTENT */

        .menu-container {
            max-width: 1450px;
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
            grid-template-columns: repeat(4, 1fr);
            gap: 17px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 21px;
            display: flex;
            align-items: center;
            gap: 16px;
            box-shadow: 0 5px 20px rgba(20,50,30,.035);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 13px;
            display: grid;
            place-items: center;
            font-size: 19px;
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

        .stat-card h3 {
            margin: 0;
            font-size: 25px;
            color: var(--green-dark);
        }

        .stat-card p {
            margin: 4px 0 0;
            font-size: 12px;
            color: var(--muted);
        }

        /* PANELS */

        .menu-panel {
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 26px;
            margin-bottom: 25px;
            box-shadow: 0 5px 20px rgba(20,50,30,.035);
        }

        .panel-heading {
            margin-bottom: 21px;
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

        /* ADD ITEM FORM */

        .menu-edit-form {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-group label {
            font-size: 12px;
            font-weight: 700;
            color: var(--text);
        }

        .menu-edit-form input,
        .menu-edit-form textarea,
        .menu-edit-form select {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid var(--border);
            border-radius: 9px;
            font-family: inherit;
            font-size: 13px;
            outline: none;
            background: #FCFCFA;
            color: var(--text);
        }

        .menu-edit-form input:focus,
        .menu-edit-form textarea:focus {
            border-color: var(--green);
            box-shadow: 0 0 0 3px rgba(23,77,53,.08);
        }

        .menu-edit-form textarea {
            min-height: 90px;
            resize: vertical;
        }

        .form-actions {
            grid-column: 1 / -1;
        }

        .btn {
            border: none;
            border-radius: 9px;
            padding: 11px 16px;
            cursor: pointer;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            transition: .2s;
        }

        .btn-primary {
            background: var(--green);
            color: white;
        }

        .btn-primary:hover {
            background: var(--green-dark);
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: #EEF2EE;
            color: var(--green-dark);
        }

        .btn-secondary:hover {
            background: #DCE9DF;
        }

        .btn-danger {
            background: #FCEAEA;
            color: var(--red);
        }

        .btn-danger:hover {
            background: #F7DADA;
        }

        /* SEARCH AND FILTER */

        .menu-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }

        .search-box {
            position: relative;
            flex: 1;
            min-width: 220px;
            max-width: 380px;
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

        .category-filter {
            padding: 12px;
            border: 1px solid var(--border);
            border-radius: 9px;
            background: white;
            font-family: inherit;
            min-width: 170px;
        }

        /* TABLE */

        .table-scroll {
            overflow-x: auto;
            width: 100%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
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
            padding: 15px 13px;
            border-bottom: 1px solid var(--border);
            font-size: 13px;
            vertical-align: middle;
        }

        tbody tr:hover {
            background: #FCFDFB;
        }

        .item-name {
            font-weight: 700;
            color: var(--green-dark);
        }

        .item-category {
            background: #F0F3EF;
            color: #53665A;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            display: inline-block;
        }

        .item-price {
            font-weight: 800;
            color: var(--green-dark);
        }

        .status {
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            display: inline-block;
        }

        .status.available {
            color: #237444;
            background: #E8F4EC;
        }

        .status.unavailable {
            color: #B13E3E;
            background: #FCEAEA;
        }

        .actions {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        details {
            position: relative;
        }

        details summary {
            list-style: none;
        }

        details summary::-webkit-details-marker {
            display: none;
        }

        .edit-form {
            min-width: 280px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 16px;
            margin-top: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,.09);
        }

        .edit-form .menu-edit-form {
            display: flex;
            flex-direction: column;
        }

        .edit-form textarea {
            min-height: 75px;
        }

        .empty-state {
            text-align: center;
            padding: 45px 15px;
            color: var(--muted);
        }

        .empty-state i {
            font-size: 35px;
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

        @media (max-width: 950px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .admin-header {
                padding: 16px 5%;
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

            .menu-container {
                padding: 27px 4% 50px;
            }

            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .stat-card {
                padding: 14px;
                gap: 10px;
            }

            .stat-icon {
                width: 38px;
                height: 38px;
                font-size: 15px;
            }

            .stat-card h3 {
                font-size: 21px;
            }

            .stat-card p {
                font-size: 10px;
            }

            .menu-panel {
                padding: 18px;
            }

            .menu-edit-form {
                grid-template-columns: 1fr;
            }

            .form-group.full,
            .form-actions {
                grid-column: auto;
            }

            .page-heading {
                align-items: flex-start;
            }
        }
    </style>
</head>

<body>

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

        <a href="reports.php">
            <i class="fa-solid fa-chart-line"></i> Reports
        </a>

        <a href="menu.php" class="active">
            <i class="fa-solid fa-utensils"></i> Menu
        </a>

        <a href="../pages/logout.php" class="logout"
           onclick="return confirm('Are you sure you want to log out?')">
            <i class="fa-solid fa-right-from-bracket"></i> Log Out
        </a>
    </nav>

</header>

<main class="menu-container">

    <div class="page-heading">
        <div>
            <h1>Menu Management</h1>
            <p>Manage your restaurant's dishes, prices and availability.</p>
        </div>

        <span class="page-tag">
            <i class="fa-solid fa-utensils"></i>
            Restaurant Menu
        </span>
    </div>

    <!-- STATISTICS -->

    <section class="stats-grid">

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-bowl-food"></i>
            </div>
            <div>
                <h3><?= $totalItems ?></h3>
                <p>Total Menu Items</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div>
                <h3><?= $availableItems ?></h3>
                <p>Available Items</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon red">
                <i class="fa-solid fa-circle-xmark"></i>
            </div>
            <div>
                <h3><?= $unavailableItems ?></h3>
                <p>Unavailable Items</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon orange">
                <i class="fa-solid fa-layer-group"></i>
            </div>
            <div>
                <h3><?= $totalCategories ?></h3>
                <p>Menu Categories</p>
            </div>
        </div>

    </section>

    <!-- ADD MENU ITEM -->

    <section class="menu-panel">

        <div class="panel-heading">
            <h2><i class="fa-solid fa-circle-plus"></i> Add New Menu Item</h2>
            <p>Add a new dish to your restaurant menu.</p>
        </div>

        <form method="post" class="menu-edit-form">

            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="add">

            <div class="form-group">
                <label>Item Name</label>
                <input name="name" placeholder="e.g. Grilled Chicken" required>
            </div>

            <div class="form-group">
                <label>Category</label>
                <input name="category" placeholder="e.g. Main Meals" required>
            </div>

            <div class="form-group">
                <label>Price (R)</label>
                <input name="price" type="number" step="0.01" min="0"
                       placeholder="0.00" required>
            </div>

            <div class="form-group">
                <label>Image Path or URL</label>
                <input name="image" placeholder="Enter image path or URL">
            </div>

            <div class="form-group full">
                <label>Item Description</label>
                <textarea name="description"
                          placeholder="Describe the dish and its ingredients..."></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-plus"></i> Add Menu Item
                </button>
            </div>

        </form>

    </section>

    <!-- EXISTING MENU ITEMS -->

    <section class="menu-panel">

        <div class="panel-heading">
            <h2>Existing Menu Items</h2>
            <p>View, search, edit and manage all your restaurant dishes.</p>
        </div>

        <div class="menu-toolbar">

            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="menuSearch"
                       placeholder="Search menu items...">
            </div>

            <select id="categoryFilter" class="category-filter">
                <option value="">All Categories</option>
                <?php foreach (array_keys($categories) as $category): ?>
                    <option value="<?= e(strtolower($category)) ?>">
                        <?= e($category) ?>
                    </option>
                <?php endforeach; ?>
            </select>

        </div>

        <?php if (empty($items)): ?>

            <div class="empty-state">
                <i class="fa-solid fa-utensils"></i>
                <h3>No menu items yet</h3>
                <p>Add your first menu item using the form above.</p>
            </div>

        <?php else: ?>

            <div class="table-scroll">

                <table id="menuTable">

                    <thead>
                        <tr>
                            <th>Menu Item</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Availability</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($items as $it): ?>

                        <tr class="menu-row"
                            data-name="<?= e(strtolower($it['name'])) ?>"
                            data-category="<?= e(strtolower($it['category'])) ?>">

                            <td>
                                <span class="item-name">
                                    <?= e($it['name']) ?>
                                </span>
                            </td>

                            <td>
                                <span class="item-category">
                                    <?= e($it['category']) ?>
                                </span>
                            </td>

                            <td class="item-price">
                                R<?= number_format((float)$it['price'], 2) ?>
                            </td>

                            <td>
                                <?php if ((int)$it['is_available'] === 1): ?>
                                    <span class="status available">
                                        <i class="fa-solid fa-check"></i> Available
                                    </span>
                                <?php else: ?>
                                    <span class="status unavailable">
                                        <i class="fa-solid fa-xmark"></i> Unavailable
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>

                                <div class="actions">

                                    <details>
                                        <summary class="btn btn-secondary">
                                            <i class="fa-solid fa-pen"></i> Edit
                                        </summary>

                                        <div class="edit-form">

                                            <form method="post" class="menu-edit-form">

                                                <input type="hidden" name="csrf_token"
                                                       value="<?= e(csrf_token()) ?>">

                                                <input type="hidden" name="id"
                                                       value="<?= (int)$it['id'] ?>">

                                                <input type="hidden" name="action"
                                                       value="edit">

                                                <div class="form-group">
                                                    <label>Item Name</label>
                                                    <input name="name"
                                                           value="<?= e($it['name']) ?>" required>
                                                </div>

                                                <div class="form-group">
                                                    <label>Category</label>
                                                    <input name="category"
                                                           value="<?= e($it['category']) ?>" required>
                                                </div>

                                                <div class="form-group">
                                                    <label>Price (R)</label>
                                                    <input name="price" type="number"
                                                           step="0.01" min="0"
                                                           value="<?= e($it['price']) ?>" required>
                                                </div>

                                                <div class="form-group">
                                                    <label>Image Path or URL</label>
                                                    <input name="image"
                                                           value="<?= e($it['image']) ?>">
                                                </div>

                                                <div class="form-group">
                                                    <label>Description</label>
                                                    <textarea name="description"><?= e($it['description']) ?></textarea>
                                                </div>

                                                <button type="submit" class="btn btn-primary">
                                                    <i class="fa-solid fa-floppy-disk"></i>
                                                    Save Changes
                                                </button>

                                            </form>

                                        </div>
                                    </details>

                                    <form method="post" class="inline-form">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= e(csrf_token()) ?>">

                                        <input type="hidden" name="id"
                                               value="<?= (int)$it['id'] ?>">

                                        <button type="submit" class="btn btn-secondary"
                                                name="action" value="toggle">
                                            <i class="fa-solid fa-power-off"></i>
                                            Toggle
                                        </button>

                                        <button type="submit" class="btn btn-danger"
                                                name="action" value="delete"
                                                onclick="return confirm('Are you sure you want to delete <?= e(addslashes($it['name'])) ?>?')">
                                            <i class="fa-solid fa-trash"></i>
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <div class="no-results" id="noResults">
                <i class="fa-solid fa-magnifying-glass"></i>
                <p>No menu items match your search.</p>
            </div>

        <?php endif; ?>

    </section>

</main>

<script>
    const searchInput = document.getElementById('menuSearch');
    const categoryFilter = document.getElementById('categoryFilter');
    const rows = document.querySelectorAll('.menu-row');
    const noResults = document.getElementById('noResults');

    function filterMenu() {
        const search = searchInput.value.toLowerCase().trim();
        const category = categoryFilter.value.toLowerCase();

        let visible = 0;

        rows.forEach(row => {
            const name = row.dataset.name;
            const rowCategory = row.dataset.category;

            const matchesSearch = name.includes(search);
            const matchesCategory = !category || rowCategory === category;

            const show = matchesSearch && matchesCategory;

            row.style.display = show ? '' : 'none';

            if (show) visible++;
        });

        if (noResults) {
            noResults.style.display = visible === 0 ? 'block' : 'none';
        }
    }

    if (searchInput && categoryFilter) {
        searchInput.addEventListener('input', filterMenu);
        categoryFilter.addEventListener('change', filterMenu);
    }
</script>

</body>
</html>
