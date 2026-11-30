<?php
/**
 * include/header.php — En-tête commun (à appeler APRÈS config.php)
 *
 * Variables optionnelles à définir AVANT l'inclusion :
 *   $pageTitle : titre de la page
 *   $base      : préfixe de chemin vers la racine du projet
 *                (pages racine : ''  |  pages admin : '../')
 */
if (!isset($pageTitle)) {
    $pageTitle = 'Le Bistrot — Commandes en ligne';
}
$base = $base ?? '';
$u = current_user();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= $base ?>assets/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a href="<?= $base ?>index.php" class="brand">🍽️ <span>Le Bistrot</span></a>
        <nav class="main-nav">
            <a href="<?= $base ?>index.php" class="nav-link">Menu</a>
            <?php if (is_logged()): ?>
                <a href="<?= $base ?>orders.php" class="nav-link">Mes commandes</a>
                <a href="<?= $base ?>account.php" class="nav-link">Mon compte</a>
                <?php if (is_admin()): ?>
                    <a href="<?= $base ?>admin/dashboard.php" class="nav-link nav-admin">Administration</a>
                <?php endif; ?>
                <a href="<?= $base ?>logout.php" class="nav-link">Déconnexion</a>
            <?php else: ?>
                <a href="<?= $base ?>login.php" class="nav-link">Connexion</a>
                <a href="<?= $base ?>register.php" class="btn btn-primary btn-sm">Inscription</a>
            <?php endif; ?>
        </nav>
        <a href="<?= $base ?>cart.php" class="cart-link" title="Panier">
            🛒 <span class="cart-badge"><?= cart_count() ?></span>
        </a>
    </div>
</header>

<main class="container main-content">
<?php foreach (get_flashes() as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
<?php endforeach; ?>
