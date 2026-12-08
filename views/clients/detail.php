<p><a href="/clients">&larr; Retour à la liste</a></p>

<h1><?= e($client['name']) ?></h1>
<p>Téléphone : <?= e($client['phone'] ?: 'non renseigné') ?></p>
<p>E-mail : <?= e($client['email'] ?: 'non renseigné') ?></p>
<p>Client depuis le <?= e($client['created_at']) ?></p>

<p>
    <?php if (in_array($utilisateur['role'], ['utilisateur', 'gestionnaire'], true)): ?>
        <a href="/clients/<?= (int) $client['id'] ?>/modifier">Modifier</a>
    <?php endif; ?>
    <?php if ($utilisateur['role'] === 'gestionnaire'): ?>
        | <a href="/clients/<?= (int) $client['id'] ?>/supprimer">Supprimer</a>
    <?php endif; ?>
</p>

<h2>Commandes</h2>

<?php if (!$commandes): ?>
    <p class="vide">Ce client n'a pas encore de commande.</p>
<?php else: ?>
    <table>
        <tr>
            <th>N°</th>
            <th>Date</th>
            <th>Statut</th>
            <th>Total (Ar)</th>
        </tr>
        <?php foreach ($commandes as $o): ?>
            <tr>
                <td><?= (int) $o['id'] ?></td>
                <td><?= e($o['created_at']) ?></td>
                <td><?= e($o['status']) ?></td>
                <td><?= number_format((int) $o['total'], 0, ',', ' ') ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>