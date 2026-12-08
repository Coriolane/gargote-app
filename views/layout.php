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
    </style>
</head>
<body>
    <nav>
        <a href="/clients">Clients</a>
    </nav>
    <main>
        <?= $contenu ?>
    </main>
</body>
</html>