<h1>Produits</h1>

<form method="get" action="/produits" id="filtre-produits">
    <label for="q-produits">Rechercher</label>
    <input type="search" id="q-produits" name="q" value="<?= e($recherche) ?>">
    <label for="categorie-produits">Categorie</label>
    <select id="categorie-produits" name="categorie">
        <option value="0">Toutes les categories</option>
        <?php foreach ($categories as $categorieData): ?>
            <option value="<?= (int) $categorieData['id'] ?>" <?php if ($categorie === (int) $categorieData['id']): ?>selected<?php endif; ?>>
                <?= e($categorieData['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <label>
        <input type="checkbox" name="stock_bas" value="1" <?= $stockBas ? 'checked' : '' ?>>
        Stock bas (moins de <?= (int) $seuilStockBas ?>)
    </label>
    <button type="submit">Filtrer</button>
</form>

<?php if (in_array($utilisateur['role'], ['gestionnaire', 'administrateur'], true)): ?>
    <p><a href="/produits/nouveau">+ Nouveau produit</a></p>
<?php endif; ?>

<?php if (!$produits): ?>
    <p class="vide">Aucun produit ne correspond aux critères. Modifiez la catégorie ou la recherche.</p>
<?php else: ?>
    <div class="table-wrapper">
    <table>
        <tr>
            <?php
            $colonnes = ['name' => 'Nom', 'category' => 'Catégorie', 'price' => 'Prix (Ar)', 'stock' => 'Stock'];
            foreach ($colonnes as $cle => $label):
                $dirLien = $sort === $cle && $direction === 'asc' ? 'desc' : 'asc';
                $paramsLien = http_build_query([
                    'q' => $recherche,
                    'categorie' => $categorie ?: null,
                    'stock_bas' => $stockBas ? 1 : null,
                    'sort' => $cle,
                    'dir' => $dirLien,
                ]);
            ?>
                <th><a href="/produits?<?= e($paramsLien) ?>"><?= e($label) ?></a></th>
            <?php endforeach; ?>
        </tr>
        <?php foreach ($produits as $produit): ?>
            <tr>
                <td><a href="/produits/<?= (int) $produit['id'] ?>"><?= e($produit['name']) ?></a></td>
                <td><?= e($produit['category_name']) ?></td>
                <td><?= number_format((int) $produit['price'], 0, ',', ' ') ?></td>
                <td><?= (int) $produit['stock'] ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
<?php endif; ?>

<script>
var timerProduits;
var rechercheProduits = document.getElementById('q-produits');
if (rechercheProduits) {
    rechercheProduits.addEventListener('input', function () {
        clearTimeout(timerProduits);
        timerProduits = setTimeout(function () {
            document.getElementById('filtre-produits').submit();
        }, 400);
    });
}
</script>
