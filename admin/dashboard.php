<?php
/**
 * admin/dashboard.php — Tableau de bord du restaurant
 *  Statistiques : commandes du jour, chiffre d'affaires, clients, plats actifs.
 */
require_once '../config.php';
require_admin('../');

$base = '../';

// ---------- Statistiques ----------
$today = date('Y-m-d');

// Commandes du jour (hors annulées)
$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS nb, COALESCE(SUM(total_ttc),0) AS ca
     FROM orders
     WHERE DATE(created_at) = ? AND statut <> 'annulee'"
);
$stmt->execute([$today]);
$today = $stmt->fetch();

// Total général
$all = $pdo->query(
    "SELECT COUNT(*) AS nb, COALESCE(SUM(total_ttc),0) AS ca
     FROM orders WHERE statut <> 'annulee'"
)->fetch();

// Nombre de clients
$nbClients = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'client'")->fetchColumn();

// Plats actifs
$nbPlats = $pdo->query("SELECT COUNT(*) FROM dishes WHERE actif = 1")->fetchColumn();

// Commandes en attente (à traiter par la cuisine)
$nbEnAttente = $pdo->query(
    "SELECT COUNT(*) FROM orders WHERE statut IN ('recue','en_preparation')"
)->fetchColumn();

// 5 dernières commandes
$recent = $pdo->query(
    "SELECT o.*, u.prenom, u.nom,
            (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS nb_articles
     FROM orders o JOIN users u ON u.id = o.user_id
     ORDER BY o.created_at DESC LIMIT 5"
)->fetchAll();

$pageTitle = 'Tableau de bord';
require_once '../include/header.php';
?>

<div class="admin-head">
    <h1>Tableau de bord</h1>
    <div class="admin-nav">
        <a href="dashboard.php" class="btn btn-ghost btn-sm active">Tableau de bord</a>
        <a href="menu.php" class="btn btn-ghost btn-sm">Gestion de la carte</a>
        <a href="orders.php" class="btn btn-ghost btn-sm">Commandes (cuisine)</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-num"><?= (int)$today['nb'] ?></div>
        <div class="stat-label">Commandes aujourd'hui</div>
    </div>
    <div class="stat-card">
        <div class="stat-num"><?= money((float)$today['ca']) ?></div>
        <div class="stat-label">Chiffre d'affaires du jour</div>
    </div>
    <div class="stat-card">
        <div class="stat-num"><?= (int)$nbEnAttente ?></div>
        <div class="stat-label">Commandes à traiter</div>
    </div>
    <div class="stat-card">
        <div class="stat-num"><?= (int)$nbClients ?></div>
        <div class="stat-label">Clients inscrits</div>
    </div>
    <div class="stat-card">
        <div class="stat-num"><?= (int)$nbPlats ?></div>
        <div class="stat-label">Plats au menu</div>
    </div>
    <div class="stat-card">
        <div class="stat-num"><?= money((float)$all['ca']) ?></div>
        <div class="stat-label">CA total (<?= (int)$all['nb'] ?> cmd)</div>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <h2>Dernières commandes</h2>
        <a href="orders.php" class="btn btn-primary btn-sm">Gérer les commandes →</a>
    </div>
    <?php if (!$recent): ?>
        <p class="muted">Aucune commande pour le moment.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr><th>N°</th><th>Client</th><th>Articles</th><th>Mode</th><th>Date</th><th>Statut</th><th>Total</th></tr>
            </thead>
            <tbody>
            <?php foreach ($recent as $o): ?>
                <tr>
                    <td>#<?= (int)$o['id'] ?></td>
                    <td><?= e($o['prenom'] . ' ' . $o['nom']) ?></td>
                    <td><?= (int)$o['nb_articles'] ?></td>
                    <td><?= $o['mode_retrait'] === 'livraison' ? 'Livraison' : 'À emporter' ?></td>
                    <td class="small muted"><?= date('d/m H:i', strtotime($o['created_at'])) ?></td>
                    <td><span class="status-pill status-<?= e($o['statut']) ?>"><?= statut_label($o['statut']) ?></span></td>
                    <td><?= money((float)$o['total_ttc']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once '../include/footer.php'; ?>
