<?php
/** @var string $pageTitle */
/** @var string $active */
$pageTitle = $pageTitle ?? SITE_NAME;
$active = $active ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" href="assets/img/linktech-logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500;1,600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container nav">
        <a class="brand" href="index.php">
            <img class="logo-mark" src="assets/img/linktech-logo-light.png" alt="" width="44" height="44">
            <span>Link<em>Tech</em></span>
        </a>
        <input type="checkbox" id="nav-toggle" class="nav-toggle" aria-label="Open menu">
        <label for="nav-toggle" class="nav-burger" aria-hidden="true"><span></span></label>
        <nav class="nav-links">
            <a href="index.php#about" <?= $active === 'about' ? 'class="is-active"' : '' ?>>About</a>
            <a href="index.php#outputs" <?= $active === 'outputs' ? 'class="is-active"' : '' ?>>Outputs</a>
            <a href="index.php#team">Team</a>
            <a href="upload.php" class="nav-upload<?= $active === 'upload' ? ' is-active' : '' ?>">Upload</a>
        </nav>
    </div>
</header>
<main>
