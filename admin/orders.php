<?php
/**
 * admin/orders.php — Interface Cuisine : suivi des commandes en temps réel
 *  - Visualisation des commandes arrivantes
 *  - Changement de statut (Reçue → En préparation → Prête → En livraison → Livrée)
 *  - Possibilité d'annuler
 */
require_once '../config.php';
require_admin('../');

$base = '../';

// ---------- Changement de statut ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'statut') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $newStatut = $_POST['statut'] ?? '';
    $valides = ['recue','en_preparation','prete','en_livraison','livree','annulee'];

    if (in_array($newStatut, $valides, true)) {
        $pdo->prepare("UPDATE orders SET statut = ? WHERE id = ?")->execute([$newStatut, $orderId]);
        flash('success', 'Commande n°' . $orderId . ' → ' . statut_label($newStatut) . '.');
    }
    redirect('orders.php');
}

// ---------- Filtre ----------
$filter = $_GET['statut'] ?? '';
$where = '';
$params = [];
if ($filter && in_array($filter, ['recue','en_preparation','prete','en_livraison','livree','annulee'], true)) {
    $where = 'WHERE o.statut = ?';
    $params[] = $filter;
}

// Commandes (plus récentes d'abord)
$sql = "SELECT o.*, u.prenom, u.nom,
               (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS nb_articles
        FROM orders o JOIN users u ON u.id = o.user_id
        $where
        ORDER BY o.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Détail (articles) d'une commande
$detail = null;
if (!empty($_GET['order'])) {
    $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $stmt->execute([(int)$_GET['order']]);
    $detail = $stmt->fetchAll();
}

$pageTitle = 'Commandes — Cuisine';
require_once '../include/header.php';
?>

<div class="admin-head">
    <h1>Commandes <span class="muted">(cuisine)</span></h1>
    <div class="admin-nav">
        <a href="dashboard.php" class="btn btn-ghost btn-sm">Tableau de bord</a>
        <a href="menu.php" class="btn btn-ghost btn-sm">Gestion de la carte</a>
        <a href="orders.php" class="btn btn-ghost btn-sm active">Commandes (cuisine)</a>
    </div>
</div>

<!-- Filtres -->
<div class="filter-bar">
    <a href="orders.php" class="filter-chip <?= $filter === '' ? 'active' : '' ?>">Toutes</a>
    <?php foreach (statut_steps() as $s): ?>
        <a href="orders.php?statut=<?= $s ?>" class="filter-chip <?= $filter === $s ? 'active' : '' ?>"><?= statut_label($s) ?></a>
    <?php endforeach; ?>
    <a href="orders.php?statut=annulee" class="filter-chip <?= $filter === 'annulee' ? 'active' : '' ?>">Annulées</a>
</div>

<?php if (!$orders): ?>
    <div class="card empty-cart"><h2>Aucune commande</h2></div>
<?php else: ?>
    <div class="admin-orders">
        <?php foreach ($orders as $o): ?>
            <div class="card admin-order <?= e($o['statut']) ?>">
                <div class="admin-order-top">
                    <div>
                        <strong>Commande n°<?= (int)$o['id'] ?></strong>
                        <span class="status-pill status-<?= e($o['statut']) ?>"><?= statut_label($o['statut']) ?></span>
                    </div>
                    <span class="muted small"><?= date('d/m H:i', strtotime($o['created_at'])) ?></span>
                </div>

                <p class="small">
                    👤 <?= e($o['prenom'] . ' ' . $o['nom']) ?>
                    · <?= $o['mode_retrait'] === 'livraison' ? '🛵 Livraison' : '🏃 À emporter' ?>
                    · <?= (int)$o['nb_articles'] ?> article(s)
                    · <strong><?= money((float)$o['total_ttc']) ?></strong>
                </p>

                <?php if (!empty($o['notes'])): ?>
                    <p class="notes small">📝 <?= e($o['notes']) ?></p>
                <?php endif; ?>

                <!-- Articles (détail) -->
                <?php if ($detail && (int)$_GET['order'] === (int)$o['id']): ?>
                    <ul class="items-list">
                        <?php foreach ($detail as $it): ?>
                            <li><?= (int)$it['quantite'] ?> × <?= e($it['nom_dish']) ?> — <?= money((float)$it['prix_unitaire'] * $it['quantite']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <a href="orders.php<?= $filter ? '?statut=' . $filter : '' ?>" class="small">Masquer le détail</a>
                <?php else: ?>
                    <a href="orders.php?order=<?= (int)$o['id']><?= $filter ? '&statut=' . e($filter) : '' ?>" class="small">Voir les articles →</a>
                <?php endif; ?>

                <!-- Changement de statut -->
                <?php if ($o['statut'] !== 'livree' && $o['statut'] !== 'annulee'): ?>
                    <form method="post" class="statut-form">
                        <input type="hidden" name="action" value="statut">
                        <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                        <select name="statut" class="statut-select">
                            <?php foreach (statut_steps() as $s): ?>
                                <option value="<?= $s ?>" <?= $o['statut'] === $s ? 'selected' : '' ?>>
                                    Passer à : <?= statut_label($s) ?>
                                </option>
                            <?php endforeach; ?>
                            <option value="annulee">Annuler la commande</option>
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm">Mettre à jour</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once '../include/footer.php'; ?>
