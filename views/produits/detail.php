<p><a href="/produits">&larr; Retour à la liste</a></p>

<h1><?= e($produit['name']) ?></h1>
<p>Catégorie : <?= e($produit['category_name']) ?></p>
<p>Prix : <?= number_format((int) $produit['price'], 0, ',', ' ') ?> Ar</p>
<p>Stock : <?= (int) $produit['stock'] ?></p>

<?php if ($utilisateur['role'] === 'gestionnaire'): ?>
    <p><a href="/produits/<?= (int) $produit['id'] ?>/modifier">Modifier</a></p>
<?php endif; ?>
