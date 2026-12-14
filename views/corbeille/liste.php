<h1>Corbeille</h1>
<p>Les éléments supprimés restent ici jusqu'à leur suppression définitive.</p>

<h2>Clients</h2>
<?php if (!$clients): ?>
    <p class="vide">Aucun client supprimé. Revenez aux clients actifs depuis le menu.</p>
<?php else: ?>
    <table>
        <tr><th>Nom</th><th>Supprimé le</th><th>Actions</th></tr>
        <?php foreach ($clients as $client): ?>
            <tr>
                <td><?= e($client['name']) ?></td>
                <td><?= e($client['deleted_at']) ?></td>
                <td>
                    <form method="post" action="/corbeille/clients/<?= (int) $client['id'] ?>/restaurer" style="display:inline;">
                        <?= champCsrf() ?><button type="submit">Restaurer</button>
                    </form>
                    <form method="post" action="/corbeille/clients/<?= (int) $client['id'] ?>/supprimer" style="display:inline;">
                        <?= champCsrf() ?><button type="submit" class="danger" onclick="return confirm('Supprimer définitivement ?');">Supprimer définitivement</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<h2>Produits</h2>
<?php if (!$produits): ?>
    <p class="vide">Aucun produit supprimé.</p>
<?php else: ?>
    <table>
        <tr><th>Nom</th><th>Supprimé le</th><th>Actions</th></tr>
        <?php foreach ($produits as $produit): ?>
            <tr>
                <td><?= e($produit['name']) ?></td>
                <td><?= e($produit['deleted_at']) ?></td>
                <td>
                    <form method="post" action="/corbeille/produits/<?= (int) $produit['id'] ?>/restaurer" style="display:inline;">
                        <?= champCsrf() ?><button type="submit">Restaurer</button>
                    </form>
                    <form method="post" action="/corbeille/produits/<?= (int) $produit['id'] ?>/supprimer" style="display:inline;">
                        <?= champCsrf() ?><button type="submit" class="danger" onclick="return confirm('Supprimer définitivement ?');">Supprimer définitivement</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<h2>Commandes</h2>
<?php if (!$commandes): ?>
    <p class="vide">Aucune commande supprimée.</p>
<?php else: ?>
    <table>
        <tr><th>N°</th><th>Supprimée le</th><th>Actions</th></tr>
        <?php foreach ($commandes as $commande): ?>
            <tr>
                <td><?= (int) $commande['id'] ?></td>
                <td><?= e($commande['deleted_at']) ?></td>
                <td>
                    <form method="post" action="/corbeille/commandes/<?= (int) $commande['id'] ?>/restaurer" style="display:inline;">
                        <?= champCsrf() ?><button type="submit">Restaurer</button>
                    </form>
                    <form method="post" action="/corbeille/commandes/<?= (int) $commande['id'] ?>/supprimer" style="display:inline;">
                        <?= champCsrf() ?><button type="submit" class="danger" onclick="return confirm('Supprimer définitivement ?');">Supprimer définitivement</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
