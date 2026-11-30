<?php
/**
 * index.php — Page d'accueil : menu filtrable par catégorie + fiche produit
 */
require_once 'config.php';

// ---------- Action : ajout au panier ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $dishId = (int)($_POST['dish_id'] ?? 0);
    $qty    = max(1, (int)($_POST['qty'] ?? 1));
    // vérifie que le plat existe et est actif
    $stmt = $pdo->prepare("SELECT id FROM dishes WHERE id = ? AND actif = 1");
    $stmt->execute([$dishId]);
    if ($stmt->fetch()) {
        cart_add($dishId, $qty);
        flash('success', 'Article ajouté au panier.');
    }
    redirect('index.php' . (!empty($_POST['cat']) ? '?cat=' . (int)$_POST['cat'] : ''));
}

// ---------- Filtre par catégorie ----------
$catFilter = (int)($_GET['cat'] ?? 0);

// Catégories (pour le menu de filtres)
$categories = $pdo->query("SELECT id, nom FROM categories ORDER BY ordre, nom")->fetchAll();

// ---------- Fiche produit ? ----------
$dishDetail = null;
if (!empty($_GET['dish'])) {
    $stmt = $pdo->prepare(
        "SELECT d.*, c.nom AS categorie
         FROM dishes d JOIN categories c ON c.id = d.category_id
         WHERE d.id = ? AND d.actif = 1"
    );
    $stmt->execute([(int)$_GET['dish']]);
    $dishDetail = $stmt->fetch();
}

// ---------- Liste des plats ----------
if ($dishDetail) {
    $dishes = [];
} else {
    if ($catFilter) {
        $stmt = $pdo->prepare(
            "SELECT d.*, c.nom AS categorie
             FROM dishes d JOIN categories c ON c.id = d.category_id
             WHERE d.actif = 1 AND d.category_id = ?
             ORDER BY c.ordre, d.nom"
        );
        $stmt->execute([$catFilter]);
    } else {
        $stmt = $pdo->query(
            "SELECT d.*, c.nom AS categorie
             FROM dishes d JOIN categories c ON c.id = d.category_id
             WHERE d.actif = 1
             ORDER BY c.ordre, d.nom"
        );
    }
    $dishes = $stmt->fetchAll();
}

$pageTitle = 'Le Bistrot — Menu';
require_once 'include/header.php';
?>

<section class="hero">
    <h1>Notre Menu</h1>
    <p class="muted">Commandez en ligne — à emporter ou en livraison.</p>
</section>

<?php if ($dishDetail): ?>
    <!-- ===================== FICHE PRODUIT ===================== -->
    <a href="index.php<?= $catFilter ? '?cat=' . $catFilter : '' ?>" class="back-link">← Retour au menu</a>
    <div class="product-detail card">
        <div class="product-detail-img">
            <?= dish_image($dishDetail) ?>
        </div>
        <div class="product-detail-body">
            <span class="badge"><?= e($dishDetail['categorie']) ?></span>
            <h2><?= e($dishDetail['nom']) ?></h2>
            <p class="desc"><?= nl2br(e($dishDetail['description'])) ?></p>
            <?php if (!empty($dishDetail['ingredients'])): ?>
                <p class="ingredients"><strong>Ingrédients :</strong> <?= e($dishDetail['ingredients']) ?></p>
            <?php endif; ?>
            <p class="price"><?= money((float)$dishDetail['prix']) ?></p>
            <form method="post" class="add-form">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="dish_id" value="<?= (int)$dishDetail['id'] ?>">
                <input type="hidden" name="cat" value="<?= $catFilter ?>">
                <label>Quantité
                    <input type="number" name="qty" value="1" min="1" class="qty-input">
                </label>
                <button type="submit" class="btn btn-primary">Ajouter au panier</button>
            </form>
        </div>
    </div>

<?php else: ?>
    <!-- ===================== MENU ===================== -->
    <div class="filter-bar">
        <a href="index.php" class="filter-chip <?= $catFilter ? '' : 'active' ?>">Tous</a>
        <?php foreach ($categories as $c): ?>
            <a href="index.php?cat=<?= (int)$c['id'] ?>"
               class="filter-chip <?= $catFilter === (int)$c['id'] ? 'active' : '' ?>">
                <?= e($c['nom']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if (!$dishes): ?>
        <p class="empty">Aucun plat disponible dans cette catégorie.</p>
    <?php else: ?>
        <div class="grid">
            <?php foreach ($dishes as $d): ?>
                <div class="card dish-card">
                    <a href="index.php?dish=<?= (int)$d['id'] ?>&cat=<?= $catFilter ?>" class="dish-img">
                        <?= dish_image($d) ?>
                    </a>
                    <div class="dish-body">
                        <span class="badge"><?= e($d['categorie']) ?></span>
                        <h3><a href="index.php?dish=<?= (int)$d['id'] ?>&cat=<?= $catFilter ?>"><?= e($d['nom']) ?></a></h3>
                        <p class="desc small"><?= e(mb_strimwidth($d['description'] ?? '', 0, 90, '…')) ?></p>
                        <div class="dish-foot">
                            <span class="price"><?= money((float)$d['prix']) ?></span>
                            <form method="post">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="dish_id" value="<?= (int)$d['id'] ?>">
                                <input type="hidden" name="cat" value="<?= $catFilter ?>">
                                <button type="submit" class="btn btn-primary btn-sm" title="Ajouter au panier">+ Ajouter</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require_once 'include/footer.php'; ?>
