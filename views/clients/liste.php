<h1>Clients</h1>
<?php if (in_array($utilisateur['role'], ['utilisateur', 'gestionnaire'], true)): ?>
    <p><a href="/clients/nouveau">+ Nouveau client</a></p>
<?php endif; ?>
<?php if ($total === 0): ?>
    <p class="vide">Aucun client pour l'instant.</p>
<?php else: ?>
    <table>
        <tr>
            <th>Nom</th>
            <th>Téléphone</th>
            <th>E-mail</th>
        </tr>
        <?php foreach ($clients as $c): ?>
            <tr>
                <td><a href="/clients/<?= (int) $c['id'] ?>"><?= e($c['name']) ?></a></td>
                <td><?= e($c['phone']) ?></td>
                <td><?= e($c['email']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <p class="pagination">
        <?php if ($page > 1): ?>
            <a href="/clients?page=<?= $page - 1 ?>">Précédent</a>
        <?php endif; ?>
        <span>Page <?= $page ?> sur <?= $nbPages ?></span>
        <?php if ($page < $nbPages): ?>
            <a href="/clients?page=<?= $page + 1 ?>">Suivant</a>
        <?php endif; ?>
    </p>
<?php endif; ?>