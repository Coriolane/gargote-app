<h1>Produits</h1>
<?php if ($utilisateur['role'] === 'gestionnaire'): ?>
    <p><a href="/produits/nouveau">+ Nouveau produit</a></p>
<?php endif; ?>

<?php if (!$produits): ?>
    <p class="vide">Aucun produit pour l'instant.</p>
<?php else: ?>
    <table>
        <tr>
            <th>Nom</th>
            <th>Catégorie</th>
            <th>Prix (Ar)</th>
            <th>Stock</th>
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
<?php endif; ?>
