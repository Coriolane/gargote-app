<h1>Changer mon mot de passe</h1>

<form method="post" action="/profil/mot-de-passe">
    <?= champCsrf() ?>
    <p>
        <label for="old_password">Ancien mot de passe *</label><br>
        <input type="password" id="old_password" name="old_password" required>
        <?php if (isset($erreurs['old_password'])): ?>
            <br><span class="erreur"><?= e($erreurs['old_password']) ?></span>
        <?php endif; ?>
    </p>
    <p>
        <label for="password">Nouveau mot de passe *</label><br>
        <input type="password" id="password" name="password" required minlength="8">
        <?php if (isset($erreurs['password'])): ?>
            <br><span class="erreur"><?= e($erreurs['password']) ?></span>
        <?php endif; ?>
    </p>
    <p>
        <label for="password_confirm">Confirmer le nouveau mot de passe *</label><br>
        <input type="password" id="password_confirm" name="password_confirm" required minlength="8">
        <?php if (isset($erreurs['password_confirm'])): ?>
            <br><span class="erreur"><?= e($erreurs['password_confirm']) ?></span>
        <?php endif; ?>
    </p>
    <button type="submit">Modifier le mot de passe</button>
    <a href="/profil">Retour au profil</a>
</form>
