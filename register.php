<?php
/**
 * register.php — Inscription d'un nouveau client
 * Le mot de passe est haché avec password_hash (bcrypt) avant insertion.
 */
require_once 'config.php';

if (is_logged()) {
    redirect('index.php');
}

$errors = [];
$old = ['nom' => '', 'prenom' => '', 'email' => '', 'telephone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['nom']       = trim($_POST['nom'] ?? '');
    $old['prenom']    = trim($_POST['prenom'] ?? '');
    $old['email']     = trim($_POST['email'] ?? '');
    $old['telephone'] = trim($_POST['telephone'] ?? '');
    $password         = $_POST['password'] ?? '';
    $passwordConfirm  = $_POST['password_confirm'] ?? '';

    // ---------- Validation ----------
    if ($old['nom'] === '' || $old['prenom'] === '') {
        $errors[] = 'Le nom et le prénom sont obligatoires.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Adresse e-mail invalide.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Le mot de passe doit contenir au moins 6 caractères.';
    }
    if ($password !== $passwordConfirm) {
        $errors[] = 'Les deux mots de passe ne correspondent pas.';
    }

    // e-mail déjà utilisé ?
    if (!$errors) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$old['email']]);
        if ($stmt->fetch()) {
            $errors[] = 'Cette adresse e-mail est déjà utilisée.';
        }
    }

    // ---------- Insertion ----------
    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT); // bcrypt
        $stmt = $pdo->prepare(
            "INSERT INTO users (nom, prenom, email, password, telephone, role)
             VALUES (?, ?, ?, ?, ?, 'client')"
        );
        $stmt->execute([$old['nom'], $old['prenom'], $old['email'], $hash, $old['telephone']]);

        // Connexion automatique après inscription
        $userId = (int)$pdo->lastInsertId();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        unset($user['password']);
        $_SESSION['user'] = $user;

        flash('success', 'Bienvenue ' . $user['prenom'] . ' ! Votre compte a été créé.');
        redirect('index.php');
    }
}

$pageTitle = 'Inscription';
require_once 'include/header.php';
?>

<div class="auth-wrap">
    <div class="card auth-card">
        <h1>Créer un compte</h1>
        <p class="muted">Rejoignez-nous pour commander en ligne.</p>

        <?php foreach ($errors as $err): ?>
            <div class="alert alert-danger"><?= e($err) ?></div>
        <?php endforeach; ?>

        <form method="post" class="form">
            <div class="form-row">
                <div class="form-group">
                    <label for="prenom">Prénom</label>
                    <input type="text" id="prenom" name="prenom" value="<?= e($old['prenom']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="nom">Nom</label>
                    <input type="text" id="nom" name="nom" value="<?= e($old['nom']) ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required>
            </div>
            <div class="form-group">
                <label for="telephone">Téléphone <span class="muted">(facultatif)</span></label>
                <input type="tel" id="telephone" name="telephone" value="<?= e($old['telephone']) ?>">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input type="password" id="password" name="password" minlength="6" required>
                </div>
                <div class="form-group">
                    <label for="password_confirm">Confirmer</label>
                    <input type="password" id="password_confirm" name="password_confirm" minlength="6" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Créer mon compte</button>
        </form>

        <p class="auth-alt">Déjà un compte ? <a href="login.php">Se connecter</a></p>
    </div>
</div>

<?php require_once 'include/footer.php'; ?>
