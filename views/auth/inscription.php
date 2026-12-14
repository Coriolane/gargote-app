<h1>Inscription</h1>

<form method="post" action="/inscription">
    <?= champCsrf() ?>
    <?= champSoumission($submissionKey ?? null) ?>
    <?php if (isset($erreurs['_soumission'])): ?>
        <p class="erreur" role="alert"><?= e($erreurs['_soumission']) ?></p>
    <?php endif; ?>
    <p>
        <label for="name">Nom *</label><br>
        <input type="text" id="name" name="name" value="<?= e($valeurs['name']) ?>" required maxlength="100">
        <?php if (isset($erreurs['name'])): ?><br><span class="erreur"><?= e($erreurs['name']) ?></span><?php endif; ?>
    </p>
    <p>
        <label for="email">E-mail *</label><br>
        <input type="email" id="email" name="email" value="<?= e($valeurs['email']) ?>" required>
        <?php if (isset($erreurs['email'])): ?><br><span class="erreur"><?= e($erreurs['email']) ?></span><?php endif; ?>
    </p>
    <p>
        <label for="password">Mot de passe * (8 caractères minimum)</label><br>
        <input type="password" id="password" name="password" required>
        <?php if (isset($erreurs['password'])): ?><br><span class="erreur"><?= e($erreurs['password']) ?></span><?php endif; ?>
    </p>
    <p>
        <label for="password_confirm">Confirmer le mot de passe *</label><br>
        <input type="password" id="password_confirm" name="password_confirm" required>
        <?php if (isset($erreurs['password_confirm'])): ?><br><span class="erreur"><?= e($erreurs['password_confirm']) ?></span><?php endif; ?>
    </p>
    <button type="submit">Créer mon compte</button>
    <a href="/connexion">J'ai déjà un compte</a>
</form>