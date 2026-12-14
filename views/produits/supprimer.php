<h1>Déplacer le produit dans la corbeille</h1>
<p>Voulez-vous déplacer <strong><?= e($produit['name']) ?></strong> dans la corbeille ?</p>
<form method="post" action="/produits/<?= (int) $produit['id'] ?>/supprimer">
    <?= champCsrf() ?>
    <button type="submit" class="danger">Oui, déplacer dans la corbeille</button>
    <a href="/produits/<?= (int) $produit['id'] ?>">Annuler</a>
</form>
