<h1>Mot de passe oublié</h1>

<?php if (!empty($message)): ?>
    <p class="succes" role="status"><?= e($message) ?></p>
<?php endif; ?>

<form method="post" action="/mot-de-passe-oublie">
    <?= champCsrf() ?>
    <p>
        <label for="email">Adresse e-mail</label><br>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required>
    </p>
    <button type="submit">Préparer le lien</button>
    <a href="/connexion">Retour à la connexion</a>
</form>
