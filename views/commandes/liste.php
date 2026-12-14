<h1><?= e(t('nav.orders')) ?></h1>

<form method="get" action="/commandes" id="filtre-commandes">
    <label for="q-commandes"><?= e(t('list.search')) ?></label>
    <input type="search" id="q-commandes" name="q" value="<?= e($recherche) ?>">
    <label for="statut-commandes">Statut</label>
    <select id="statut-commandes" name="statut">
        <option value="">Tous les statuts</option>
        <?php foreach (['draft' => 'Brouillon', 'validated' => 'Validée', 'delivered' => 'Livrée', 'cancelled' => 'Annulée'] as $valeur => $label): ?>
            <option value="<?= e($valeur) ?>" <?php if ($statut === $valeur): ?>selected<?php endif; ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <label for="date-commandes">Date</label>
    <input type="date" id="date-commandes" name="date" value="<?= e($date) ?>">
    <label>
        <input type="checkbox" name="retard" value="1" <?= $retard ? 'checked' : '' ?>>
        Commandes en retard
    </label>
    <button type="submit"><?= e(t('list.filter')) ?></button>
</form>

<?php if (in_array($utilisateur['role'], ['utilisateur', 'gestionnaire'], true)): ?>
    <p><a href="/commandes/nouveau"><?= e(t('list.addOrder')) ?></a></p>
<?php endif; ?>

<?php if (!$commandes): ?>
    <p class="vide"><?= e(t('list.emptyOrders')) ?> <?= e(t('list.emptyHint')) ?></p>
<?php else: ?>
    <div class="table-wrapper">
    <table>
        <tr>
            <?php
            $colonnes = [
                'id' => t('list.number'),
                'customer' => t('nav.clients'),
                'status' => t('list.status'),
                'total' => t('list.total'),
                'created_at' => t('list.date'),
            ];
            foreach ($colonnes as $cle => $label):
                $dirLien = $sort === $cle && $direction === 'asc' ? 'desc' : 'asc';
                $paramsLien = http_build_query([
                    'q' => $recherche,
                    'statut' => $statut,
                    'date' => $date,
                    'retard' => $retard ? 1 : null,
                    'sort' => $cle,
                    'dir' => $dirLien,
                ]);
            ?>
                <th><a href="/commandes?<?= e($paramsLien) ?>"><?= e($label) ?></a></th>
            <?php endforeach; ?>
            <?php if ($utilisateur['role'] !== 'utilisateur'): ?>
                <th>Saisie par</th>
            <?php endif; ?>
        </tr>
        <?php foreach ($commandes as $commande): ?>
            <tr>
                <td><a href="/commandes/<?= (int) $commande['id'] ?>"><?= (int) $commande['id'] ?></a></td>
                <td><?= e($commande['customer_name']) ?></td>
                <td><?= e(statutCommandeFrancais($commande['status'])) ?></td>
                <td><?= number_format((int) $commande['total'], 0, ',', ' ') ?></td>
                <td><?= e($commande['created_at']) ?></td>
                <?php if ($utilisateur['role'] !== 'utilisateur'): ?>
                    <td><?= e($commande['user_name']) ?></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>
<?php endif; ?>

<script>
var timerCommandes;
var rechercheCommandes = document.getElementById('q-commandes');
if (rechercheCommandes) {
    rechercheCommandes.addEventListener('input', function () {
        clearTimeout(timerCommandes);
        timerCommandes = setTimeout(function () {
            document.getElementById('filtre-commandes').submit();
        }, 400);
    });
}
</script>
