<p><a href="/produits">&larr; Retour à la liste</a></p>

<h1><?= e($produit['name']) ?></h1>
<p>Catégorie : <?= e($produit['category_name']) ?></p>
<p>Prix : <?= number_format((int) $produit['price'], 0, ',', ' ') ?> Ar</p>
<p>Stock : <?= (int) $produit['stock'] ?></p>

<?php if (in_array($utilisateur['role'], ['gestionnaire', 'administrateur'], true)): ?>
    <p><a href="/produits/<?= (int) $produit['id'] ?>/modifier">Modifier</a></p>
    <p><a href="/produits/<?= (int) $produit['id'] ?>/supprimer" style="color:#b00020;">Déplacer dans la corbeille</a></p>
<?php endif; ?>
