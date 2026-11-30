<?php
/**
 * =====================================================================
 *  config.php — Configuration générale + fonctions utilitaires
 *  Plateforme de Restauration & Commandes en Ligne (Phase 1 - PHP natif)
 * =====================================================================
 */

// ---------- Démarrage de session (si pas déjà démarré) ----------
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---------- Paramètres de connexion à la base de données ----------
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // mot de passe root XAMPP par défaut
define('DB_NAME', 'restauration');

// ---------- Constantes métier ----------
define('TVA', 0.20);            // taux de TVA
define('FRAIS_LIVRAISON', 3.50); // frais de livraison (livraison uniquement)
define('SEUIL_LIVRAISON_GRATUITE', 40.00); // livraison gratuite à partir de ce montant

// ---------- Connexion PDO ----------
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Erreur de connexion à la base de données : ' . htmlspecialchars($e->getMessage())
        . '<br><small>Assurez-vous que MySQL est démarré et que <b>database.sql</b> a été importé.</small>');
}

/* =====================================================================
 *  FONCTIONS UTILITAIRES
 * ===================================================================== */

/** Échappe une chaîne pour l'affichage HTML (prévient le XSS). */
function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/** Redirige et arrête l'exécution. */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Stocke un message flash (affiché une seule fois). */
function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

/** Récupère et efface tous les messages flash. */
function get_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/** Formate un montant en euros. */
function money(float $n): string
{
    return number_format($n, 2, ',', ' ') . ' €';
}

/**
 * Renvoie le balisage <img> d'un plat, ou un placeholder si aucune image.
 * $d : ligne de la table dishes (doit contenir 'image' et 'nom').
 */
function dish_image(array $d): string
{
    $img = trim((string)($d['image'] ?? ''));
    if ($img !== '') {
        return '<img src="' . e($img) . '" alt="' . e($d['nom']) . '" loading="lazy">';
    }
    $emoji = '🍽️';
    // petit choix d'emoji selon les premiers mots du nom
    $n = mb_strtolower((string)($d['nom'] ?? ''));
    if (preg_match('/salade|soupe|bruschetta|entrée|entree/', $n)) $emoji = '🥗';
    elseif (preg_match('/burger|pizza|poulet|risotto|plat|steak|pâte|pate/', $n)) $emoji = '🍔';
    elseif (preg_match('/tiramisu|crème|creme|fondant|chocolat|dessert|gâteau|gateau/', $n)) $emoji = '🍰';
    elseif (preg_match('/eau|soda|jus|café|cafe|boisson|thé|the/', $n)) $emoji = '🥤';
    return '<div class="img-placeholder">' . $emoji . '</div>';
}

/* ---------- Authentification ---------- */

/** Renvoie l'utilisateur connecté (tableau) ou null. */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** L'utilisateur est-il connecté ? */
function is_logged(): bool
{
    return !empty($_SESSION['user']);
}

/** L'utilisateur est-il administrateur ? */
function is_admin(): bool
{
    return is_logged() && ($_SESSION['user']['role'] ?? '') === 'admin';
}

/**
 * Protège une page (redirige si non connecté).
 * $base : préfixe de chemin vers la racine ('' pour pages racine, '../' pour admin/).
 */
function require_login(string $base = ''): void
{
    if (!is_logged()) {
        flash('warning', 'Veuillez vous connecter pour accéder à cette page.');
        redirect($base . 'login.php');
    }
}

/**
 * Protège une page admin (redirige si non admin).
 * $base : préfixe de chemin vers la racine ('' pour pages racine, '../' pour admin/).
 */
function require_admin(string $base = ''): void
{
    if (!is_admin()) {
        flash('danger', 'Accès réservé au personnel du restaurant.');
        redirect($base . 'index.php');
    }
}

/** Étiquettes lisibles des statuts de commande. */
function statut_label(string $statut): string
{
    $map = [
        'recue'          => 'Reçue',
        'en_preparation' => 'En préparation',
        'prete'          => 'Prête',
        'en_livraison'   => 'En cours de livraison',
        'livree'         => 'Livrée',
        'annulee'        => 'Annulée',
    ];
    return $map[$statut] ?? $statut;
}

/** Ordre chronologique des statuts (pour le suivi). */
function statut_steps(): array
{
    return ['recue', 'en_preparation', 'prete', 'en_livraison', 'livree'];
}

/* ---------- Panier (stocké en session) ----------
 *  $_SESSION['cart'] = [ dish_id => quantite, ... ]
 */

/** Renvoie le contenu du panier (tableau id => qty). */
function cart(): array
{
    return $_SESSION['cart'] ?? [];
}

/** Ajoute un article au panier (ou incrémente la quantité). */
function cart_add(int $dishId, int $qty = 1): void
{
    $cart = cart();
    $cart[$dishId] = ($cart[$dishId] ?? 0) + $qty;
    if ($cart[$dishId] <= 0) {
        unset($cart[$dishId]);
    }
    $_SESSION['cart'] = $cart;
}

/** Définit la quantité d'un article (0 => retire). */
function cart_set(int $dishId, int $qty): void
{
    $cart = cart();
    if ($qty <= 0) {
        unset($cart[$dishId]);
    } else {
        $cart[$dishId] = $qty;
    }
    $_SESSION['cart'] = $cart;
}

/** Vide le panier. */
function cart_clear(): void
{
    $_SESSION['cart'] = [];
}

/** Nombre total d'articles dans le panier. */
function cart_count(): int
{
    return array_sum(cart());
}

/**
 * Détaille le panier avec les informations produit.
 * Renvoie : ['items'=>[...], 'sous_total'=>float, 'frais'=>float, 'total'=>float, 'tva'=>float]
 */
function cart_detail(PDO $pdo): array
{
    $ids = array_keys(cart());
    $items = [];
    $sousTotal = 0.0;

    if ($ids) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT d.id, d.nom, d.prix, d.image, d.actif
                FROM dishes d WHERE d.id IN ($placeholders)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($ids);
        $byId = [];
        foreach ($stmt->fetchAll() as $r) {
            $byId[$r['id']] = $r;
        }
        foreach (cart() as $id => $qty) {
            if (empty($byId[$id]) || !$byId[$id]['actif']) {
                continue; // produit supprimé ou masqué
            }
            $d = $byId[$id];
            $ligne = (float)$d['prix'] * $qty;
            $sousTotal += $ligne;
            $items[] = [
                'id'   => (int)$d['id'],
                'nom'  => $d['nom'],
                'prix' => (float)$d['prix'],
                'image'=> $d['image'],
                'qty'  => $qty,
                'ligne'=> $ligne,
            ];
        }
    }

    return [
        'items'      => $items,
        'sous_total' => $sousTotal,
        'tva'        => $sousTotal * TVA,
        'frais'      => 0.0, // calculé au checkout selon le mode
        'total'      => $sousTotal,
    ];
}

/** Calcule les frais de livraison selon le mode et le sous-total. */
function frais_livraison(string $mode, float $sousTotal): float
{
    if ($mode !== 'livraison') {
        return 0.0;
    }
    return $sousTotal >= SEUIL_LIVRAISON_GRATUITE ? 0.0 : FRAIS_LIVRAISON;
}

/**
 * BONUS — Simulation d'un e-mail de confirmation de commande.
 * (Pas d'envoi réel : on journalise le « mail » et on renvoie un court résumé
 *  à afficher au client. Remplaçable par un vrai mail() ou une lib. SMTP.)
 */
function simulate_confirmation_mail(array $user, int $orderId, string $mode, float $total): string
{
    $objet = 'Confirmation de votre commande n°' . $orderId;
    $corps = "Bonjour " . ($user['prenom'] ?? '') . ",\n\n"
           . "Nous avons bien reçu votre commande n°" . $orderId . ".\n"
           . "Mode de retrait : " . ($mode === 'livraison' ? 'Livraison' : 'À emporter') . "\n"
           . "Total TTC : " . money($total) . "\n\n"
           . "Merci et à très bientôt !\n— L'équipe du Bistrot";

    // Journalisation (simulation d'envoi)
    $log = __DIR__ . '/emails.log';
    @file_put_contents($log,
        "=== " . date('Y-m-d H:i:s') . " ===\n"
        . "De: no-reply@lebistrot.fr\n"
        . "À: " . $user['email'] . "\n"
        . "Objet: " . $objet . "\n"
        . $corps . "\n\n",
        FILE_APPEND | LOCK_EX);

    return 'Un e-mail de confirmation a été envoyé à ' . $user['email'] . '.';
}
