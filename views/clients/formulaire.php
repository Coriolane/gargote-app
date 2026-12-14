<h1><?= e($titreForm) ?></h1>

<form method="post" action="<?= e($action) ?>">
    <?= champCsrf() ?>
    <?php if ($action === '/clients'): ?>
        <?= champSoumission($submissionKey ?? null) ?>
    <?php endif; ?>
    <?php if (isset($erreurs['_soumission'])): ?>
        <p class="erreur" role="alert"><?= e($erreurs['_soumission']) ?></p>
    <?php endif; ?>
    <p>
        <label for="name">Nom *</label><br>
        <input type="text" id="name" name="name" value="<?= e($client['name']) ?>" required maxlength="100">
        <?php if (isset($erreurs['name'])): ?>
            <br><span class="erreur"><?= e($erreurs['name']) ?></span>
        <?php endif; ?>
    </p>
    <p>
        <label for="phone">Téléphone</label><br>
        <input type="text" id="phone" name="phone" value="<?= e($client['phone']) ?>">
        <?php if (isset($erreurs['phone'])): ?>
            <br><span class="erreur"><?= e($erreurs['phone']) ?></span>
        <?php endif; ?>
    </p>
    <p>
        <label for="email">E-mail</label><br>
        <input type="email" id="email" name="email" value="<?= e($client['email']) ?>">
        <?php if (isset($erreurs['email'])): ?>
            <br><span class="erreur"><?= e($erreurs['email']) ?></span>
        <?php endif; ?>
    </p>
    <button type="submit">Enregistrer</button>
    <a href="/clients">Annuler</a>
</form>