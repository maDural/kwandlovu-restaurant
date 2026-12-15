<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['user']) && !empty($_SESSION['user_id'])) {
    $_SESSION['user'] = [
        'id' => (int) $_SESSION['user_id'],
        'full_name' => $_SESSION['full_name'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'role' => $_SESSION['role'] ?? 'customer'
    ];
}

$siteUser = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="Order delicious, freshly prepared meals from KwaNdlovu Restaurant.">
<title><?= htmlspecialchars($pageTitle ?? 'KwaNdlovu Restaurant') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600;1,700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header class="site-header">
  <div class="container nav-wrap">
    <a class="brand" href="index.php">
      <span class="brand-mark">K</span>
      <span>KWANDLOVU<small>RESTAURANT</small></span>
    </a>

    <button class="mobile-menu" id="mobileMenu" aria-label="Open navigation">☰</button>

    <nav class="main-nav" id="mainNav">
      <a class="nav-active" href="#home">Home</a>
      <a href="#menu">Menu</a>
      <a href="#offers">Offers</a>
      <a href="#about">Our story</a>
      <a href="#contact">Contact</a>
    </nav>

    <div class="nav-actions">
      <?php if ($siteUser): ?>
        <a class="nav-login" href="<?= ($siteUser['role'] ?? '') === 'admin' ? 'admin/index.php' : 'customer/dashboard.php' ?>">
          My account
        </a>
      <?php else: ?>
        <a class="nav-login" href="pages/login.php">Sign in</a>
      <?php endif; ?>

      <button class="cart-button" id="openCart" type="button" aria-label="Open cart">
        <span class="cart-symbol">🛒</span>
        <span class="cart-label">My order</span>
        <b id="cartCount">0</b>
      </button>
    </div>
  </div>
</header>