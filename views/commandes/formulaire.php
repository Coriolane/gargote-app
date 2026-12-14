<h1><?= e($titreForm) ?></h1>
<?php $modifiable = $modifiableClient ?? true; ?>

<form method="post" action="<?= e($action) ?>">
    <?= champCsrf() ?>
    <?php if ($action === '/commandes'): ?>
        <?= champSoumission($submissionKey ?? null) ?>
    <?php endif; ?>
    <?php if (isset($erreurs['_soumission'])): ?>
        <p class="erreur" role="alert"><?= e($erreurs['_soumission']) ?></p>
    <?php endif; ?>
    <p>
        <label for="customer_id">Client *</label><br>
        <select id="customer_id" name="customer_id" required<?php if (!$modifiable): ?> disabled<?php endif; ?>>
            <option value="">Choisir un client</option>
            <?php foreach ($clients as $client): ?>
                <option value="<?= (int) $client['id'] ?>"<?php if ((int) $commande['customer_id'] === (int) $client['id']): ?> selected<?php endif; ?>>
                    <?= e($client['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($erreurs['customer_id'])): ?>
            <br><span class="erreur"><?= e($erreurs['customer_id']) ?></span>
        <?php endif; ?>
    </p>

    <h2>Lignes de commande</h2>
    <?php if (isset($erreurs['lignes'])): ?>
        <p class="erreur"><?= e($erreurs['lignes']) ?></p>
    <?php endif; ?>

    <div id="lignes">
        <?php foreach ($lignes as $ligne): ?>
            <p class="ligne">
                <select name="product_id[]" required>
                    <option value="">Choisir un produit</option>
                    <?php foreach ($produits as $produit): ?>
                        <option value="<?= (int) $produit['id'] ?>"<?php if ((int) $ligne['product_id'] === (int) $produit['id']): ?> selected<?php endif; ?>>
                            <?= e($produit['name']) ?> -
                            <?= number_format((int) $produit['price'], 0, ',', ' ') ?> Ar
                            (stock <?= (int) $produit['stock'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="number" name="quantity[]" value="<?= (int) $ligne['quantity'] ?>" min="1" required aria-label="Quantite">
            </p>
        <?php endforeach; ?>
    </div>

    <p><button type="button" id="ajouter-ligne">Ajouter une ligne</button></p>
    <button type="submit">Enregistrer</button>
    <a href="/commandes">Annuler</a>
</form>

<template id="ligne-modele">
    <p class="ligne">
        <select name="product_id[]" required>
            <option value="">Choisir un produit</option>
            <?php foreach ($produits as $produit): ?>
                <option value="<?= (int) $produit['id'] ?>">
                    <?= e($produit['name']) ?> -
                    <?= number_format((int) $produit['price'], 0, ',', ' ') ?> Ar
                    (stock <?= (int) $produit['stock'] ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <input type="number" name="quantity[]" value="1" min="1" required aria-label="Quantite">
    </p>
</template>

<script>
document.getElementById('ajouter-ligne').addEventListener('click', function () {
    var modele = document.getElementById('ligne-modele');
    document.getElementById('lignes').appendChild(modele.content.cloneNode(true));
});
</script>
