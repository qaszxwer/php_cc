<?php
/**
 * account.php — Espace client : profil + gestion des adresses de livraison
 */
require_once 'config.php';
require_login();

$user = current_user();

// ---------- Actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ----- Mise à jour du profil -----
    if ($action === 'profile') {
        $prenom    = trim($_POST['prenom'] ?? '');
        $nom       = trim($_POST['nom'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $password  = $_POST['password'] ?? '';
        $errors = [];

        if ($prenom === '' || $nom === '') {
            $errors[] = 'Prénom et nom obligatoires.';
        }
        if ($password !== '' && strlen($password) < 6) {
            $errors[] = 'Le nouveau mot de passe doit faire au moins 6 caractères.';
        }

        if (!$errors) {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET prenom=?, nom=?, telephone=?, password=? WHERE id=?");
                $stmt->execute([$prenom, $nom, $telephone, $hash, $user['id']]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET prenom=?, nom=?, telephone=? WHERE id=?");
                $stmt->execute([$prenom, $nom, $telephone, $user['id']]);
            }
            // rafraîchit la session
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
            $stmt->execute([$user['id']]);
            $fresh = $stmt->fetch();
            unset($fresh['password']);
            $_SESSION['user'] = $fresh;
            flash('success', 'Profil mis à jour.');
            redirect('account.php');
        }
        $profileErrors = $errors;
        $oldProfile = ['prenom' => $prenom, 'nom' => $nom, 'telephone' => $telephone];
    }

    // ----- Ajout d'une adresse -----
    if ($action === 'add_addr') {
        $label = trim($_POST['label'] ?? '');
        $rue   = trim($_POST['rue'] ?? '');
        $ville = trim($_POST['ville'] ?? '');
        $cp    = trim($_POST['code_postal'] ?? '');
        if ($rue !== '' && $ville !== '') {
            $stmt = $pdo->prepare(
                "INSERT INTO deliveries (user_id, label, rue, ville, code_postal, is_default)
                 VALUES (?, ?, ?, ?, ?, 0)"
            );
            $stmt->execute([$user['id'], $label ?: 'Adresse', $rue, $ville, $cp]);
            flash('success', 'Adresse ajoutée.');
            redirect('account.php');
        }
        $addrErrors = ['Rue et ville sont obligatoires.'];
    }

    // ----- Suppression d'une adresse -----
    if ($action === 'del_addr') {
        $stmt = $pdo->prepare("DELETE FROM deliveries WHERE id=? AND user_id=?");
        $stmt->execute([(int)$_POST['id'], $user['id']]);
        flash('success', 'Adresse supprimée.');
        redirect('account.php');
    }

    // ----- Adresse par défaut -----
    if ($action === 'default_addr') {
        $pdo->prepare("UPDATE deliveries SET is_default = 0 WHERE user_id = ?")->execute([$user['id']]);
        $pdo->prepare("UPDATE deliveries SET is_default = 1 WHERE id = ? AND user_id = ?")
             ->execute([(int)$_POST['id'], $user['id']]);
        flash('success', 'Adresse par défaut modifiée.');
        redirect('account.php');
    }
}

// Adresses du client
$stmt = $pdo->prepare("SELECT * FROM deliveries WHERE user_id = ? ORDER BY is_default DESC, id");
$stmt->execute([$user['id']]);
$addresses = $stmt->fetchAll();

$pageTitle = 'Mon compte';
require_once 'include/header.php';
?>

<h1>Mon compte</h1>

<div class="account-layout">
    <!-- ===== Profil ===== -->
    <div class="card">
        <h2>Profil</h2>
        <form method="post" class="form">
            <input type="hidden" name="action" value="profile">
            <?php foreach (($profileErrors ?? []) as $err): ?>
                <div class="alert alert-danger"><?= e($err) ?></div>
            <?php endforeach; ?>
            <div class="form-row">
                <div class="form-group">
                    <label>Prénom</label>
                    <input type="text" name="prenom" value="<?= e($oldProfile['prenom'] ?? $user['prenom']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Nom</label>
                    <input type="text" name="nom" value="<?= e($oldProfile['nom'] ?? $user['nom']) ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label>E-mail</label>
                <input type="email" value="<?= e($user['email']) ?>" disabled>
            </div>
            <div class="form-group">
                <label>Téléphone</label>
                <input type="tel" name="telephone" value="<?= e($oldProfile['telephone'] ?? $user['telephone']) ?>">
            </div>
            <div class="form-group">
                <label>Nouveau mot de passe <span class="muted">(laisser vide pour ne pas changer)</span></label>
                <input type="password" name="password" minlength="6">
            </div>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
        </form>
    </div>

    <!-- ===== Adresses de livraison ===== -->
    <div class="card">
        <h2>Adresses de livraison</h2>

        <?php foreach (($addrErrors ?? []) as $err): ?>
            <div class="alert alert-danger"><?= e($err) ?></div>
        <?php endforeach; ?>

        <?php if ($addresses): ?>
            <ul class="addr-list">
                <?php foreach ($addresses as $a): ?>
                    <li class="addr-item">
                        <div class="addr-info">
                            <strong><?= e($a['label']) ?></strong>
                            <?php if ($a['is_default']): ?><span class="badge badge-default">par défaut</span><?php endif; ?>
                            <div class="muted small"><?= e($a['rue']) ?>, <?= e($a['code_postal'] . ' ' . $a['ville']) ?></div>
                        </div>
                        <div class="addr-actions">
                            <?php if (!$a['is_default']): ?>
                                <form method="post">
                                    <input type="hidden" name="action" value="default_addr">
                                    <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                    <button type="submit" class="btn btn-ghost btn-sm">Défaut</button>
                                </form>
                            <?php endif; ?>
                            <form method="post" onsubmit="return confirm('Supprimer cette adresse ?')">
                                <input type="hidden" name="action" value="del_addr">
                                <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                <button type="submit" class="btn btn-ghost btn-sm">✕</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted">Aucune adresse enregistrée.</p>
        <?php endif; ?>

        <hr class="sep">
        <h3>Ajouter une adresse</h3>
        <form method="post" class="form">
            <input type="hidden" name="action" value="add_addr">
            <div class="form-row">
                <div class="form-group">
                    <label>Libellé</label>
                    <input type="text" name="label" placeholder="Maison, Bureau...">
                </div>
                <div class="form-group">
                    <label>Code postal</label>
                    <input type="text" name="code_postal">
                </div>
            </div>
            <div class="form-group">
                <label>Rue / N°</label>
                <input type="text" name="rue">
            </div>
            <div class="form-group">
                <label>Ville</label>
                <input type="text" name="ville">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Ajouter</button>
        </form>
    </div>
</div>

<?php require_once 'include/footer.php'; ?>
