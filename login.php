<?php
/**
 * login.php — Connexion
 * Vérification du mot de passe avec password_verify (compatible bcrypt).
 */
require_once 'config.php';

if (is_logged()) {
    redirect('index.php');
}

$error = '';
$oldEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oldEmail = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$oldEmail]);
    $user = $stmt->fetch();

    // password_verify renvoie false si $user['password'] n'est pas un hash valide
    if ($user && password_verify($password, $user['password'])) {
        unset($user['password']);
        $_SESSION['user'] = $user;
        // Régénération de l'ID de session (bonnes pratiques)
        session_regenerate_id(true);

        $dest = $user['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php';
        flash('success', 'Bonjour ' . $user['prenom'] . ' !');
        redirect($dest);
    }

    $error = 'E-mail ou mot de passe incorrect.';
}

$pageTitle = 'Connexion';
require_once 'include/header.php';
?>

<div class="auth-wrap">
    <div class="card auth-card">
        <h1>Connexion</h1>
        <p class="muted">Accédez à votre espace client.</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" class="form">
            <div class="form-group">
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email" value="<?= e($oldEmail) ?>" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
        </form>

        <p class="auth-alt">Pas encore de compte ? <a href="register.php">S'inscrire</a></p>

        <div class="demo-accounts">
            <p class="muted"><strong>Comptes de démonstration :</strong></p>
            <p>👤 Client — <code>jean.dupont@mail.com</code> / <code>client123</code></p>
            <p>🛠️ Admin — <code>gerant@resto.fr</code> / <code>admin123</code></p>
        </div>
    </div>
</div>

<?php require_once 'include/footer.php'; ?>
