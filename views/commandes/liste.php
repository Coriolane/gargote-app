<h1>Commandes</h1>

<?php if (in_array($utilisateur['role'], ['utilisateur', 'gestionnaire'], true)): ?>
    <p><a href="/commandes/nouveau">+ Nouvelle commande</a></p>
<?php endif; ?>

<?php if (!$commandes): ?>
    <p class="vide">Aucune commande pour l'instant.</p>
<?php else: ?>
    <table>
        <tr>
            <th>N°</th>
            <th>Client</th>
            <?php if ($utilisateur['role'] !== 'utilisateur'): ?>
                <th>Saisie par</th>
            <?php endif; ?>
            <th>Statut</th>
            <th>Total (Ar)</th>
            <th>Date</th>
        </tr>
        <?php foreach ($commandes as $commande): ?>
            <tr>
                <td><a href="/commandes/<?= (int) $commande['id'] ?>"><?= (int) $commande['id'] ?></a></td>
                <td><?= e($commande['customer_name']) ?></td>
                <?php if ($utilisateur['role'] !== 'utilisateur'): ?>
                    <td><?= e($commande['user_name']) ?></td>
                <?php endif; ?>
                <td><?= e(statutCommandeFrancais($commande['status'])) ?></td>
                <td><?= number_format((int) $commande['total'], 0, ',', ' ') ?></td>
                <td><?= e($commande['created_at']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
