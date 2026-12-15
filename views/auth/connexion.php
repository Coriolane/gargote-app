<h1>Connexion</h1>

<?php if ($erreur): ?>
    <p class="erreur" role="alert"><strong>!</strong> <?= e($erreur) ?></p>
<?php endif; ?>

<form method="post" action="/connexion">
    <?= champCsrf() ?>
    <p>
        <label for="email">E-mail</label><br>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required>
    </p>
    <p>
        <label for="password">Mot de passe</label><br>
        <input type="password" id="password" name="password" required>
    </p>
    <button type="submit">Se connecter</button>
    <a href="/mot-de-passe-oublie">Mot de passe oublié</a>
    <a href="/inscription">Créer un compte</a>
</form>