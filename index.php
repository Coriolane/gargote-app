<?php
require 'vendor/autoload.php';
session_start();

// Dossier des vues
Flight::set('flight.views.path', __DIR__ . '/views');

// Connexion à la base SQLite (une seule instance partagée)
Flight::register('db', PDO::class, ['sqlite:' . __DIR__ . '/database/gargote.sqlite'], function (PDO $pdo) {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
});

// Échappe le texte avant de l'afficher (protège contre l'injection de HTML/JS)
function e(?string $texte): string
{
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}

// Affiche une vue à l'intérieur de la page commune (layout)
function afficher(string $vue, array $donnees, string $titre): void
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    Flight::render($vue, $donnees, 'contenu');
    Flight::render('layout', ['titre' => $titre, 'flash' => $flash]);
}

// Valide les champs d'un client. Retourne [données nettoyées, erreurs].
function validerClient(array $post): array
{
    $nom = trim($post['name'] ?? '');
    $tel = trim($post['phone'] ?? '');
    $mail = trim($post['email'] ?? '');
    $erreurs = [];

    if ($nom === '') {
        $erreurs['name'] = 'Le nom est obligatoire.';
    } elseif (mb_strlen($nom) > 100) {
        $erreurs['name'] = 'Le nom ne doit pas dépasser 100 caractères.';
    }
    if ($tel !== '' && !preg_match('/^[0-9 +]{6,20}$/', $tel)) {
        $erreurs['phone'] = 'Téléphone invalide (chiffres, espaces et + uniquement, 6 à 20 caractères).';
    }
    if ($mail !== '' && !filter_var($mail, FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = "Adresse e-mail invalide.";
    }

    // Champs vides enregistrés comme NULL
    return [
        ['name' => $nom, 'phone' => $tel ?: null, 'email' => $mail ?: null],
        $erreurs,
    ];
}

function messageFlash(string $texte): void
{
    $_SESSION['flash'] = $texte;
}

// Récupère un client ou déclenche le 404
function trouverClient(string $id): ?array
{
    $stmt = Flight::db()->prepare('SELECT * FROM customers WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

// Page 404 personnalisée
Flight::map('notFound', function () {
    Flight::response()->status(404);
    afficher('erreurs/404', [], 'Page introuvable');
});

// Accueil : redirige vers la liste des clients
Flight::route('GET /', function () {
    Flight::redirect('/clients');
});

// Liste des clients avec pagination côté serveur
Flight::route('GET /clients', function () {
    $db = Flight::db();
    $parPage = 5;

    $total = (int) $db->query('SELECT COUNT(*) FROM customers')->fetchColumn();
    $nbPages = max(1, (int) ceil($total / $parPage));

    // Numéro de page : entier entre 1 et le nombre de pages
    $page = (int) (Flight::request()->query['page'] ?? 1);
    $page = min(max(1, $page), $nbPages);

    $stmt = $db->prepare('SELECT * FROM customers ORDER BY id DESC LIMIT :limite OFFSET :decalage');
    $stmt->bindValue(':limite', $parPage, PDO::PARAM_INT);
    $stmt->bindValue(':decalage', ($page - 1) * $parPage, PDO::PARAM_INT);
    $stmt->execute();

    afficher('clients/liste', [
        'clients' => $stmt->fetchAll(),
        'page'    => $page,
        'nbPages' => $nbPages,
        'total'   => $total,
    ], 'Clients');
});

// Détail d'un client (l'identifiant doit être un nombre, sinon 404)
Flight::route('GET /clients/@id:[0-9]+', function ($id) {
    $db = Flight::db();

    $stmt = $db->prepare('SELECT * FROM customers WHERE id = ?');
    $stmt->execute([$id]);
    $client = $stmt->fetch();

    if (!$client) {
        Flight::notFound();
        return;
    }

    // Une seule requête pour toutes les commandes et leur total (évite le problème N+1)
    $stmt = $db->prepare(
        'SELECT o.id, o.status, o.created_at,
                COALESCE(SUM(l.quantity * l.unit_price), 0) AS total
         FROM orders o
         LEFT JOIN order_lines l ON l.order_id = o.id
         WHERE o.customer_id = ?
         GROUP BY o.id
         ORDER BY o.created_at DESC'
    );
    $stmt->execute([$id]);

    afficher('clients/detail', [
        'client'    => $client,
        'commandes' => $stmt->fetchAll(),
    ], $client['name']);
});

// --- Création ---
Flight::route('GET /clients/nouveau', function () {
    afficher('clients/formulaire', [
        'client'  => ['name' => '', 'phone' => '', 'email' => ''],
        'erreurs' => [],
        'action'  => '/clients',
        'titreForm' => 'Nouveau client',
    ], 'Nouveau client');
});

Flight::route('POST /clients', function () {
    [$donnees, $erreurs] = validerClient(Flight::request()->data->getData());

    if ($erreurs) {
        afficher('clients/formulaire', [
            'client'  => $donnees,
            'erreurs' => $erreurs,
            'action'  => '/clients',
            'titreForm' => 'Nouveau client',
        ], 'Nouveau client');
        return;
    }

    $stmt = Flight::db()->prepare('INSERT INTO customers (name, phone, email) VALUES (?, ?, ?)');
    $stmt->execute([$donnees['name'], $donnees['phone'], $donnees['email']]);

    messageFlash('Client créé avec succès.');
    Flight::redirect('/clients/' . Flight::db()->lastInsertId());
});

// --- Modification ---
Flight::route('GET /clients/@id:[0-9]+/modifier', function ($id) {
    $client = trouverClient($id);
    if (!$client) { Flight::notFound(); return; }

    afficher('clients/formulaire', [
        'client'  => $client,
        'erreurs' => [],
        'action'  => "/clients/$id/modifier",
        'titreForm' => 'Modifier le client',
    ], 'Modifier le client');
});

Flight::route('POST /clients/@id:[0-9]+/modifier', function ($id) {
    if (!trouverClient($id)) { Flight::notFound(); return; }

    [$donnees, $erreurs] = validerClient(Flight::request()->data->getData());

    if ($erreurs) {
        afficher('clients/formulaire', [
            'client'  => $donnees,
            'erreurs' => $erreurs,
            'action'  => "/clients/$id/modifier",
            'titreForm' => 'Modifier le client',
        ], 'Modifier le client');
        return;
    }

    $stmt = Flight::db()->prepare('UPDATE customers SET name = ?, phone = ?, email = ? WHERE id = ?');
    $stmt->execute([$donnees['name'], $donnees['phone'], $donnees['email'], $id]);

    messageFlash('Client modifié avec succès.');
    Flight::redirect("/clients/$id");
});

// --- Suppression avec confirmation ---
Flight::route('GET /clients/@id:[0-9]+/supprimer', function ($id) {
    $client = trouverClient($id);
    if (!$client) { Flight::notFound(); return; }

    afficher('clients/supprimer', ['client' => $client], 'Supprimer le client');
});

Flight::route('POST /clients/@id:[0-9]+/supprimer', function ($id) {
    if (!trouverClient($id)) { Flight::notFound(); return; }

    try {
        $stmt = Flight::db()->prepare('DELETE FROM customers WHERE id = ?');
        $stmt->execute([$id]);
    } catch (PDOException $ex) {
        // Clé étrangère : le client a des commandes
        messageFlash('Impossible de supprimer ce client : il a des commandes.');
        Flight::redirect("/clients/$id");
        return;
    }

    messageFlash('Client supprimé.');
    Flight::redirect('/clients');
});

Flight::start();