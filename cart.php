<?php
/**
 * cart.php — Panier : ajout / modification / suppression d'articles + totaux
 */
require_once 'config.php';

// ---------- Actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $dishId = (int)($_POST['dish_id'] ?? 0);

    if ($action === 'update') {
        cart_set($dishId, (int)($_POST['qty'] ?? 0));
    } elseif ($action === 'remove') {
        cart_set($dishId, 0);
    } elseif ($action === 'clear') {
        cart_clear();
        flash('success', 'Panier vidé.');
    }
    redirect('cart.php');
}

$detail = cart_detail($pdo);

$pageTitle = 'Mon panier';
require_once 'include/header.php';
?>

<h1>Mon panier</h1>

<?php if (!$detail['items']): ?>
    <div class="card empty-cart">
        <p class="big">🛒</p>
        <h2>Votre panier est vide</h2>
        <p class="muted">Parcourez notre menu et ajoutez vos plats préférés.</p>
        <a href="index.php" class="btn btn-primary">Voir le menu</a>
    </div>
<?php else: ?>
    <div class="cart-layout">
        <div class="card cart-items">
            <table class="table">
                <thead>
                    <tr><th>Article</th><th>Prix unit.</th><th>Qté</th><th>Total</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($detail['items'] as $it): ?>
                    <tr>
                        <td class="cart-item-name">
                            <span class="cart-thumb"><?= dish_image(['image' => $it['image'], 'nom' => $it['nom']]) ?></span>
                            <?= e($it['nom']) ?>
                        </td>
                        <td><?= money($it['prix']) ?></td>
                        <td>
                            <form method="post" class="qty-form">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="dish_id" value="<?= (int)$it['id'] ?>">
                                <input type="number" name="qty" value="<?= (int)$it['qty'] ?>" min="0" class="qty-input">
                                <button type="submit" class="btn btn-ghost btn-sm">OK</button>
                            </form>
                        </td>
                        <td class="cart-line-total"><?= money($it['ligne']) ?></td>
                        <td>
                            <form method="post" onsubmit="return confirm('Retirer cet article ?')">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="dish_id" value="<?= (int)$it['id'] ?>">
                                <button type="submit" class="btn btn-ghost btn-sm" title="Retirer">✕</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="cart-actions">
                <a href="index.php" class="btn btn-ghost">← Continuer mes achats</a>
                <form method="post" onsubmit="return confirm('Vider tout le panier ?')">
                    <input type="hidden" name="action" value="clear">
                    <button type="submit" class="btn btn-ghost">Vider le panier</button>
                </form>
            </div>
        </div>

        <aside class="card cart-summary">
            <h3>Récapitulatif</h3>
            <div class="summary-row"><span>Sous-total</span><span><?= money($detail['sous_total']) ?></span></div>
            <div class="summary-row muted"><span>dont TVA (20%)</span><span><?= money($detail['tva']) ?></span></div>
            <div class="summary-row total"><span>Total TTC</span><span><?= money($detail['sous_total']) ?></span></div>
            <p class="muted small">Les frais de livraison sont calculés à l'étape suivante.</p>
            <a href="checkout.php" class="btn btn-primary btn-block">Passer la commande</a>
        </aside>
    </div>
<?php endif; ?>

<?php require_once 'include/footer.php'; ?>
