<h1>Réinitialiser le mot de passe</h1>

<?php if (!$valide): ?>
    <p class="erreur" role="alert">Ce lien est expiré, invalide ou déjà utilisé.</p>
    <a href="/mot-de-passe-oublie">Faire une nouvelle demande</a>
<?php else: ?>
    <form method="post" action="/reinitialiser/<?= e($jeton) ?>">
        <?= champCsrf() ?>
        <p>
            <label for="password">Nouveau mot de passe *</label><br>
            <input type="password" id="password" name="password" minlength="8" required>
            <?php if (isset($erreurs['password'])): ?>
                <br><span class="erreur"><?= e($erreurs['password']) ?></span>
            <?php endif; ?>
        </p>
        <p>
            <label for="password_confirm">Confirmer le mot de passe *</label><br>
            <input type="password" id="password_confirm" name="password_confirm" minlength="8" required>
            <?php if (isset($erreurs['password_confirm'])): ?>
                <br><span class="erreur"><?= e($erreurs['password_confirm']) ?></span>
            <?php endif; ?>
        </p>
        <button type="submit">Changer le mot de passe</button>
    </form>
<?php endif; ?>
