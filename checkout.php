<?php
/**
 * checkout.php — Validation de la commande
 *  - Choix du mode de retrait (à emporter / livraison)
 *  - Choix / saisie de l'adresse de livraison
 *  - Création de la commande + lignes (dans une transaction SQL)
 *  - Calcul des totaux TTC et des frais de livraison
 */
require_once 'config.php';
require_login();

$detail = cart_detail($pdo);

// Panier vide ?
if (!$detail['items']) {
    flash('warning', 'Votre panier est vide.');
    redirect('index.php');
}

$user = current_user();
$errors = [];

// ---------- Adresses enregistrées ----------
$stmt = $pdo->prepare("SELECT * FROM deliveries WHERE user_id = ? ORDER BY is_default DESC, id");
$stmt->execute([$user['id']]);
$addresses = $stmt->fetchAll();

$defaultAddr = null;
foreach ($addresses as $a) {
    if ($a['is_default']) { $defaultAddr = $a; break; }
}
$defaultAddr = $defaultAddr ?? ($addresses[0] ?? null);

// ---------- Soumission ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode   = ($_POST['mode_retrait'] ?? '') === 'livraison' ? 'livraison' : 'a_emporter';
    $notes  = trim($_POST['notes'] ?? '');
    $addrId = (int)($_POST['delivery_id'] ?? 0);

    // Saisie d'une nouvelle adresse
    $newRue   = trim($_POST['rue'] ?? '');
    $newVille = trim($_POST['ville'] ?? '');
    $newCp    = trim($_POST['code_postal'] ?? '');
    $newLabel = trim($_POST['label'] ?? '');

    $errors = [];
    $addrInfo = null; // [label, rue, ville, cp]

    if ($mode === 'livraison') {
        if ($addrId > 0) {
            $stmt = $pdo->prepare("SELECT * FROM deliveries WHERE id = ? AND user_id = ?");
            $stmt->execute([$addrId, $user['id']]);
            $addrInfo = $stmt->fetch();
        } elseif ($newRue !== '' && $newVille !== '') {
            $addrInfo = [
                'label' => $newLabel ?: 'Nouvelle adresse',
                'rue'   => $newRue,
                'ville' => $newVille,
                'code_postal' => $newCp,
            ];
        }
        if (!$addrInfo) {
            $errors[] = 'Veuillez choisir ou saisir une adresse de livraison.';
        }
    }

    if (!$errors) {
        // ---- Recalcul des totaux (jamais de confiance au client) ----
        $sousTotal = (float)$detail['sous_total'];
        $frais     = frais_livraison($mode, $sousTotal);
        $total     = $sousTotal + $frais;

        $pdo->beginTransaction();
        try {
            // 1) Enregistrement d'une nouvelle adresse si besoin
            if ($mode === 'livraison' && $addrId <= 0) {
                $stmt = $pdo->prepare(
                    "INSERT INTO deliveries (user_id, label, rue, ville, code_postal, is_default)
                     VALUES (?, ?, ?, ?, ?, 0)"
                );
                $stmt->execute([$user['id'], $addrInfo['label'], $addrInfo['rue'], $addrInfo['ville'], $addrInfo['code_postal']]);
            }

            // 2) Création de la commande
            $stmt = $pdo->prepare(
                "INSERT INTO orders (user_id, mode_retrait, statut, total_ttc, frais_livraison, notes)
                 VALUES (?, ?, 'recue', ?, ?, ?)"
            );
            $stmt->execute([$user['id'], $mode, $total, $frais, $notes]);
            $orderId = (int)$pdo->lastInsertId();

            // 3) Lignes de commande
            $stmt = $pdo->prepare(
                "INSERT INTO order_items (order_id, dish_id, nom_dish, prix_unitaire, quantite)
                 VALUES (?, ?, ?, ?, ?)"
            );
            foreach ($detail['items'] as $it) {
                $stmt->execute([$orderId, $it['id'], $it['nom'], $it['prix'], $it['qty']]);
            }

            $pdo->commit();
        } catch (Exception $ex) {
            $pdo->rollBack();
            flash('danger', 'Une erreur est survenue lors de la commande. Veuillez réessayer.');
            redirect('cart.php');
        }

        cart_clear();

        // ---- Bonus : simulation d'e-mail de confirmation ----
        $mail = simulate_confirmation_mail($user, $orderId, $mode, $total);

        flash('success', 'Commande n°' . $orderId . ' confirmée ! ' . $mail);
        redirect('orders.php?success=' . $orderId);
    }

    // garde les valeurs saisies pour réafficher
    $oldMode = $mode;
    $oldNotes = $notes;
    $oldAddr = ['rue' => $newRue, 'ville' => $newVille, 'code_postal' => $newCp, 'label' => $newLabel];
}

$pageTitle = 'Valider ma commande';
require_once 'include/header.php';
?>

<h1>Valider ma commande</h1>

<div class="checkout-layout">
    <div class="card checkout-form">
        <?php foreach ($errors as $err): ?>
            <div class="alert alert-danger"><?= e($err) ?></div>
        <?php endforeach; ?>

        <form method="post" class="form">
            <h3>Mode de retrait</h3>
            <div class="radio-row">
                <label class="radio-card <?= ($oldMode ?? '') === 'a_emporter' ? 'active' : '' ?>">
                    <input type="radio" name="mode_retrait" value="a_emporter"
                           <?= ($oldMode ?? 'a_emporter') === 'a_emporter' ? 'checked' : '' ?>>
                    <span class="radio-emoji">🏃</span>
                    <span><strong>À emporter</strong><br><small class="muted">Retrait en restaurant</small></span>
                </label>
                <label class="radio-card <?= ($oldMode ?? '') === 'livraison' ? 'active' : '' ?>">
                    <input type="radio" name="mode_retrait" value="livraison"
                           <?= ($oldMode ?? '') === 'livraison' ? 'checked' : '' ?>
                           onchange="document.getElementById('delivery-block').classList.toggle('hidden', this.value !== 'livraison')">
                    <span class="radio-emoji">🛵</span>
                    <span><strong>Livraison</strong><br><small class="muted">+ <?= money(FRAIS_LIVRAISON) ?> (gratuit dès <?= money(SEUIL_LIVRAISON_GRATUITE) ?>)</small></span>
                </label>
            </div>

            <!-- Bloc livraison -->
            <div id="delivery-block" class="hidden">
                <h3>Adresse de livraison</h3>
                <?php if ($addresses): ?>
                    <div class="form-group">
                        <label>Adresse enregistrée</label>
                        <select name="delivery_id" class="addr-select">
                            <option value="">— Saisir une nouvelle adresse —</option>
                            <?php foreach ($addresses as $a): ?>
                                <option value="<?= (int)$a['id'] ?>"
                                    <?= ($defaultAddr && $a['id'] === $defaultAddr['id']) ? 'selected' : '' ?>>
                                    <?= e($a['label'] ?: 'Adresse') ?> — <?= e($a['rue'] . ', ' . $a['ville']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <p class="or-sep">— ou nouvelle adresse —</p>
                <?php endif; ?>
                <div class="form-row">
                    <div class="form-group">
                        <label for="label">Libellé <span class="muted">(ex: Maison)</span></label>
                        <input type="text" id="label" name="label" value="<?= e($oldAddr['label'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="code_postal">Code postal</label>
                        <input type="text" id="code_postal" name="code_postal" value="<?= e($oldAddr['code_postal'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="rue">Rue / N°</label>
                    <input type="text" id="rue" name="rue" value="<?= e($oldAddr['rue'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="ville">Ville</label>
                    <input type="text" id="ville" name="ville" value="<?= e($oldAddr['ville'] ?? '') ?>">
                </div>
            </div>

            <h3>Notes pour la cuisine <span class="muted">(facultatif)</span></h3>
            <div class="form-group">
                <textarea name="notes" rows="3" placeholder="Ex: sans oignons, allergies..."><?= e($oldNotes ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-block">✓ Confirmer la commande</button>
        </form>
    </div>

    <aside class="card cart-summary">
        <h3>Votre commande</h3>
        <?php foreach ($detail['items'] as $it): ?>
            <div class="summary-row"><span><?= (int)$it['qty'] ?> × <?= e($it['nom']) ?></span><span><?= money($it['ligne']) ?></span></div>
        <?php endforeach; ?>
        <hr class="sep">
        <div class="summary-row"><span>Sous-total</span><span><?= money($detail['sous_total']) ?></span></div>
        <div class="summary-row"><span>Frais de livraison</span><span id="frais-preview">—</span></div>
        <div class="summary-row total"><span>Total TTC</span><span id="total-preview"><?= money($detail['sous_total']) ?></span></div>
    </aside>
</div>

<script>
// Prévisualisation dynamique des frais de livraison
(function () {
    const sousTotal = <?= (float)$detail['sous_total'] ?>;
    const frais = <?= (float)FRAIS_LIVRAISON ?>;
    const seuil = <?= (float)SEUIL_LIVRAISON_GRATUITE ?>;
    const fraisEl = document.getElementById('frais-preview');
    const totalEl = document.getElementById('total-preview');
    const radios = document.querySelectorAll('input[name="mode_retrait"]');
    const block = document.getElementById('delivery-block');
    function fmt(n) { return n.toFixed(2).replace('.', ',') + ' €'; }
    function update() {
        const mode = document.querySelector('input[name="mode_retrait"]:checked')?.value;
        block.classList.toggle('hidden', mode !== 'livraison');
        let f = 0;
        if (mode === 'livraison') f = sousTotal >= seuil ? 0 : frais;
        fraisEl.textContent = f > 0 ? fmt(f) : 'Gratuit';
        totalEl.textContent = fmt(sousTotal + f);
    }
    radios.forEach(r => r.addEventListener('change', update));
    update();
})();
</script>

<?php require_once 'include/footer.php'; ?>
