<h1><?= e($titreForm) ?></h1>

<form method="post" action="<?= e($action) ?>">
    <?= champCsrf() ?>
    <?php if ($action === '/produits'): ?>
        <?= champSoumission($submissionKey ?? null) ?>
    <?php endif; ?>
    <?php if (isset($erreurs['_soumission'])): ?>
        <p class="erreur" role="alert"><?= e($erreurs['_soumission']) ?></p>
    <?php endif; ?>
    <p>
        <label for="name">Nom *</label><br>
        <input type="text" id="name" name="name" value="<?= e($produit['name']) ?>" required maxlength="100">
        <?php if (isset($erreurs['name'])): ?>
            <br><span class="erreur"><?= e($erreurs['name']) ?></span>
        <?php endif; ?>
    </p>
    <p>
        <label for="price">Prix (Ar) *</label><br>
        <input type="number" id="price" name="price" value="<?= e((string) $produit['price']) ?>" required min="0" step="1">
        <?php if (isset($erreurs['price'])): ?>
            <br><span class="erreur"><?= e($erreurs['price']) ?></span>
        <?php endif; ?>
    </p>
    <p>
        <label for="stock">Stock *</label><br>
        <input type="number" id="stock" name="stock" value="<?= e((string) $produit['stock']) ?>" required min="0" step="1">
        <?php if (isset($erreurs['stock'])): ?>
            <br><span class="erreur"><?= e($erreurs['stock']) ?></span>
        <?php endif; ?>
    </p>
    <p>
        <label for="category_id">Catégorie *</label><br>
        <select id="category_id" name="category_id" required>
            <option value="">Choisir une catégorie</option>
            <?php foreach ($categories as $categorie): ?>
                <option value="<?= (int) $categorie['id'] ?>" <?= (int) $produit['category_id'] === (int) $categorie['id'] ? 'selected' : '' ?>>
                    <?= e($categorie['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($erreurs['category_id'])): ?>
            <br><span class="erreur"><?= e($erreurs['category_id']) ?></span>
        <?php endif; ?>
    </p>
    <button type="submit">Enregistrer</button>
    <a href="/produits">Annuler</a>
</form>
