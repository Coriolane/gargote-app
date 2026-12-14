<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre) ?> - Gargote</title>
    <style>
        body { font-family: sans-serif; margin: 0; background: #faf7f2; color: #222; }
        nav { background: #7a3e1d; padding: 12px 24px; }
        nav a { color: #fff; text-decoration: none; margin-right: 16px; }
        main { max-width: 800px; margin: 24px auto; padding: 0 16px; }
        table { width: 100%; border-collapse: collapse; background: #fff; }
        th, td { padding: 8px; border-bottom: 1px solid #ddd; text-align: left; }
        .pagination a, .pagination span { margin-right: 8px; }
        .vide { padding: 24px; background: #fff; text-align: center; color: #666; }
    .erreur { color: #b00020; font-size: 0.9em; }
.succes { background: #e6f4ea; color: #1e6b34; padding: 10px; margin-bottom: 16px; }
.danger { background: #b00020; color: #fff; border: 0; padding: 8px 12px; cursor: pointer; }
input[type=text] { padding: 6px; width: 300px; max-width: 100%; }
 input[type=password] { padding: 6px; width: 300px; max-width: 100%; } 
input[type=number], select { padding: 6px; width: 300px; max-width: 100%; }
 button { padding: 10px 14px; min-height: 44px; cursor: pointer; }
 </style>
</head>
<body>
    <nav>
    <?php if ($utilisateur): ?>
        <?php if (in_array($utilisateur['role'], ['gestionnaire', 'administrateur'], true)): ?>
            <a href="/tableau-de-bord">Tableau de bord</a>
        <?php endif; ?>
        <a href="/clients">Clients</a>
        <a href="/produits">Produits</a>
        <a href="/commandes">Commandes</a>
        <?php if ($utilisateur['role'] === 'administrateur'): ?>
            <a href="/corbeille">Corbeille</a>
        <?php endif; ?>
        <span style="color:#fff; margin-right:16px;">
            <a href="/profil"><?= e($utilisateur['name']) ?> (<?= e($utilisateur['role']) ?>)</a>
        </span>
        <form method="post" action="/deconnexion" style="display:inline;">
            <?= champCsrf() ?>
            <button type="submit">Déconnexion</button>
        </form>
    <?php else: ?>
        <a href="/connexion">Connexion</a>
        <a href="/inscription">Inscription</a>
    <?php endif; ?>
</nav>
    <main>
        <?php if (!empty($flash)): ?>
    <p class="succes"><?= e($flash) ?></p>
<?php endif; ?>
        <?= $contenu ?>
    </main>
 <script>
document.querySelectorAll('form').forEach(function (f) {
    f.addEventListener('submit', function () {
        var b = f.querySelector('button[type=submit]');
        if (b) { b.disabled = true; b.textContent = 'Envoi en cours…'; }
    });
});
</script>
</body>
</html>