<?php
/**
 * orders.php — Historique des commandes + suivi du statut en temps réel
 *  - ?order=ID : détail d'une commande avec la frise de progression
 */
require_once 'config.php';
require_login();

$user = current_user();

// ---------- Détail d'une commande ? ----------
$orderDetail = null;
if (!empty($_GET['order'])) {
    $stmt = $pdo->prepare(
        "SELECT o.* FROM orders o WHERE o.id = ? AND o.user_id = ?"
    );
    $stmt->execute([(int)$_GET['order'], $user['id']]);
    $orderDetail = $stmt->fetch();

    if ($orderDetail) {
        $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $stmt->execute([$orderDetail['id']]);
        $orderDetail['items'] = $stmt->fetchAll();
    }
}

// ---------- Liste des commandes du client ----------
$orders = [];
if (!$orderDetail) {
    $stmt = $pdo->prepare(
        "SELECT o.*, (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS nb_articles
         FROM orders o WHERE o.user_id = ?
         ORDER BY o.created_at DESC"
    );
    $stmt->execute([$user['id']]);
    $orders = $stmt->fetchAll();
}

$pageTitle = 'Mes commandes';
require_once 'include/header.php';
?>

<?php if ($orderDetail): ?>
    <!-- ===================== DÉTAIL + SUIVI ===================== -->
    <a href="orders.php" class="back-link">← Mes commandes</a>
    <div class="card order-detail">
        <div class="order-head">
            <h1>Commande n°<?= (int)$orderDetail['id'] ?></h1>
            <span class="status-pill status-<?= e($orderDetail['statut']) ?>">
                <?= statut_label($orderDetail['statut']) ?>
            </span>
        </div>
        <p class="muted">
            Passée le <?= date('d/m/Y à H:i', strtotime($orderDetail['created_at'])) ?>
            — <?= $orderDetail['mode_retrait'] === 'livraison' ? '🛵 Livraison' : '🏃 À emporter' ?>
        </p>

        <?php if ($orderDetail['statut'] !== 'annulee'): ?>
            <!-- Frise de progression (suivi en temps réel) -->
            <div class="timeline">
                <?php
                $steps = statut_steps();
                $currentIdx = array_search($orderDetail['statut'], $steps);
                ?>
                <?php foreach ($steps as $i => $step): ?>
                    <div class="timeline-step <?= $i <= $currentIdx ? 'done' : '' ?> <?= $i === $currentIdx ? 'current' : '' ?>">
                        <div class="dot"></div>
                        <div class="step-label"><?= statut_label($step) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-warning">Cette commande a été annulée.</div>
        <?php endif; ?>

        <table class="table">
            <thead><tr><th>Article</th><th>Prix unit.</th><th>Qté</th><th>Total</th></tr></thead>
            <tbody>
            <?php foreach ($orderDetail['items'] as $it): ?>
                <tr>
                    <td><?= e($it['nom_dish']) ?></td>
                    <td><?= money((float)$it['prix_unitaire']) ?></td>
                    <td><?= (int)$it['quantite'] ?></td>
                    <td><?= money((float)$it['prix_unitaire'] * $it['quantite']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <div class="order-totals">
            <?php if ((float)$orderDetail['frais_livraison'] > 0): ?>
                <div class="summary-row"><span>Frais de livraison</span><span><?= money((float)$orderDetail['frais_livraison']) ?></span></div>
            <?php endif; ?>
            <div class="summary-row total"><span>Total TTC</span><span><?= money((float)$orderDetail['total_ttc']) ?></span></div>
        </div>

        <?php if (!empty($orderDetail['notes'])): ?>
            <p class="muted"><strong>Notes :</strong> <?= e($orderDetail['notes']) ?></p>
        <?php endif; ?>
    </div>

<?php else: ?>
    <!-- ===================== HISTORIQUE ===================== -->
    <h1>Mes commandes</h1>

    <?php if (!empty($_GET['success'])): ?>
        <div class="alert alert-success">
            🎉 Votre commande n°<?= (int)$_GET['success'] ?> a bien été enregistrée !
            <a href="orders.php?order=<?= (int)$_GET['success'] ?>">Suivre ma commande →</a>
        </div>
    <?php endif; ?>

    <?php if (!$orders): ?>
        <div class="card empty-cart">
            <p class="big">🧾</p>
            <h2>Aucune commande pour le moment</h2>
            <a href="index.php" class="btn btn-primary">Découvrir le menu</a>
        </div>
    <?php else: ?>
        <div class="orders-list">
            <?php foreach ($orders as $o): ?>
                <a href="orders.php?order=<?= (int)$o['id'] ?>" class="card order-card">
                    <div class="order-card-left">
                        <span class="order-num">Commande n°<?= (int)$o['id'] ?></span>
                        <span class="muted small">
                            <?= date('d/m/Y à H:i', strtotime($o['created_at'])) ?>
                            · <?= (int)$o['nb_articles'] ?> article(s)
                            · <?= $o['mode_retrait'] === 'livraison' ? 'Livraison' : 'À emporter' ?>
                        </span>
                    </div>
                    <div class="order-card-right">
                        <span class="status-pill status-<?= e($o['statut']) ?>"><?= statut_label($o['statut']) ?></span>
                        <span class="order-total"><?= money((float)$o['total_ttc']) ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require_once 'include/footer.php'; ?>
