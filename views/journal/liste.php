<h1>Journal des actions sensibles</h1>

<form method="get" action="/journal">
    <p>
        <label for="action">Action</label><br>
        <select id="action" name="action">
            <option value="">Toutes les actions</option>
            <?php foreach ($actionsDisponibles as $actionDisponible): ?>
                <option value="<?= e($actionDisponible) ?>" <?= $action === $actionDisponible ? 'selected' : '' ?>>
                    <?= e($actionDisponible) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>
    <p>
        <label for="utilisateur">Utilisateur</label><br>
        <input type="text" id="utilisateur" name="utilisateur" value="<?= e($utilisateur) ?>">
    </p>
    <p>
        <label for="date">Date</label><br>
        <input type="date" id="date" name="date" value="<?= e($date) ?>">
    </p>
    <button type="submit">Filtrer</button>
</form>

<p><?= (int) $total ?> action(s) trouvée(s).</p>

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

<?php if ($nbPages > 1): ?>
    <nav class="pagination" aria-label="Pagination du journal">
        <?php for ($i = 1; $i <= $nbPages; $i++): ?>
            <?php if ($i === $page): ?>
                <strong><?= $i ?></strong>
            <?php else: ?>
                <a href="/journal?action=<?= urlencode($action) ?>&utilisateur=<?= urlencode($utilisateur) ?>&date=<?= urlencode($date) ?>&page=<?= $i ?>"><?= $i ?></a>
            <?php endif; ?>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
