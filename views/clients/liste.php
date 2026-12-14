<h1>Clients</h1>

<form method="get" action="/clients" id="filtre-clients">
    <label for="q-clients">Rechercher</label>
    <input type="search" id="q-clients" name="q" value="<?= e($recherche) ?>">
    <button type="submit">Filtrer</button>
</form>

<?php if (in_array($utilisateur['role'], ['utilisateur', 'gestionnaire'], true)): ?>
    <p><a href="/clients/nouveau">+ Nouveau client</a></p>
<?php endif; ?>
<?php if ($total === 0): ?>
    <p class="vide">Aucun client ne correspond aux critères. Modifiez la recherche ou effacez les filtres.</p>
<?php else: ?>
    <div class="table-wrapper">
    <table>
        <tr>
            <?php foreach (['name' => 'Nom', 'phone' => 'Téléphone', 'email' => 'E-mail'] as $cle => $label):
                $dirLien = $sort === $cle && $direction === 'asc' ? 'desc' : 'asc';
            ?>
                <th><a href="/clients?<?= e(http_build_query(['q' => $recherche, 'sort' => $cle, 'dir' => $dirLien])) ?>"><?= e($label) ?></a></th>
            <?php endforeach; ?>
        </tr>
        <?php foreach ($clients as $c): ?>
            <tr>
                <td><a href="/clients/<?= (int) $c['id'] ?>"><?= e($c['name']) ?></a></td>
                <td><?= e($c['phone']) ?></td>
                <td><?= e($c['email']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    </div>

    <p class="pagination">
        <?php if ($page > 1): ?>
            <a href="/clients?<?= e(http_build_query(['page' => $page - 1, 'q' => $recherche, 'sort' => $sort, 'dir' => $direction])) ?>">Précédent</a>
        <?php endif; ?>
        <span>Page <?= $page ?> sur <?= $nbPages ?></span>
        <?php if ($page < $nbPages): ?>
            <a href="/clients?<?= e(http_build_query(['page' => $page + 1, 'q' => $recherche, 'sort' => $sort, 'dir' => $direction])) ?>">Suivant</a>
        <?php endif; ?>
    </p>
<?php endif; ?>

<script>
var timerClients;
var rechercheClients = document.getElementById('q-clients');
if (rechercheClients) {
    rechercheClients.addEventListener('input', function () {
        clearTimeout(timerClients);
        timerClients = setTimeout(function () {
            document.getElementById('filtre-clients').submit();
        }, 400);
    });
}
</script>
