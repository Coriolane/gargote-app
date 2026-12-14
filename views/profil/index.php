<h1>Mon profil</h1>

<p>Rôle : <strong><?= e($profil['role']) ?></strong></p>

<form method="post" action="/profil">
    <?= champCsrf() ?>
    <p>
        <label for="name">Nom *</label><br>
        <input type="text" id="name" name="name" value="<?= e($profil['name']) ?>" required maxlength="100">
        <?php if (isset($erreurs['name'])): ?>
            <br><span class="erreur"><?= e($erreurs['name']) ?></span>
        <?php endif; ?>
    </p>
    <p>
        <label for="email">E-mail *</label><br>
        <input type="email" id="email" name="email" value="<?= e($profil['email']) ?>" required>
        <?php if (isset($erreurs['email'])): ?>
            <br><span class="erreur"><?= e($erreurs['email']) ?></span>
        <?php endif; ?>
    </p>
    <button type="submit">Enregistrer</button>
    <a href="/preferences"><?= e(t('preferences.title')) ?></a>
    <a href="/profil/mot-de-passe">Changer mon mot de passe</a>
</form>
