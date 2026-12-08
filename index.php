<?php
require 'vendor/autoload.php';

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
    Flight::render($vue, $donnees, 'contenu');
    Flight::render('layout', ['titre' => $titre]);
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

Flight::start();