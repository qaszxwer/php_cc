<?php
/**
 * admin/menu.php — Gestion de la carte (CRUD)
 *  - Plats : ajout, modification, masquage / désactivation, suppression
 *  - Catégories : ajout, renommage
 */
require_once '../config.php';
require_admin('../');

$base = '../';

// ---------- Actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ===== Plats =====
    if ($action === 'dish_save') {
        $id          = (int)($_POST['id'] ?? 0);
        $categoryId  = (int)($_POST['category_id'] ?? 0);
        $nom         = trim($_POST['nom'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $ingredients = trim($_POST['ingredients'] ?? '');
        $prix        = (float)str_replace(',', '.', $_POST['prix'] ?? '0');
        $image       = trim($_POST['image'] ?? '');
        $actif       = isset($_POST['actif']) ? 1 : 0;

        if ($nom !== '' && $categoryId > 0 && $prix > 0) {
            if ($id > 0) {
                $stmt = $pdo->prepare(
                    "UPDATE dishes SET category_id=?, nom=?, description=?, ingredients=?, prix=?, image=?, actif=? WHERE id=?"
                );
                $stmt->execute([$categoryId, $nom, $description, $ingredients, $prix, $image, $actif, $id]);
                flash('success', 'Plat modifié.');
            } else {
                $stmt = $pdo->prepare(
                    "INSERT INTO dishes (category_id, nom, description, ingredients, prix, image, actif)
                     VALUES (?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([$categoryId, $nom, $description, $ingredients, $prix, $image, $actif]);
                flash('success', 'Plat ajouté.');
            }
        } else {
            flash('danger', 'Nom, catégorie et prix sont obligatoires.');
        }
        redirect('menu.php');
    }

    if ($action === 'dish_toggle') {
        $pdo->prepare("UPDATE dishes SET actif = 1 - actif WHERE id = ?")->execute([(int)$_POST['id']]);
        flash('success', 'Visibilité du plat modifiée.');
        redirect('menu.php');
    }

    if ($action === 'dish_delete') {
        // suppression bloquée si des lignes de commande y font référence
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM order_items WHERE dish_id = ?");
        $stmt->execute([(int)$_POST['id']]);
        if ($stmt->fetchColumn() > 0) {
            flash('danger', 'Impossible de supprimer : ce plat figure dans des commandes. Désactivez-le plutôt.');
        } else {
            $pdo->prepare("DELETE FROM dishes WHERE id = ?")->execute([(int)$_POST['id']]);
            flash('success', 'Plat supprimé.');
        }
        redirect('menu.php');
    }

    // ===== Catégories =====
    if ($action === 'cat_save') {
        $id  = (int)($_POST['id'] ?? 0);
        $nom = trim($_POST['nom'] ?? '');
        if ($nom !== '') {
            if ($id > 0) {
                $pdo->prepare("UPDATE categories SET nom = ? WHERE id = ?")->execute([$nom, $id]);
                flash('success', 'Catégorie renommée.');
            } else {
                $maxOrdre = (int)$pdo->query("SELECT COALESCE(MAX(ordre),0) FROM categories")->fetchColumn();
                $pdo->prepare("INSERT INTO categories (nom, ordre) VALUES (?, ?)")->execute([$nom, $maxOrdre + 1]);
                flash('success', 'Catégorie ajoutée.');
            }
        }
        redirect('menu.php');
    }

    if ($action === 'cat_delete') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM dishes WHERE category_id = ?");
        $stmt->execute([(int)$_POST['id']]);
        if ($stmt->fetchColumn() > 0) {
            flash('danger', 'Impossible : cette catégorie contient des plats.');
        } else {
            $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([(int)$_POST['id']]);
            flash('success', 'Catégorie supprimée.');
        }
        redirect('menu.php');
    }
}

// ---------- Données ----------
$categories = $pdo->query("SELECT id, nom FROM categories ORDER BY ordre, nom")->fetchAll();
$dishes = $pdo->query(
    "SELECT d.*, c.nom AS categorie
     FROM dishes d JOIN categories c ON c.id = d.category_id
     ORDER BY c.ordre, d.nom"
)->fetchAll();

// Plat à éditer (?edit=ID)
$editing = null;
if (!empty($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM dishes WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch();
}

$pageTitle = 'Gestion de la carte';
require_once '../include/header.php';
?>

<div class="admin-head">
    <h1>Gestion de la carte</h1>
    <div class="admin-nav">
        <a href="dashboard.php" class="btn btn-ghost btn-sm">Tableau de bord</a>
        <a href="menu.php" class="btn btn-ghost btn-sm active">Gestion de la carte</a>
        <a href="orders.php" class="btn btn-ghost btn-sm">Commandes (cuisine)</a>
    </div>
</div>

<div class="menu-admin-layout">
    <!-- ===== Formulaire plat ===== -->
    <div class="card">
        <h2><?= $editing ? 'Modifier le plat' : 'Ajouter un plat' ?></h2>
        <?php if ($editing): ?><a href="menu.php" class="small">← Annuler la modification</a><?php endif; ?>

        <form method="post" class="form">
            <input type="hidden" name="action" value="dish_save">
            <input type="hidden" name="id" value="<?= $editing ? (int)$editing['id'] : 0 ?>">

            <div class="form-group">
                <label>Nom du plat</label>
                <input type="text" name="nom" value="<?= e($editing['nom'] ?? '') ?>" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Catégorie</label>
                    <select name="category_id" required>
                        <option value="">— Choisir —</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= $editing && (int)$editing['category_id'] === (int)$c['id'] ? 'selected' : '' ?>>
                                <?= e($c['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Prix (€)</label>
                    <input type="number" step="0.01" min="0" name="prix" value="<?= e($editing['prix'] ?? '') ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="2"><?= e($editing['description'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label>Ingrédients</label>
                <textarea name="ingredients" rows="2"><?= e($editing['ingredients'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label>Image <span class="muted">(URL, facultatif)</span></label>
                <input type="text" name="image" value="<?= e($editing['image'] ?? '') ?>" placeholder="https://...">
            </div>
            <label class="checkbox">
                <input type="checkbox" name="actif" <?= ($editing ? $editing['actif'] : 1) ? 'checked' : '' ?>>
                Visible au menu (actif)
            </label>
            <button type="submit" class="btn btn-primary"><?= $editing ? 'Enregistrer les modifications' : 'Ajouter au menu' ?></button>
        </form>
    </div>

    <!-- ===== Liste des plats ===== -->
    <div class="card">
        <h2>Plats du menu</h2>
        <table class="table">
            <thead>
                <tr><th>Plat</th><th>Catégorie</th><th>Prix</th><th>Statut</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($dishes as $d): ?>
                <tr class="<?= $d['actif'] ? '' : 'row-inactive' ?>">
                    <td><?= e($d['nom']) ?></td>
                    <td><?= e($d['categorie']) ?></td>
                    <td><?= money((float)$d['prix']) ?></td>
                    <td>
                        <span class="badge <?= $d['actif'] ? 'badge-active' : 'badge-inactive' ?>">
                            <?= $d['actif'] ? 'Actif' : 'Masqué' ?>
                        </span>
                    </td>
                    <td class="row-actions">
                        <a href="menu.php?edit=<?= (int)$d['id'] ?>" class="btn btn-ghost btn-sm">Modifier</a>
                        <form method="post" onsubmit="return confirm('Changer la visibilité ?')">
                            <input type="hidden" name="action" value="dish_toggle">
                            <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                            <button type="submit" class="btn btn-ghost btn-sm"><?= $d['actif'] ? 'Masquer' : 'Afficher' ?></button>
                        </form>
                        <form method="post" onsubmit="return confirm('Supprimer définitivement ?')">
                            <input type="hidden" name="action" value="dish_delete">
                            <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Suppr.</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ===== Catégories ===== -->
<div class="card">
    <h2>Catégories</h2>
    <div class="cat-list">
        <?php foreach ($categories as $c): ?>
            <div class="cat-item">
                <form method="post" class="cat-edit">
                    <input type="hidden" name="action" value="cat_save">
                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                    <input type="text" name="nom" value="<?= e($c['nom']) ?>" class="cat-input">
                    <button type="submit" class="btn btn-ghost btn-sm">OK</button>
                </form>
                <form method="post" onsubmit="return confirm('Supprimer cette catégorie ?')">
                    <input type="hidden" name="action" value="cat_delete">
                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">✕</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
    <hr class="sep">
    <form method="post" class="form cat-add">
        <input type="hidden" name="action" value="cat_save">
        <input type="hidden" name="id" value="0">
        <input type="text" name="nom" placeholder="Nouvelle catégorie (ex: Sandwichs)" required>
        <button type="submit" class="btn btn-primary btn-sm">Ajouter</button>
    </form>
</div>

<?php require_once '../include/footer.php'; ?>
