<h1><?= e(t('nav.clients')) ?></h1>

<form method="get" action="/clients" id="filtre-clients">
    <label for="q-clients"><?= e(t('list.search')) ?></label>
    <input type="search" id="q-clients" name="q" value="<?= e($recherche) ?>">
    <button type="submit"><?= e(t('list.filter')) ?></button>
</form>

<?php if (in_array($utilisateur['role'], ['utilisateur', 'gestionnaire'], true)): ?>
    <p><a href="/clients/nouveau"><?= e(t('list.addClient')) ?></a></p>
<?php endif; ?>
<?php if ($total === 0): ?>
    <p class="vide"><?= e(t('list.emptyClients')) ?> <?= e(t('list.emptyHint')) ?></p>
<?php else: ?>
    <div class="table-wrapper">
    <table>
        <tr>
            <?php foreach (['name' => t('list.name'), 'phone' => t('list.phone'), 'email' => t('list.email')] as $cle => $label):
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
