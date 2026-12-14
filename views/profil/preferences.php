<h1><?= e(t('preferences.title')) ?></h1>

<form method="post" action="/preferences">
    <?= champCsrf() ?>
    <p>
        <label for="language"><?= e(t('preferences.language')) ?></label><br>
        <select id="language" name="language" required>
            <option value="fr" <?= $preferences['language'] === 'fr' ? 'selected' : '' ?>>Français</option>
            <option value="mg" <?= $preferences['language'] === 'mg' ? 'selected' : '' ?>>Malagasy</option>
        </select>
        <?php if (isset($erreurs['language'])): ?>
            <br><span class="erreur"><?= e($erreurs['language']) ?></span>
        <?php endif; ?>
    </p>
    <p>
        <label>
            <input type="checkbox" name="notifications_enabled" value="1" <?= (int) $preferences['notifications_enabled'] === 1 ? 'checked' : '' ?>>
            <?= e(t('preferences.notifications')) ?>
        </label>
    </p>
    <button type="submit"><?= e(t('preferences.save')) ?></button>
    <a href="/profil"><?= e(t('nav.profile')) ?></a>
</form>
