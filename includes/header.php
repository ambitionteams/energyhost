<?php $active = $GLOBALS['__active'] ?? ''; $count = cart_count(); $me = current_customer(); ?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8">

<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($description) ?>">
<link rel="canonical" href="<?= e(rtrim((string)cfg('base_url'), '/') . strtok($_SERVER['REQUEST_URI'] ?? '/', '?')) ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta name="theme-color" content="#0F1A16">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 34 34'%3E%3Ccircle cx='17' cy='17' r='17' fill='%23D5F26B'/%3E%3Cpath d='M19 6 9 19h7l-2 9 10-13h-7l2-9z' fill='%230F1A16'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&family=Noto+Sans+Devanagari:wght@500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=5">
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<div class="announce">
  <span><b>Launch offer:</b> Spark at ₹39/mo for life, for our first 1,000 customers.</span>
  <a href="shared-hosting.php#plans">Claim Spark</a>
</div>
<header class="site-header">
  <div class="wrap">
    <a class="logo" href="index.php" aria-label="EnergyHost home">
      <svg width="34" height="34" viewBox="0 0 34 34" aria-hidden="true"><circle cx="17" cy="17" r="17" fill="#D5F26B"/><path d="M19 6 9 19h7l-2 9 10-13h-7l2-9z" fill="#0F1A16"/></svg>
      <span>EnergyHost</span>
    </a>
    <nav class="nav" aria-label="Main">
      <a href="shared-hosting.php" <?= $active === 'shared' ? 'aria-current="page"' : '' ?>>Shared Hosting</a>
      <a href="cloud-hosting.php" <?= $active === 'cloud' ? 'aria-current="page"' : '' ?>>Cloud Hosting</a>
      <a href="ai-agents.php" <?= $active === 'agents' ? 'aria-current="page"' : '' ?>>AI Agents</a>
      <a href="domains.php" <?= $active === 'domains' ? 'aria-current="page"' : '' ?>>Domains</a>
    </nav>
    <div class="header-actions">
      <a class="cart-link" href="cart.php" aria-label="Cart, <?= $count ?> items"><?= icon('cart') ?><span class="cart-count"><?= $count ?></span></a>
      <a class="btn btn-dark" style="min-height:44px;padding:10px 20px" href="<?= $me ? 'account.php' : 'login.php' ?>"><?= $me ? 'My account' : 'Log in' ?></a>
    </div>
  </div>
</header>
<main id="main">