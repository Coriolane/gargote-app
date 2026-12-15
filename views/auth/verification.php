<h1><?= e($titre) ?></h1>
<p><?= e($message) ?></p>

<form method="post" action="/verifier-email/renvoyer">
    <?= champCsrf() ?>
    <p>
        <label for="email">Adresse e-mail</label><br>
        <input type="email" id="email" name="email" required>
    </p>
    <button type="submit">Renvoyer le lien</button>
</form>

<p><a href="/connexion">Retour à la connexion</a></p>
