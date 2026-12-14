<!DOCTYPE html>
<html lang="<?= e($langue ?? 'fr') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre) ?> - Gargote</title>
    <style>
        :root {
            --principale: #7a3e1d;
            --accent: #c78b5b;
            --fond: #faf7f2;
            --texte: #222222;
            --erreur: #b00020;
            --succes: #1e6b34;
        }
        * { box-sizing: border-box; }
        body { font-family: sans-serif; margin: 0; background: var(--fond); color: var(--texte); }
        a { color: #5a2a12; }
        nav { background: var(--principale); padding: 12px 24px; }
        nav a { color: #fff; text-decoration: none; margin-right: 16px; }
        main { max-width: 1000px; margin: 24px auto; padding: 0 16px; }
        .fil-ariane { background: transparent; padding: 0; margin-bottom: 16px; color: #666; }
        .fil-ariane a { color: #5a2a12; }
        .fil-ariane span { margin: 0 6px; }
        table { width: 100%; border-collapse: collapse; background: #fff; }
        th, td { padding: 10px 8px; border-bottom: 1px solid #ddd; text-align: left; }
        .table-wrapper { overflow-x: auto; }
        .alertes { margin: 20px 0; padding: 12px 16px; background: #fff3e0; border-left: 4px solid var(--accent); }
        .pagination a, .pagination span { margin-right: 8px; }
        .vide { padding: 24px; background: #fff; text-align: center; color: #666; }
        .erreur { color: var(--erreur); font-size: 0.9em; }
        .succes { background: #e6f4ea; color: var(--succes); padding: 12px; margin-bottom: 16px; border-left: 4px solid var(--succes); }
        .danger { background: var(--erreur); color: #fff; border: 0; padding: 8px 12px; cursor: pointer; }
        input, select { padding: 10px; width: 300px; max-width: 100%; border: 1px solid #777; border-radius: 4px; }
        input[type=checkbox] { width: auto; min-height: 0; }
        button, .bouton-secondaire { padding: 10px 14px; min-height: 44px; cursor: pointer; border: 1px solid var(--principale); border-radius: 4px; }
        button { background: var(--principale); color: #fff; }
        .bouton-secondaire { background: #fff; color: var(--principale); }
        @media (max-width: 700px) {
            nav { padding: 10px 12px; }
            nav a { display: inline-block; margin: 6px 10px 6px 0; }
            main { margin: 12px auto; padding: 0 10px; }
            table { min-width: 560px; }
            input, select { width: 100%; }
            form p { margin-bottom: 16px; }
        }
 </style>
</head>
<body>
    <nav>
    <?php if ($utilisateur): ?>
        <?php if (in_array($utilisateur['role'], ['gestionnaire', 'administrateur'], true)): ?>
            <a href="/tableau-de-bord"><?= e(t('nav.dashboard')) ?></a>
        <?php endif; ?>
        <a href="/clients"><?= e(t('nav.clients')) ?></a>
        <a href="/produits"><?= e(t('nav.products')) ?></a>
        <a href="/commandes"><?= e(t('nav.orders')) ?></a>
        <?php if ($utilisateur['role'] === 'administrateur'): ?>
            <a href="/corbeille"><?= e(t('nav.trash')) ?></a>
            <a href="/journal"><?= e(t('nav.journal')) ?></a>
        <?php endif; ?>
        <span style="color:#fff; margin-right:16px;">
            <a href="/profil"><?= e(t('nav.profile')) ?>: <?= e($utilisateur['name']) ?></a>
        </span>
        <a href="/preferences"><?= e(t('preferences.title')) ?></a>
        <form method="post" action="/deconnexion" style="display:inline;">
            <?= champCsrf() ?>
            <button type="submit"><?= e(t('nav.logout')) ?></button>
        </form>
    <?php else: ?>
        <a href="/connexion">Connexion</a>
        <a href="/inscription">Inscription</a>
    <?php endif; ?>
</nav>
    <main>
        <?php
        $chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $segments = [];
        if (str_starts_with($chemin, '/clients')) {
            $segments[] = [t('nav.clients'), '/clients'];
        } elseif (str_starts_with($chemin, '/produits')) {
            $segments[] = [t('nav.products'), '/produits'];
        } elseif (str_starts_with($chemin, '/commandes')) {
            $segments[] = [t('nav.orders'), '/commandes'];
        } elseif (str_starts_with($chemin, '/corbeille')) {
            $segments[] = [t('nav.trash'), '/corbeille'];
        } elseif (str_starts_with($chemin, '/profil')) {
            $segments[] = [t('nav.profile'), '/profil'];
        } elseif (str_starts_with($chemin, '/tableau-de-bord')) {
            $segments[] = [t('nav.dashboard'), '/tableau-de-bord'];
        }
        ?>
        <?php if ($segments): ?>
            <nav class="fil-ariane" aria-label="Fil d'Ariane">
                <a href="/"><?= e(t('nav.home')) ?></a><span aria-hidden="true">›</span>
                <?php foreach ($segments as $index => $segment): ?>
                    <a href="<?= e($segment[1]) ?>"><?= e($segment[0]) ?></a>
                    <?php if ($index === count($segments) - 1): ?>
                        <span aria-hidden="true">›</span><strong><?= e($titre) ?></strong>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <?php if (!empty($flash)): ?>
    <p class="succes" role="status" aria-live="polite"><strong>✓</strong> <?= e($flash) ?></p>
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