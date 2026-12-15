<h1>Gestion des utilisateurs</h1>

<div class="table-wrapper">
    <table>
        <tr>
            <th>Nom</th>
            <th>E-mail</th>
            <th>Rôle</th>
            <th>Adresse vérifiée</th>
        </tr>
        <?php foreach ($utilisateurs as $user): ?>
            <tr>
                <td><?= e($user['name']) ?></td>
                <td><?= e($user['email']) ?></td>
                <td>
                    <form method="post" action="/admin/utilisateurs/<?= (int) $user['id'] ?>/role">
                        <?= champCsrf() ?>
                        <select name="role" aria-label="Rôle de <?= e($user['name']) ?>">
                            <?php foreach (['utilisateur', 'gestionnaire', 'administrateur'] as $role): ?>
                                <option value="<?= e($role) ?>" <?= $user['role'] === $role ? 'selected' : '' ?>><?= e($role) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ((int) $user['id'] === (int) $_SESSION['user']['id']): ?>
                            <button type="submit" disabled>Vous-même</button>
                        <?php else: ?>
                            <button type="submit">Modifier</button>
                        <?php endif; ?>
                    </form>
                </td>
                <td><?= $user['email_verified_at'] ? e($user['email_verified_at']) : 'Non vérifiée' ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>
