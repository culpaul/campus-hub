<?php
$current = basename($_SERVER['SCRIPT_NAME']);
$links = [
    ['./', 'home', 'Home', ['index.php', 'verify.php']],
    ['activities', 'calendar', 'Activities', ['activities.php', 'activity_form.php']],
    ['equipment', 'cube', 'Resources', ['resources.php', 'equipment_form.php']],
    ['borrowings', 'box', $user && $user['role'] === 'admin' ? 'All Borrowings' : 'My Borrowings', ['borrowings.php']],
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> | <?= APP_NAME ?></title>
  <link rel="stylesheet" href="style.css?v=4">
  <link rel="manifest" href="manifest.json">
  <meta name="theme-color" content="#0b4a32">
  <link rel="icon" href="icons/icon-192.png">
  <link rel="apple-touch-icon" href="icons/icon-192.png">
</head>
<body class="<?= $user ? 'signed-in' : 'guest' ?>">
<header class="sidebar">
  <div class="brand">
    <?= icon('building') ?>
    <p class="name"><?= APP_NAME ?></p>
    <p class="tagline">Borrow. Track. Stay Productive.</p>
  </div>
  <?php if ($user): ?>
    <nav aria-label="Main">
      <?php foreach ($links as [$href, $linkIcon, $label, $pages]): ?>
        <a href="<?= $href ?>" <?= in_array($current, $pages, true) ? 'aria-current="page"' : '' ?>><?= icon($linkIcon) ?><span><?= $label ?></span></a>
      <?php endforeach; ?>
    </nav>
    <div class="account">
      <span class="avatar" aria-hidden="true"><?= e(initials($user['full_name'])) ?></span>
      <p><?= e($user['full_name']) ?><small><?= $user['role'] === 'admin' ? 'Administrator' : 'Student' ?></small></p>
      <form method="post" action="logout">
        <?= csrf_field() ?>
        <button class="logout">Log out</button>
      </form>
    </div>
  <?php endif; ?>
  <button type="button" class="logout install" id="install" hidden>Install app</button>
</header>
<main class="<?= e($layout) ?>">
  <?php if ($layout === 'auth'): ?>
    <div class="banner"><img src="img/campus.jpg" alt="Campus buildings and basketball court"></div>
  <?php endif; ?>
  <div class="content">
  <?php if ($flash): ?>
    <p class="flash <?= e($flash[1]) ?>" role="status"><?= e($flash[0]) ?></p>
  <?php endif; ?>
