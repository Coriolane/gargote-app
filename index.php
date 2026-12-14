<?php
require 'vendor/autoload.php';
session_start();

// Rôles autorisés pour chaque type d'action (voir le tableau des droits)
const LECTURE     = ['utilisateur', 'gestionnaire', 'administrateur'];
const ECRITURE    = ['utilisateur', 'gestionnaire'];
const SUPPRESSION = ['gestionnaire'];
const PRODUIT_ECRITURE = ['gestionnaire'];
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
    $utilisateur = $_SESSION['user'] ?? null;

    Flight::render($vue, $donnees + ['utilisateur' => $utilisateur], 'contenu');
    Flight::render('layout', ['titre' => $titre, 'flash' => $flash, 'utilisateur' => $utilisateur]);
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

// Valide les champs d'un produit. Retourne [données nettoyées, erreurs].
function validerProduit(array $post): array
{
    $nom = trim($post['name'] ?? '');
    $prixTexte = trim($post['price'] ?? '');
    $stockTexte = trim($post['stock'] ?? '');
    $categorie = (int) ($post['category_id'] ?? 0);
    $erreurs = [];

    if ($nom === '') {
        $erreurs['name'] = 'Le nom est obligatoire.';
    } elseif (mb_strlen($nom) > 100) {
        $erreurs['name'] = 'Le nom ne doit pas dépasser 100 caractères.';
    }
    if ($prixTexte === '' || filter_var($prixTexte, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false) {
        $erreurs['price'] = 'Le prix doit être un entier positif ou nul.';
    }
    if ($stockTexte === '' || filter_var($stockTexte, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false) {
        $erreurs['stock'] = 'Le stock doit être un entier positif ou nul.';
    }
    if ($categorie < 1) {
        $erreurs['category_id'] = 'Choisissez une catégorie.';
    } else {
        $stmt = Flight::db()->prepare('SELECT 1 FROM categories WHERE id = ?');
        $stmt->execute([$categorie]);
        if (!$stmt->fetch()) {
            $erreurs['category_id'] = 'La catégorie choisie est invalide.';
        }
    }

    return [
        [
            'name' => $nom,
            'price' => (int) $prixTexte,
            'stock' => (int) $stockTexte,
            'category_id' => $categorie,
        ],
        $erreurs,
    ];
}

function messageFlash(string $texte): void
{
    $_SESSION['flash'] = $texte;
}

// Vérifie la connexion et le rôle. Retourne false si l'accès est refusé
// (la réponse est déjà envoyée : la route doit alors s'arrêter).
function exiger(array $rolesAutorises): bool
{
    $user = $_SESSION['user'] ?? null;

    if (!$user) {
        messageFlash('Veuillez vous connecter.');
        Flight::redirect('/connexion');
        return false;
    }
    if (!in_array($user['role'], $rolesAutorises, true)) {
        Flight::response()->status(403);
        afficher('erreurs/403', [], 'Accès interdit');
        return false;
    }
    return true;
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

// Liste des produits avec leur catégorie
Flight::route('GET /produits', function () {
    if (!exiger(LECTURE)) return;

    $stmt = Flight::db()->query(
        'SELECT p.id, p.name, p.price, p.stock, c.name AS category_name
         FROM products p
         JOIN categories c ON c.id = p.category_id
         ORDER BY p.name'
    );

    afficher('produits/liste', [
        'produits' => $stmt->fetchAll(),
    ], 'Produits');
});

// Détail d'un produit
Flight::route('GET /produits/@id:[0-9]+', function ($id) {
    if (!exiger(LECTURE)) return;

    $stmt = Flight::db()->prepare(
        'SELECT p.*, c.name AS category_name
         FROM products p
         JOIN categories c ON c.id = p.category_id
         WHERE p.id = ?'
    );
    $stmt->execute([$id]);
    $produit = $stmt->fetch();

    if (!$produit) {
        Flight::notFound();
        return;
    }

    afficher('produits/detail', ['produit' => $produit], $produit['name']);
});

// Formulaire de création d'un produit
Flight::route('GET /produits/nouveau', function () {
    if (!exiger(PRODUIT_ECRITURE)) return;

    afficher('produits/formulaire', [
        'produit' => ['name' => '', 'price' => '', 'stock' => '', 'category_id' => ''],
        'categories' => Flight::db()->query('SELECT * FROM categories ORDER BY name')->fetchAll(),
        'erreurs' => [],
        'action' => '/produits',
        'titreForm' => 'Nouveau produit',
    ], 'Nouveau produit');
});

Flight::route('POST /produits', function () {
    if (!exiger(PRODUIT_ECRITURE)) return;

    [$donnees, $erreurs] = validerProduit(Flight::request()->data->getData());
    $categories = Flight::db()->query('SELECT * FROM categories ORDER BY name')->fetchAll();

    if ($erreurs) {
        afficher('produits/formulaire', [
            'produit' => $donnees,
            'categories' => $categories,
            'erreurs' => $erreurs,
            'action' => '/produits',
            'titreForm' => 'Nouveau produit',
        ], 'Nouveau produit');
        return;
    }

    $stmt = Flight::db()->prepare(
        'INSERT INTO products (name, price, stock, category_id) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$donnees['name'], $donnees['price'], $donnees['stock'], $donnees['category_id']]);

    messageFlash('Produit créé avec succès.');
    Flight::redirect('/produits/' . Flight::db()->lastInsertId());
});

// Modification d'un produit
Flight::route('GET /produits/@id:[0-9]+/modifier', function ($id) {
    if (!exiger(PRODUIT_ECRITURE)) return;

    $stmt = Flight::db()->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $produit = $stmt->fetch();
    if (!$produit) {
        Flight::notFound();
        return;
    }

    afficher('produits/formulaire', [
        'produit' => $produit,
        'categories' => Flight::db()->query('SELECT * FROM categories ORDER BY name')->fetchAll(),
        'erreurs' => [],
        'action' => "/produits/$id/modifier",
        'titreForm' => 'Modifier le produit',
    ], 'Modifier le produit');
});

Flight::route('POST /produits/@id:[0-9]+/modifier', function ($id) {
    if (!exiger(PRODUIT_ECRITURE)) return;

    $stmt = Flight::db()->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        Flight::notFound();
        return;
    }

    [$donnees, $erreurs] = validerProduit(Flight::request()->data->getData());
    $categories = Flight::db()->query('SELECT * FROM categories ORDER BY name')->fetchAll();

    if ($erreurs) {
        afficher('produits/formulaire', [
            'produit' => $donnees,
            'categories' => $categories,
            'erreurs' => $erreurs,
            'action' => "/produits/$id/modifier",
            'titreForm' => 'Modifier le produit',
        ], 'Modifier le produit');
        return;
    }

    $stmt = Flight::db()->prepare(
        'UPDATE products SET name = ?, price = ?, stock = ?, category_id = ? WHERE id = ?'
    );
    $stmt->execute([$donnees['name'], $donnees['price'], $donnees['stock'], $donnees['category_id'], $id]);

    messageFlash('Produit modifié avec succès.');
    Flight::redirect("/produits/$id");
});

// Liste des clients avec pagination côté serveur
Flight::route('GET /clients', function () {
    if (!exiger(LECTURE)) return;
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
    if (!exiger(LECTURE)) return;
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
    if (!exiger(ECRITURE)) return;
    afficher('clients/formulaire', [
        'client'  => ['name' => '', 'phone' => '', 'email' => ''],
        'erreurs' => [],
        'action'  => '/clients',
        'titreForm' => 'Nouveau client',
    ], 'Nouveau client');
});

Flight::route('POST /clients', function () {
     if (!exiger(ECRITURE)) return;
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
if (!exiger(ECRITURE)) return;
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
if (!exiger(ECRITURE)) return;   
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
if (!exiger(SUPPRESSION)) return;
$client = trouverClient($id);
    if (!$client) { Flight::notFound(); return; }

    afficher('clients/supprimer', ['client' => $client], 'Supprimer le client');
});

Flight::route('POST /clients/@id:[0-9]+/supprimer', function ($id) {
 if (!exiger(SUPPRESSION)) return;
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

// --- Inscription ---
Flight::route('GET /inscription', function () {
    afficher('auth/inscription', ['valeurs' => ['name' => '', 'email' => ''], 'erreurs' => []], 'Inscription');
});

Flight::route('POST /inscription', function () {
    $post = Flight::request()->data->getData();
    $nom = trim($post['name'] ?? '');
    $mail = trim($post['email'] ?? '');
    $mdp = $post['password'] ?? '';
    $confirm = $post['password_confirm'] ?? '';
    $erreurs = [];

    if ($nom === '' || mb_strlen($nom) > 100) {
        $erreurs['name'] = 'Le nom est obligatoire (100 caractères maximum).';
    }
    if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = 'Adresse e-mail invalide.';
    } else {
        $stmt = Flight::db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $stmt->execute([$mail]);
        if ($stmt->fetch()) {
            $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
    }
    if (strlen($mdp) < 8) {
        $erreurs['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($mdp !== $confirm) {
        $erreurs['password_confirm'] = 'Les deux mots de passe ne sont pas identiques.';
    }

    if ($erreurs) {
        afficher('auth/inscription', ['valeurs' => ['name' => $nom, 'email' => $mail], 'erreurs' => $erreurs], 'Inscription');
        return;
    }

    // Le rôle n'est jamais choisi par la personne : tout nouveau compte est "utilisateur"
    $stmt = Flight::db()->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
    $stmt->execute([$nom, $mail, password_hash($mdp, PASSWORD_DEFAULT), 'utilisateur']);

    messageFlash('Compte créé. Vous pouvez vous connecter.');
    Flight::redirect('/connexion');
});

// --- Connexion ---
Flight::route('GET /connexion', function () {
    afficher('auth/connexion', ['email' => '', 'erreur' => null], 'Connexion');
});

Flight::route('POST /connexion', function () {
    $post = Flight::request()->data->getData();
    $mail = trim($post['email'] ?? '');
    $mdp = $post['password'] ?? '';

    $stmt = Flight::db()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$mail]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($mdp, $user['password_hash'])) {
        // Même message dans les deux cas : on ne révèle pas si l'e-mail existe
        afficher('auth/connexion', ['email' => $mail, 'erreur' => 'E-mail ou mot de passe incorrect.'], 'Connexion');
        return;
    }

    session_regenerate_id(true); // nouvel identifiant de session après connexion
    $_SESSION['user'] = ['id' => (int) $user['id'], 'name' => $user['name'], 'role' => $user['role']];

    Flight::redirect('/clients');
});

// --- Déconnexion (en POST : une déconnexion ne se fait pas par simple lien) ---
Flight::route('POST /deconnexion', function () {
    $_SESSION = [];
    session_regenerate_id(true);
    messageFlash('Vous êtes déconnecté.');
    Flight::redirect('/connexion');
});

Flight::start();