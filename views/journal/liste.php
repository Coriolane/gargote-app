<h1>Journal des actions sensibles</h1>

<?php if (!$actions): ?>
    <p class="vide">Aucune action enregistrée pour l'instant.</p>
<?php else: ?>
    <div class="table-wrapper">
        <table>
            <tr>
                <th>Date</th>
                <th>Utilisateur</th>
                <th>Action</th>
                <th>Entité</th>
                <th>Identifiant</th>
                <th>Détails</th>
            </tr>
            <?php foreach ($actions as $action): ?>
                <tr>
                    <td><?= e($action['created_at']) ?></td>
                    <td><?= e($action['user_name'] ?: 'Système') ?></td>
                    <td><?= e($action['action']) ?></td>
                    <td><?= e($action['entity']) ?></td>
                    <td><?= $action['entity_id'] !== null ? (int) $action['entity_id'] : '-' ?></td>
                    <td><?= e($action['details']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
<?php endif; ?>
