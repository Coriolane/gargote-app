<p><a href="/commandes">&larr; Retour à la liste</a></p>

<h1>Commande #<?= (int) $commande['id'] ?></h1>
<p>Client : <?= e($commande['customer_name']) ?></p>
<p>Saisie par : <?= e($commande['user_name']) ?></p>
<p>Statut : <?= e(statutCommandeFrancais($commande['status'])) ?></p>

<?php
$total = 0;
foreach ($lignes as $ligne) {
    $total += (int) $ligne['quantity'] * (int) $ligne['unit_price'];
}
?>

<h2>Lignes</h2>
<?php if (!$lignes): ?>
    <p class="vide">Cette commande ne contient aucune ligne.</p>
<?php else: ?>
    <table>
        <tr>
            <th>Produit</th>
            <th>Quantité</th>
            <th>Prix unitaire (Ar)</th>
            <th>Sous-total (Ar)</th>
        </tr>
        <?php foreach ($lignes as $ligne): ?>
            <tr>
                <td><?= e($ligne['product_name']) ?></td>
                <td><?= (int) $ligne['quantity'] ?></td>
                <td><?= number_format((int) $ligne['unit_price'], 0, ',', ' ') ?></td>
                <td><?= number_format((int) $ligne['quantity'] * (int) $ligne['unit_price'], 0, ',', ' ') ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<p><strong>Total : <?= number_format($total, 0, ',', ' ') ?> Ar</strong></p>

<?php if (peutModifierCommande($commande) && !in_array($commande['status'], ['delivered', 'cancelled'], true)): ?>
    <p><a href="/commandes/<?= (int) $commande['id'] ?>/modifier">Modifier les lignes</a></p>
<?php endif; ?>

<?php if ($utilisateur['role'] === 'gestionnaire' && $commande['status'] !== 'cancelled'): ?>
    <form method="post" action="/commandes/<?= (int) $commande['id'] ?>/annuler" style="display:inline;">
        <?= champCsrf() ?>
        <button type="submit" class="danger" onclick="return confirm('Annuler cette commande ?');">Annuler la commande</button>
    </form>
<?php endif; ?>

<?php if (in_array($utilisateur['role'], ['gestionnaire', 'administrateur'], true)): ?>
    <form method="post" action="/commandes/<?= (int) $commande['id'] ?>/supprimer" style="display:inline;">
        <?= champCsrf() ?>
        <button type="submit" class="danger" onclick="return confirm('Déplacer cette commande dans la corbeille ?');">Déplacer dans la corbeille</button>
    </form>
<?php endif; ?>
