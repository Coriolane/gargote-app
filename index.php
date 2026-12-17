<?php
require 'vendor/autoload.php';
session_start();

// Rôles autorisés pour chaque type d'action (voir le tableau des droits)
const LECTURE     = ['utilisateur', 'gestionnaire', 'administrateur'];
const ECRITURE    = ['utilisateur', 'gestionnaire'];
const SUPPRESSION = ['gestionnaire'];
const PRODUIT_ECRITURE = ['gestionnaire', 'administrateur'];
const SEUIL_STOCK_BAS = 5;

// Mode démonstration : les liens de vérification et de réinitialisation sont affichés dans la page.
// Pour ne plus les afficher (ils restent écrits dans database/outbox.log, comme un e-mail simulé),
// lancer le serveur avec la variable d'environnement GARGOTE_MODE_DEMO=0.
define('MODE_DEMO', getenv('GARGOTE_MODE_DEMO') !== '0');
$langueCourante = 'fr';
function t(string $cle): string
{
    global $langueCourante;
    static $traductions = [];
    if (!isset($traductions[$langueCourante])) {
        $fichier = __DIR__ . '/lang/' . $langueCourante . '.php';
        $traductions[$langueCourante] = require $fichier;
    }
    return $traductions[$langueCourante][$cle] ?? $cle;
}

// Dossier des vues
Flight::set('flight.views.path', __DIR__ . '/views');

// Connexion à la base SQLite (une seule instance partagée)
Flight::register('db', PDO::class, ['sqlite:' . __DIR__ . '/database/gargote.sqlite'], function (PDO $pdo) {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $migration = $pdo->query(
        "SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'form_submissions'"
    );
    if (!$migration->fetchColumn()) {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS form_submissions (
            submission_key TEXT PRIMARY KEY,
            user_id INTEGER,
            target_path TEXT,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
            )'
        );
    }
});

// Échappe le texte avant de l'afficher (protège contre l'injection de HTML/JS)
function e(?string $texte): string
{
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}

// Affiche une vue à l'intérieur de la page commune (layout)
function afficher(string $vue, array $donnees, string $titre): void
{
    global $langueCourante;
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    $utilisateur = $_SESSION['user'] ?? null;
    $preferences = ['language' => 'fr', 'notifications_enabled' => 1];
    if ($utilisateur) {
        $stmt = Flight::db()->prepare('SELECT language, notifications_enabled FROM user_preferences WHERE user_id = ?');
        $stmt->execute([(int) $utilisateur['id']]);
        $preferences = $stmt->fetch() ?: $preferences;
    }
    $langueCourante = $preferences['language'];

    Flight::render($vue, $donnees + [
        'utilisateur' => $utilisateur,
        'preferences' => $preferences,
        'langue' => $langueCourante,
    ], 'contenu');
    Flight::render('layout', [
        'titre' => $titre,
        'flash' => $flash,
        'utilisateur' => $utilisateur,
        'preferences' => $preferences,
        'langue' => $langueCourante,
    ]);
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

function jetonCsrf(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function champCsrf(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(jetonCsrf()) . '">';
}

function nouvelleCleSoumission(): string
{
    return bin2hex(random_bytes(32));
}

function champSoumission(?string $cle = null): string
{
    if ($cle === null || !preg_match('/\A[a-f0-9]{64}\z/i', $cle)) {
        $cle = nouvelleCleSoumission();
    }
    return '<input type="hidden" name="submission_key" value="' . e(strtolower($cle)) . '">';
}

function cleSoumissionDepuis(array $post): string
{
    $cle = (string) ($post['submission_key'] ?? '');
    return preg_match('/\A[a-f0-9]{64}\z/i', $cle) ? strtolower($cle) : '';
}

function redirigerSiSoumissionTraitee(PDO $db, string $cle): bool
{
    if ($cle === '') return false;

    $stmt = $db->prepare('SELECT target_path FROM form_submissions WHERE submission_key = ?');
    $stmt->execute([$cle]);
    $chemin = $stmt->fetchColumn();
    if ($chemin === false) return false;
    if (!is_string($chemin) || $chemin === '') {
        throw new RuntimeException('Soumission enregistrée sans destination.');
    }

    messageFlash(t('network.alreadyProcessed'));
    Flight::redirect($chemin);
    return true;
}

function demarrerSoumission(PDO $db, string $cle, ?int $userId): bool
{
    $db->beginTransaction();
    $stmt = $db->prepare(
        'INSERT OR IGNORE INTO form_submissions (submission_key, user_id) VALUES (?, ?)'
    );
    $stmt->execute([$cle, $userId]);
    if ($stmt->rowCount() === 1) return true;

    $db->rollBack();
    return false;
}

function terminerSoumission(PDO $db, string $cle, string $chemin): void
{
    $stmt = $db->prepare(
        'UPDATE form_submissions SET target_path = ? WHERE submission_key = ?'
    );
    $stmt->execute([$chemin, $cle]);
    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException('Impossible d’enregistrer la destination de la soumission.');
    }
    $db->commit();
}

function verifierJetonCsrf(): bool
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return true;
    }
    $post = Flight::request()->data->getData();
    $envoye = (string) ($post['csrf_token'] ?? '');
    if ($envoye === '' || empty($_SESSION['csrf_token'])
        || !hash_equals($_SESSION['csrf_token'], $envoye)) {
        Flight::response()->status(403);
        afficher('erreurs/403', [], 'Session invalide');
        return false;
    }
    return true;
}

// Vérifie la connexion et le rôle. Retourne false si l'accès est refusé
// (la réponse est déjà envoyée : la route doit alors s'arrêter).
function exiger(array $rolesAutorises): bool
{
    if (!verifierJetonCsrf()) return false;

    $user = $_SESSION['user'] ?? null;

    if (!$user) {
        messageFlash('Veuillez vous connecter.');
        Flight::redirect('/connexion');
        return false;
    }
    // Le compte doit toujours exister et le rôle est relu en base :
    // un compte supprimé ou un rôle modifié par l'administrateur s'applique tout de suite.
    $stmt = Flight::db()->prepare('SELECT role FROM users WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([(int) $user['id']]);
    $roleActuel = $stmt->fetchColumn();
    if ($roleActuel === false) {
        $_SESSION = [];
        messageFlash('Veuillez vous connecter.');
        Flight::redirect('/connexion');
        return false;
    }
    $_SESSION['user']['role'] = $roleActuel;
    $user['role'] = $roleActuel;

    // Langue de l'utilisateur disponible dès la route (titres traduits avec t())
    global $langueCourante;
    $stmt = Flight::db()->prepare('SELECT language FROM user_preferences WHERE user_id = ?');
    $stmt->execute([(int) $user['id']]);
    $langue = $stmt->fetchColumn();
    if (is_string($langue) && $langue !== '') {
        $langueCourante = $langue;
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
    $stmt = Flight::db()->prepare('SELECT * FROM customers WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function trouverCommande(string $id): ?array
{
    $stmt = Flight::db()->prepare(
        'SELECT o.*, c.name AS customer_name, u.name AS user_name
         FROM orders o
         JOIN customers c ON c.id = o.customer_id
         JOIN users u ON u.id = o.user_id
         WHERE o.id = ? AND o.deleted_at IS NULL'
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function peutModifierCommande(array $commande): bool
{
    $utilisateur = $_SESSION['user'] ?? null;
    if (!$utilisateur) return false;
    return in_array($utilisateur['role'], ['gestionnaire', 'administrateur'], true)
        || (int) $commande['user_id'] === (int) $utilisateur['id'];
}

function statutCommandeFrancais(string $statut): string
{
    return [
        'draft' => 'Brouillon',
        'validated' => 'Validée',
        'delivered' => 'Livrée',
        'cancelled' => 'Annulée',
    ][$statut] ?? $statut;
}

function journaliser(string $action, string $entite, ?int $entiteId = null, ?string $details = null): void
{
    $utilisateur = $_SESSION['user'] ?? null;
    $stmt = Flight::db()->prepare(
        'INSERT INTO action_logs (user_id, action, entity, entity_id, details)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $utilisateur ? (int) $utilisateur['id'] : null,
        $action,
        $entite,
        $entiteId,
        $details,
    ]);
}

function creerJetonLong(): string
{
    return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
}

function hashJeton(string $jeton): string
{
    return hash('sha256', $jeton);
}

// Envoi d'e-mail simulé : le lien est écrit dans database/outbox.log.
// Il n'est renvoyé à l'écran (pour la démonstration) que si MODE_DEMO est actif.
function envoyerLienSimule(string $objet, string $destinataire, string $chemin): string
{
    $ligne = date('c') . ' | ' . $objet . ' | ' . $destinataire . ' | ' . $chemin . "\n";
    @file_put_contents(__DIR__ . '/database/outbox.log', $ligne, FILE_APPEND | LOCK_EX);
    return MODE_DEMO ? $chemin : '';
}

// Transitions de statut autorisées pour une commande
const TRANSITIONS_STATUT = [
    'draft'     => ['validated', 'cancelled'],
    'validated' => ['delivered', 'cancelled'],
    'delivered' => [],
    'cancelled' => [],
];

// Change le statut d'une commande, écrit l'historique et le journal (une seule transaction).
// Retourne un message d'erreur, ou null si le changement a réussi.
function changerStatutCommande(int $commandeId, string $ancien, string $nouveau): ?string
{
    if ($ancien === $nouveau) {
        return 'La commande a déjà ce statut.';
    }
    if (!in_array($nouveau, TRANSITIONS_STATUT[$ancien] ?? [], true)) {
        return 'Changement de statut non autorisé : '
            . statutCommandeFrancais($ancien) . ' vers ' . statutCommandeFrancais($nouveau) . '.';
    }
    $db = Flight::db();
    $utilisateur = $_SESSION['user'] ?? null;
    try {
        $db->beginTransaction();
        $stmt = $db->prepare('UPDATE orders SET status = ? WHERE id = ? AND status = ?');
        $stmt->execute([$nouveau, $commandeId, $ancien]);
        if ($stmt->rowCount() !== 1) {
            $db->rollBack();
            return 'Le statut a changé entre-temps. Rechargez la page.';
        }
        $stmt = $db->prepare(
            'INSERT INTO order_status_history (order_id, user_id, old_status, new_status) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$commandeId, $utilisateur ? (int) $utilisateur['id'] : null, $ancien, $nouveau]);
        $db->commit();
    } catch (Throwable $exception) {
        if ($db->inTransaction()) $db->rollBack();
        return 'Impossible de modifier le statut de la commande.';
    }
    journaliser($nouveau === 'cancelled' ? 'annulation' : 'changement_statut', 'commandes', $commandeId,
        $ancien . ' -> ' . $nouveau);
    return null;
}

// Clients proposables dans un formulaire de commande (hors corbeille)
function clientsChoisissables(?int $inclureId = null): array
{
    $stmt = Flight::db()->prepare(
        'SELECT id, name FROM customers WHERE deleted_at IS NULL OR id = ? ORDER BY name'
    );
    $stmt->execute([$inclureId ?? 0]);
    return $stmt->fetchAll();
}

// Page 404 personnalisée
Flight::map('notFound', function () {
    Flight::response()->status(404);
    afficher('erreurs/404', [], 'Page introuvable');
});

// Journal consultable uniquement par l'administrateur
Flight::route('GET /journal', function () {
    if (!exiger(['administrateur'])) return;

    $query = Flight::request()->query;
    $action = trim((string) ($query['action'] ?? ''));
    $utilisateur = trim((string) ($query['utilisateur'] ?? ''));
    $date = trim((string) ($query['date'] ?? ''));
    $page = max(1, (int) ($query['page'] ?? 1));
    $parPage = 20;

    $where = [];
    $params = [];
    if ($action !== '') {
        $where[] = 'l.action = ?';
        $params[] = $action;
    }
    if ($utilisateur !== '') {
        $where[] = 'u.name LIKE ?';
        $params[] = '%' . $utilisateur . '%';
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $where[] = 'date(l.created_at) = date(?)';
        $params[] = $date;
    }
    $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $db = Flight::db();

    $stmt = $db->prepare('SELECT COUNT(*) FROM action_logs l LEFT JOIN users u ON u.id = l.user_id' . $sqlWhere);
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();
    $nbPages = max(1, (int) ceil($total / $parPage));
    $page = min($page, $nbPages);

    $stmt = $db->prepare(
        'SELECT l.*, u.name AS user_name
         FROM action_logs l
         LEFT JOIN users u ON u.id = l.user_id'
        . $sqlWhere
        . ' ORDER BY l.created_at DESC, l.id DESC
          LIMIT :limite OFFSET :decalage'
    );
    foreach ($params as $index => $param) {
        $stmt->bindValue($index + 1, $param);
    }
    $stmt->bindValue(':limite', $parPage, PDO::PARAM_INT);
    $stmt->bindValue(':decalage', ($page - 1) * $parPage, PDO::PARAM_INT);
    $stmt->execute();

    $actionsDisponibles = $db->query(
        'SELECT DISTINCT action FROM action_logs ORDER BY action'
    )->fetchAll(PDO::FETCH_COLUMN);

    afficher('journal/liste', [
        'actions' => $stmt->fetchAll(),
        'actionsDisponibles' => $actionsDisponibles,
        'action' => $action,
        'utilisateur' => $utilisateur,
        'date' => $date,
        'page' => $page,
        'nbPages' => $nbPages,
        'total' => $total,
    ], 'Journal des actions');
});

// Tableau de bord réservé au gestionnaire et à l'administrateur
Flight::route('GET /tableau-de-bord', function () {
    if (!exiger(['gestionnaire', 'administrateur'])) return;

    $periode = (string) (Flight::request()->query['periode'] ?? 'jour');
    if (!in_array($periode, ['jour', '7jours', '30jours', 'mois'], true)) {
        $periode = 'jour';
    }

    $db = Flight::db();
    $aujourdhui = date('Y-m-d');
    if ($periode === '7jours') {
        $debut = date('Y-m-d', strtotime('-6 days'));
    } elseif ($periode === '30jours') {
        $debut = date('Y-m-d', strtotime('-29 days'));
    } elseif ($periode === 'mois') {
        $debut = date('Y-m-01');
    } else {
        $debut = $aujourdhui;
    }

    $stmt = $db->prepare(
        'SELECT COUNT(*) FROM orders
         WHERE deleted_at IS NULL
           AND date(created_at) BETWEEN date(?) AND date(?)'
    );
    $stmt->execute([$debut, $aujourdhui]);
    $commandesPeriode = (int) $stmt->fetchColumn();

    $stmt = $db->prepare(
        'SELECT COUNT(*) FROM orders
         WHERE deleted_at IS NULL
           AND status IN ("draft", "validated")
           AND date(created_at) BETWEEN date(?) AND date(?)'
    );
    $stmt->execute([$debut, $aujourdhui]);
    $commandesEnAttente = (int) $stmt->fetchColumn();

    $stmt = $db->prepare(
        'SELECT COALESCE(SUM(l.quantity * l.unit_price), 0)
         FROM orders o
         JOIN order_lines l ON l.order_id = o.id
         WHERE o.deleted_at IS NULL
           AND o.status = "delivered"
           AND date(o.created_at) BETWEEN date(?) AND date(?)'
    );
    $stmt->execute([$debut, $aujourdhui]);
    $chiffreAffaires = (int) $stmt->fetchColumn();

    $stmt = $db->prepare(
        'SELECT COUNT(*) FROM orders
         WHERE deleted_at IS NULL
           AND date(created_at) = date(?)'
    );
    $stmt->execute([$aujourdhui]);
    $commandesDuJour = (int) $stmt->fetchColumn();

    $stmt = $db->prepare(
        'SELECT date(o.created_at) AS jour,
                COALESCE(SUM(l.quantity * l.unit_price), 0) AS total
         FROM orders o
         JOIN order_lines l ON l.order_id = o.id
         WHERE o.deleted_at IS NULL
           AND o.status = "delivered"
           AND date(o.created_at) BETWEEN date(?) AND date(?)
         GROUP BY date(o.created_at)
         ORDER BY jour'
    );
    $stmt->execute([$debut, $aujourdhui]);
    $evolution = $stmt->fetchAll();

    $stmt = $db->prepare(
        'SELECT COUNT(*) FROM products
         WHERE deleted_at IS NULL AND stock < ?'
    );
    $stmt->execute([SEUIL_STOCK_BAS]);
    $produitsStockBas = (int) $stmt->fetchColumn();

    $commandesEnRetard = (int) $db->query(
        'SELECT COUNT(*) FROM orders
         WHERE deleted_at IS NULL
           AND status IN ("draft", "validated")
           AND datetime(created_at) < datetime("now", "-1 day")'
    )->fetchColumn();

    afficher('tableau-de-bord/index', [
        'periode' => $periode,
        'debut' => $debut,
        'fin' => $aujourdhui,
        'commandesPeriode' => $commandesPeriode,
        'commandesDuJour' => $commandesDuJour,
        'commandesEnAttente' => $commandesEnAttente,
        'chiffreAffaires' => $chiffreAffaires,
        'evolution' => $evolution,
        'produitsStockBas' => $produitsStockBas,
        'commandesEnRetard' => $commandesEnRetard,
        'seuilStockBas' => SEUIL_STOCK_BAS,
    ], t('nav.dashboard'));
});

// Corbeille réservée à l'administrateur
Flight::route('GET /corbeille', function () {
    if (!exiger(['administrateur'])) return;

    $db = Flight::db();
    afficher('corbeille/liste', [
        'clients' => $db->query('SELECT id, name, deleted_at FROM customers WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC')->fetchAll(),
        'produits' => $db->query('SELECT id, name, deleted_at FROM products WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC')->fetchAll(),
        'commandes' => $db->query('SELECT id, deleted_at FROM orders WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC')->fetchAll(),
    ], 'Corbeille');
});

// Tables concernées par la corbeille (liste blanche : jamais de nom de table venant de l'adresse)
const TABLES_CORBEILLE = [
    'clients' => 'customers',
    'produits' => 'products',
    'commandes' => 'orders',
];

// Restauration des éléments supprimés
Flight::route('POST /corbeille/@entite:[a-z]+/@id:[0-9]+/restaurer', function ($entite, $id) {
    if (!exiger(['administrateur'])) return;

    $table = TABLES_CORBEILLE[$entite] ?? null;
    if (!$table) {
        Flight::notFound();
        return;
    }
    $db = Flight::db();

    $stmt = $db->prepare("SELECT * FROM $table WHERE id = ? AND deleted_at IS NOT NULL");
    $stmt->execute([$id]);
    $element = $stmt->fetch();
    if (!$element) {
        messageFlash('Élément introuvable dans la corbeille.');
        Flight::redirect('/corbeille');
        return;
    }

    // Une commande ne revient pas si son client est encore supprimé
    if ($entite === 'commandes') {
        $stmt = $db->prepare('SELECT 1 FROM customers WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$element['customer_id']]);
        if (!$stmt->fetch()) {
            messageFlash('Impossible de restaurer cette commande : restaurez d\'abord son client.');
            Flight::redirect('/corbeille');
            return;
        }
    }

    $stmt = $db->prepare("UPDATE $table SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL");
    $stmt->execute([$id]);
    if ($stmt->rowCount() === 1) {
        journaliser('restauration', $entite, (int) $id, 'Restauration depuis la corbeille');
        messageFlash('Élément restauré.');
    } else {
        messageFlash('Aucun élément restauré.');
    }
    Flight::redirect('/corbeille');
});

Flight::route('POST /corbeille/@entite:[a-z]+/@id:[0-9]+/supprimer', function ($entite, $id) {
    if (!exiger(['administrateur'])) return;

    $table = TABLES_CORBEILLE[$entite] ?? null;
    if (!$table) {
        Flight::notFound();
        return;
    }
    $db = Flight::db();

    $stmt = $db->prepare("SELECT 1 FROM $table WHERE id = ? AND deleted_at IS NOT NULL");
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        messageFlash('Élément introuvable dans la corbeille : rien n\'a été supprimé.');
        Flight::redirect('/corbeille');
        return;
    }

    // Données liées : on bloque tant qu'une commande (même dans la corbeille) y fait référence
    if ($entite === 'clients') {
        $stmt = $db->prepare('SELECT 1 FROM orders WHERE customer_id = ?');
        $stmt->execute([$id]);
        if ($stmt->fetch()) {
            messageFlash('Impossible : ce client a des commandes (même dans la corbeille). Supprimez-les d\'abord définitivement.');
            Flight::redirect('/corbeille');
            return;
        }
    } elseif ($entite === 'produits') {
        $stmt = $db->prepare('SELECT 1 FROM order_lines WHERE product_id = ?');
        $stmt->execute([$id]);
        if ($stmt->fetch()) {
            messageFlash('Impossible : ce produit apparaît dans une commande.');
            Flight::redirect('/corbeille');
            return;
        }
    }

    try {
        $stmt = $db->prepare("DELETE FROM $table WHERE id = ? AND deleted_at IS NOT NULL");
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 1) {
            journaliser('suppression_definitive', $entite, (int) $id, 'Suppression définitive depuis la corbeille');
            messageFlash('Élément supprimé définitivement.');
        } else {
            messageFlash('Aucun élément supprimé.');
        }
    } catch (PDOException $exception) {
        messageFlash('Suppression définitive impossible : des données liées existent.');
    }
    Flight::redirect('/corbeille');
});

// Accueil : redirige vers la liste des clients
Flight::route('GET /', function () {
    Flight::redirect('/clients');
});

// Liste des produits avec leur catégorie
Flight::route('GET /produits', function () {
    if (!exiger(LECTURE)) return;

    $query = Flight::request()->query;
    $recherche = trim((string) ($query['q'] ?? ''));
    $categorie = (int) ($query['categorie'] ?? 0);
    $stockBas = (string) ($query['stock_bas'] ?? '') === '1';
    $sort = (string) ($query['sort'] ?? 'name');
    $direction = strtolower((string) ($query['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
    $colonnes = [
        'name' => 'p.name',
        'price' => 'p.price',
        'stock' => 'p.stock',
        'category' => 'c.name',
    ];
    $colonneSql = $colonnes[$sort] ?? $colonnes['name'];

    $where = [];
    $params = [];
    if ($recherche !== '') {
        $where[] = '(p.name LIKE ? OR c.name LIKE ?)';
        $params[] = '%' . $recherche . '%';
        $params[] = '%' . $recherche . '%';
    }
    if ($categorie > 0) {
        $where[] = 'p.category_id = ?';
        $params[] = $categorie;
    }
    if ($stockBas) {
        $where[] = 'p.stock < ?';
        $params[] = SEUIL_STOCK_BAS;
    }
    $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    $db = Flight::db();
    $stmt = $db->prepare(
        'SELECT p.id, p.name, p.price, p.stock, c.name AS category_name
         FROM products p
         JOIN categories c ON c.id = p.category_id'
        . $sqlWhere
        . ($sqlWhere ? ' AND p.deleted_at IS NULL' : ' WHERE p.deleted_at IS NULL')
        . ' ORDER BY ' . $colonneSql . ' ' . $direction
    );
    $stmt->execute($params);

    afficher('produits/liste', [
        'produits' => $stmt->fetchAll(),
        'categories' => $db->query('SELECT * FROM categories ORDER BY name')->fetchAll(),
        'recherche' => $recherche,
        'categorie' => $categorie,
        'stockBas' => $stockBas,
        'seuilStockBas' => SEUIL_STOCK_BAS,
        'sort' => $sort,
        'direction' => strtolower($direction) === 'desc' ? 'desc' : 'asc',
    ], t('nav.products'));
});

// Détail d'un produit
Flight::route('GET /produits/@id:[0-9]+', function ($id) {
    if (!exiger(LECTURE)) return;

    $stmt = Flight::db()->prepare(
        'SELECT p.*, c.name AS category_name
         FROM products p
         JOIN categories c ON c.id = p.category_id
         WHERE p.id = ? AND p.deleted_at IS NULL'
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
        'submissionKey' => nouvelleCleSoumission(),
        'categories' => Flight::db()->query('SELECT * FROM categories ORDER BY name')->fetchAll(),
        'erreurs' => [],
        'action' => '/produits',
        'titreForm' => 'Nouveau produit',
    ], 'Nouveau produit');
});

Flight::route('POST /produits', function () {
    if (!exiger(PRODUIT_ECRITURE)) return;

    $post = Flight::request()->data->getData();
    $db = Flight::db();
    $submissionKey = cleSoumissionDepuis($post);
    if (redirigerSiSoumissionTraitee($db, $submissionKey)) return;

    [$donnees, $erreurs] = validerProduit($post);
    if ($submissionKey === '') {
        $erreurs['_soumission'] = 'Formulaire invalide ou expiré. Rechargez la page avant de réessayer.';
    }
    $categories = Flight::db()->query('SELECT * FROM categories ORDER BY name')->fetchAll();

    if ($erreurs) {
        afficher('produits/formulaire', [
            'produit' => $donnees,
            'submissionKey' => $submissionKey,
            'categories' => $categories,
            'erreurs' => $erreurs,
            'action' => '/produits',
            'titreForm' => 'Nouveau produit',
        ], 'Nouveau produit');
        return;
    }

    $userId = (int) $_SESSION['user']['id'];
    if (!demarrerSoumission($db, $submissionKey, $userId)) {
        redirigerSiSoumissionTraitee($db, $submissionKey);
        return;
    }
    try {
        $stmt = $db->prepare(
            'INSERT INTO products (name, price, stock, category_id) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$donnees['name'], $donnees['price'], $donnees['stock'], $donnees['category_id']]);
        $productId = (int) $db->lastInsertId();
        terminerSoumission($db, $submissionKey, '/produits/' . $productId);
    } catch (Throwable $exception) {
        if ($db->inTransaction()) $db->rollBack();
        throw $exception;
    }

    messageFlash('Produit créé avec succès.');
    Flight::redirect('/produits/' . $productId);
});

// Modification d'un produit
Flight::route('GET /produits/@id:[0-9]+/modifier', function ($id) {
    if (!exiger(PRODUIT_ECRITURE)) return;

    $stmt = Flight::db()->prepare('SELECT * FROM products WHERE id = ? AND deleted_at IS NULL');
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

// Suppression logique d'un produit
Flight::route('GET /produits/@id:[0-9]+/supprimer', function ($id) {
    if (!exiger(PRODUIT_ECRITURE)) return;
    $stmt = Flight::db()->prepare('SELECT * FROM products WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$id]);
    $produit = $stmt->fetch();
    if (!$produit) {
        Flight::notFound();
        return;
    }
    afficher('produits/supprimer', ['produit' => $produit], 'Supprimer le produit');
});

Flight::route('POST /produits/@id:[0-9]+/supprimer', function ($id) {
    if (!exiger(PRODUIT_ECRITURE)) return;
    $stmt = Flight::db()->prepare(
        'UPDATE products SET deleted_at = datetime("now") WHERE id = ? AND deleted_at IS NULL'
    );
    $stmt->execute([$id]);
    journaliser('suppression_logique', 'produits', (int) $id, 'Produit déplacé dans la corbeille');
    messageFlash('Produit déplacé dans la corbeille.');
    Flight::redirect('/produits');
});

Flight::route('POST /produits/@id:[0-9]+/modifier', function ($id) {
    if (!exiger(PRODUIT_ECRITURE)) return;

    $stmt = Flight::db()->prepare('SELECT * FROM products WHERE id = ? AND deleted_at IS NULL');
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

// Liste des commandes
Flight::route('GET /commandes', function () {
    if (!exiger(LECTURE)) return;

    $db = Flight::db();
    $utilisateur = $_SESSION['user'];
    $query = Flight::request()->query;
    $recherche = trim((string) ($query['q'] ?? ''));
    $statut = (string) ($query['statut'] ?? '');
    $date = (string) ($query['date'] ?? '');
    $retard = (string) ($query['retard'] ?? '') === '1';
    $sort = (string) ($query['sort'] ?? 'created_at');
    $direction = strtolower((string) ($query['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
    $colonnes = [
        'id' => 'o.id',
        'customer' => 'c.name',
        'status' => 'o.status',
        'total' => 'total',
        'created_at' => 'o.created_at',
    ];
    $colonneSql = $colonnes[$sort] ?? $colonnes['created_at'];
    $params = [];
    $where = '';

    if (!in_array($utilisateur['role'], ['gestionnaire', 'administrateur'], true)) {
        $where = ' WHERE o.user_id = ?';
        $params[] = (int) $utilisateur['id'];
    }
    $where .= ($where === '' ? ' WHERE o.deleted_at IS NULL' : ' AND o.deleted_at IS NULL');
    if ($recherche !== '') {
        $where .= ($where === '' ? ' WHERE ' : ' AND ') . '(c.name LIKE ? OR u.name LIKE ?)';
        $params[] = '%' . $recherche . '%';
        $params[] = '%' . $recherche . '%';
    }
    if (in_array($statut, ['draft', 'validated', 'delivered', 'cancelled'], true)) {
        $where .= ($where === '' ? ' WHERE ' : ' AND ') . 'o.status = ?';
        $params[] = $statut;
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $where .= ($where === '' ? ' WHERE ' : ' AND ') . 'date(o.created_at) = date(?)';
        $params[] = $date;
    }
    if ($retard) {
        $where .= ($where === '' ? ' WHERE ' : ' AND ')
            . 'o.status IN ("draft", "validated")
               AND datetime(o.created_at) < datetime("now", "-1 day")';
    }

    $stmt = $db->prepare(
        'SELECT o.id, o.status, o.created_at, c.name AS customer_name, u.name AS user_name,
                COALESCE(SUM(l.quantity * l.unit_price), 0) AS total
         FROM orders o
         JOIN customers c ON c.id = o.customer_id
         JOIN users u ON u.id = o.user_id
         LEFT JOIN order_lines l ON l.order_id = o.id'
        . $where
        . ' GROUP BY o.id
         ORDER BY ' . $colonneSql . ' ' . $direction
    );
    $stmt->execute($params);

    afficher('commandes/liste', [
        'commandes' => $stmt->fetchAll(),
        'recherche' => $recherche,
        'statut' => $statut,
        'date' => $date,
        'retard' => $retard,
        'sort' => $sort,
        'direction' => strtolower($direction) === 'desc' ? 'desc' : 'asc',
    ], t('nav.orders'));
});

// Formulaire de création d'une commande
Flight::route('GET /commandes/nouveau', function () {
    if (!exiger(ECRITURE)) return;

    afficher('commandes/formulaire', [
        'commande' => ['customer_id' => ''],
        'lignes' => [['product_id' => '', 'quantity' => 1]],
        'submissionKey' => nouvelleCleSoumission(),
        'clients' => clientsChoisissables(),
        'produits' => Flight::db()->query(
            'SELECT p.id, p.name, p.price, p.stock, c.name AS category_name
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.deleted_at IS NULL AND p.stock > 0 ORDER BY p.name'
        )->fetchAll(),
        'erreurs' => [],
        'action' => '/commandes',
        'titreForm' => 'Nouvelle commande',
    ], 'Nouvelle commande');
});

Flight::route('POST /commandes', function () {
    if (!exiger(ECRITURE)) return;

    $post = Flight::request()->data->getData();
    $submissionKey = cleSoumissionDepuis($post);
    $db = Flight::db();
    if (redirigerSiSoumissionTraitee($db, $submissionKey)) return;

    $customerId = (int) ($post['customer_id'] ?? 0);
    $productIds = $post['product_id'] ?? [];
    $quantities = $post['quantity'] ?? [];
    $erreurs = [];

    if ($submissionKey === '') {
        $erreurs['_soumission'] = 'Formulaire invalide ou expiré. Rechargez la page avant de réessayer.';
    }
    if (!trouverClient((string) $customerId)) {
        $erreurs['customer_id'] = 'Choisissez un client valide.';
    }
    if (!is_array($productIds) || !is_array($quantities) || count($productIds) === 0) {
        $erreurs['lignes'] = 'Ajoutez au moins une ligne à la commande.';
    }

    $lignesValides = [];
    foreach (array_keys(is_array($productIds) ? $productIds : []) as $index) {
        $productId = (int) ($productIds[$index] ?? 0);
        $quantity = (int) ($quantities[$index] ?? 0);
        $stmt = $db->prepare(
            'SELECT id, name, price, stock FROM products WHERE id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$productId]);
        $produit = $stmt->fetch();

        if (!$produit) {
            $erreurs['lignes'] = 'Une ligne contient un produit invalide.';
            continue;
        }
        if ($quantity <= 0) {
            $erreurs['lignes'] = 'Chaque quantité doit être supérieure à zéro.';
            continue;
        }
        if ($quantity > (int) $produit['stock']) {
            $erreurs['lignes'] = 'La quantité demandée dépasse le stock disponible pour ' . $produit['name'] . '.';
            continue;
        }

        $lignesValides[] = [
            'product_id' => $productId,
            'quantity' => $quantity,
            'unit_price' => (int) $produit['price'],
        ];
    }

    if ($erreurs) {
        afficher('commandes/formulaire', [
            'commande' => ['customer_id' => $customerId],
            'submissionKey' => $submissionKey,
            'lignes' => array_map(function ($index) use ($productIds, $quantities) {
                return [
                    'product_id' => $productIds[$index] ?? '',
                    'quantity' => $quantities[$index] ?? 1,
                ];
            }, array_keys(is_array($productIds) ? $productIds : [])),
            'clients' => clientsChoisissables(),
            'produits' => $db->query(
                'SELECT p.id, p.name, p.price, p.stock, c.name AS category_name
                 FROM products p JOIN categories c ON c.id = p.category_id
                 WHERE p.deleted_at IS NULL AND p.stock > 0 ORDER BY p.name'
            )->fetchAll(),
            'erreurs' => $erreurs,
            'action' => '/commandes',
            'titreForm' => 'Nouvelle commande',
        ], 'Nouvelle commande');
        return;
    }

    try {
        if (!demarrerSoumission($db, $submissionKey, (int) $_SESSION['user']['id'])) {
            redirigerSiSoumissionTraitee($db, $submissionKey);
            return;
        }
        $stmt = $db->prepare(
            'INSERT INTO orders (customer_id, user_id, status) VALUES (?, ?, ?)'
        );
        $stmt->execute([
            $customerId,
            (int) $_SESSION['user']['id'],
            'draft',
        ]);
        $orderId = (int) $db->lastInsertId();
        $stmt = $db->prepare(
            'INSERT INTO order_status_history (order_id, user_id, old_status, new_status)
             VALUES (?, ?, NULL, ?)'
        );
        $stmt->execute([$orderId, (int) $_SESSION['user']['id'], 'draft']);

        $stmt = $db->prepare(
            'INSERT INTO order_lines (order_id, product_id, quantity, unit_price)
             VALUES (?, ?, ?, ?)'
        );
        foreach ($lignesValides as $ligne) {
            $stmt->execute([
                $orderId,
                $ligne['product_id'],
                $ligne['quantity'],
                $ligne['unit_price'],
            ]);
        }
        terminerSoumission($db, $submissionKey, "/commandes/$orderId");
    } catch (Throwable $exception) {
        if ($db->inTransaction()) $db->rollBack();
        messageFlash("Impossible de créer la commande.");
        Flight::redirect('/commandes/nouveau');
        return;
    }

    messageFlash('Commande créée avec succès.');
    Flight::redirect("/commandes/$orderId");
});

// Détail d'une commande
Flight::route('GET /commandes/@id:[0-9]+', function ($id) {
    if (!exiger(LECTURE)) return;

    $commande = trouverCommande($id);
    if (!$commande) {
        Flight::notFound();
        return;
    }
    $utilisateur = $_SESSION['user'];
    if (!in_array($utilisateur['role'], ['gestionnaire', 'administrateur'], true)
        && (int) $commande['user_id'] !== (int) $utilisateur['id']) {
        Flight::response()->status(403);
        afficher('erreurs/403', [], 'Accès interdit');
        return;
    }

    $stmt = Flight::db()->prepare(
        'SELECT l.*, p.name AS product_name
         FROM order_lines l JOIN products p ON p.id = l.product_id
         WHERE l.order_id = ? ORDER BY l.id'
    );
    $stmt->execute([$id]);
    $lignes = $stmt->fetchAll();
    $stmt = Flight::db()->prepare(
        'SELECT h.*, u.name AS user_name
         FROM order_status_history h
         LEFT JOIN users u ON u.id = h.user_id
         WHERE h.order_id = ?
         ORDER BY h.changed_at ASC, h.id ASC'
    );
    $stmt->execute([$id]);
    $historiqueStatuts = $stmt->fetchAll();

    afficher('commandes/detail', [
        'commande' => $commande,
        'lignes' => $lignes,
        'historiqueStatuts' => $historiqueStatuts,
    ], 'Commande #' . $id);
});

// Modification des lignes d'une commande
Flight::route('GET /commandes/@id:[0-9]+/modifier', function ($id) {
    if (!exiger(ECRITURE)) return;

    $commande = trouverCommande($id);
    if (!$commande) {
        Flight::notFound();
        return;
    }
    if (!peutModifierCommande($commande) || in_array($commande['status'], ['delivered', 'cancelled'], true)) {
        Flight::response()->status(403);
        afficher('erreurs/403', [], 'Accès interdit');
        return;
    }

    $stmt = Flight::db()->prepare('SELECT product_id, quantity FROM order_lines WHERE order_id = ? ORDER BY id');
    $stmt->execute([$id]);

    afficher('commandes/formulaire', [
        'commande' => ['customer_id' => $commande['customer_id']],
        'lignes' => $stmt->fetchAll(),
        'clients' => clientsChoisissables((int) $commande['customer_id']),
        'produits' => Flight::db()->query(
            'SELECT p.id, p.name, p.price, p.stock, c.name AS category_name
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.deleted_at IS NULL ORDER BY p.name'
        )->fetchAll(),
        'erreurs' => [],
        'action' => "/commandes/$id/modifier",
        'titreForm' => 'Modifier la commande #' . $id,
        'modifiableClient' => false,
    ], 'Modifier la commande #' . $id);
});

Flight::route('POST /commandes/@id:[0-9]+/modifier', function ($id) {
    if (!exiger(ECRITURE)) return;

    $commande = trouverCommande($id);
    if (!$commande) {
        Flight::notFound();
        return;
    }
    if (!peutModifierCommande($commande) || in_array($commande['status'], ['delivered', 'cancelled'], true)) {
        Flight::response()->status(403);
        afficher('erreurs/403', [], 'Accès interdit');
        return;
    }

    $post = Flight::request()->data->getData();
    $productIds = $post['product_id'] ?? [];
    $quantities = $post['quantity'] ?? [];
    $lignesValides = [];
    $erreurs = [];
    $db = Flight::db();

    if (!is_array($productIds) || count($productIds) === 0) {
        $erreurs['lignes'] = 'Ajoutez au moins une ligne à la commande.';
    }
    foreach (array_keys(is_array($productIds) ? $productIds : []) as $index) {
        $productId = (int) ($productIds[$index] ?? 0);
        $quantity = (int) ($quantities[$index] ?? 0);
        $stmt = $db->prepare('SELECT id, name, price, stock FROM products WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$productId]);
        $produit = $stmt->fetch();
        if (!$produit) {
            $erreurs['lignes'] = 'Une ligne contient un produit invalide.';
        } elseif ($quantity <= 0) {
            $erreurs['lignes'] = 'Chaque quantité doit être supérieure à zéro.';
        } elseif ($quantity > (int) $produit['stock']) {
            $erreurs['lignes'] = 'La quantité demandée dépasse le stock disponible pour ' . $produit['name'] . '.';
        } else {
            $lignesValides[] = [$productId, $quantity, (int) $produit['price']];
        }
    }

    if ($erreurs) {
        afficher('commandes/formulaire', [
            'commande' => ['customer_id' => $commande['customer_id']],
            'lignes' => array_map(function ($index) use ($productIds, $quantities) {
                return ['product_id' => $productIds[$index] ?? '', 'quantity' => $quantities[$index] ?? 1];
            }, array_keys(is_array($productIds) ? $productIds : [])),
            'clients' => clientsChoisissables((int) $commande['customer_id']),
            'produits' => $db->query('SELECT p.id, p.name, p.price, p.stock, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id WHERE p.deleted_at IS NULL ORDER BY p.name')->fetchAll(),
            'erreurs' => $erreurs,
            'action' => "/commandes/$id/modifier",
            'titreForm' => 'Modifier la commande #' . $id,
            'modifiableClient' => false,
        ], 'Modifier la commande #' . $id);
        return;
    }

    // Un produit déjà présent dans la commande garde son prix d'origine ;
    // seuls les nouveaux produits prennent le prix actuel du catalogue.
    $stmt = $db->prepare('SELECT product_id, unit_price FROM order_lines WHERE order_id = ? ORDER BY id');
    $stmt->execute([$id]);
    $prixConserves = [];
    foreach ($stmt->fetchAll() as $ancienne) {
        $prixConserves[(int) $ancienne['product_id']] ??= (int) $ancienne['unit_price'];
    }

    try {
        $db->beginTransaction();
        $db->prepare('DELETE FROM order_lines WHERE order_id = ?')->execute([$id]);
        $stmt = $db->prepare(
            'INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)'
        );
        foreach ($lignesValides as [$productId, $quantity, $unitPrice]) {
            $stmt->execute([$id, $productId, $quantity, $prixConserves[$productId] ?? $unitPrice]);
        }
        $db->commit();
    } catch (Throwable $exception) {
        if ($db->inTransaction()) $db->rollBack();
        messageFlash('Impossible de modifier la commande.');
        Flight::redirect("/commandes/$id");
        return;
    }
    messageFlash('Commande modifiée. Le total a été recalculé.');
    Flight::redirect("/commandes/$id");
});

// Changement de statut (transitions contrôlées)
Flight::route('POST /commandes/@id:[0-9]+/statut', function ($id) {
    if (!exiger(LECTURE)) return;

    $commande = trouverCommande($id);
    if (!$commande) {
        Flight::notFound();
        return;
    }

    $statut = trim((string) (Flight::request()->data->getData()['status'] ?? ''));
    $utilisateur = $_SESSION['user'];
    $estResponsable = in_array($utilisateur['role'], ['gestionnaire', 'administrateur'], true);
    $estProprietaire = (int) $commande['user_id'] === (int) $utilisateur['id'];
    $autorise = $estResponsable || ($estProprietaire && $statut === 'validated');
    if ($statut === 'cancelled' && $utilisateur['role'] !== 'gestionnaire') {
        $autorise = false; // l'annulation est réservée au gestionnaire
    }

    if (!$autorise || !array_key_exists($statut, TRANSITIONS_STATUT)) {
        Flight::response()->status(403);
        afficher('erreurs/403', [], 'Accès interdit');
        return;
    }

    $erreur = changerStatutCommande((int) $id, $commande['status'], $statut);
    messageFlash($erreur ?? 'Statut de la commande mis à jour.');
    Flight::redirect("/commandes/$id");
});

// Annulation réservée au gestionnaire
Flight::route('POST /commandes/@id:[0-9]+/annuler', function ($id) {
    if (!exiger(['gestionnaire'])) return;
    $commande = trouverCommande($id);
    if (!$commande) {
        Flight::notFound();
        return;
    }
    $erreur = changerStatutCommande((int) $id, $commande['status'], 'cancelled');
    messageFlash($erreur ?? 'Commande annulée.');
    Flight::redirect("/commandes/$id");
});

// Suppression logique d'une commande
Flight::route('POST /commandes/@id:[0-9]+/supprimer', function ($id) {
    if (!exiger(['gestionnaire', 'administrateur'])) return;
    if (!trouverCommande($id)) {
        Flight::notFound();
        return;
    }
    $stmt = Flight::db()->prepare(
        'UPDATE orders SET deleted_at = datetime("now") WHERE id = ? AND deleted_at IS NULL'
    );
    $stmt->execute([$id]);
    journaliser('suppression_logique', 'commandes', (int) $id, 'Commande déplacée dans la corbeille');
    messageFlash('Commande déplacée dans la corbeille.');
    Flight::redirect('/commandes');
});

// Liste des clients avec pagination côté serveur
Flight::route('GET /clients', function () {
    if (!exiger(LECTURE)) return;
    $db = Flight::db();
    $parPage = 5;
    $query = Flight::request()->query;
    $recherche = trim((string) ($query['q'] ?? ''));
    $sort = (string) ($query['sort'] ?? 'id');
    $direction = strtolower((string) ($query['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
    $colonnes = [
        'id' => 'id',
        'name' => 'name',
        'phone' => 'phone',
        'email' => 'email',
    ];
    $colonneSql = $colonnes[$sort] ?? $colonnes['id'];

    $where = ' WHERE deleted_at IS NULL';
    $params = [];
    if ($recherche !== '') {
        $where = ' WHERE deleted_at IS NULL AND (name LIKE ? OR phone LIKE ? OR email LIKE ?)';
        $params[] = '%' . $recherche . '%';
        $params[] = '%' . $recherche . '%';
        $params[] = '%' . $recherche . '%';
    }

    $stmtTotal = $db->prepare('SELECT COUNT(*) FROM customers' . $where);
    $stmtTotal->execute($params);
    $total = (int) $stmtTotal->fetchColumn();
    $nbPages = max(1, (int) ceil($total / $parPage));

    // Numéro de page : entier entre 1 et le nombre de pages
    $page = (int) (Flight::request()->query['page'] ?? 1);
    $page = min(max(1, $page), $nbPages);

    $stmt = $db->prepare(
        'SELECT * FROM customers' . $where
        . ' ORDER BY ' . $colonneSql . ' ' . $direction
        . ' LIMIT :limite OFFSET :decalage'
    );
    foreach ($params as $index => $param) {
        $stmt->bindValue($index + 1, $param);
    }
    $stmt->bindValue(':limite', $parPage, PDO::PARAM_INT);
    $stmt->bindValue(':decalage', ($page - 1) * $parPage, PDO::PARAM_INT);
    $stmt->execute();

    afficher('clients/liste', [
        'clients' => $stmt->fetchAll(),
        'page'    => $page,
        'nbPages' => $nbPages,
        'total'   => $total,
        'recherche' => $recherche,
        'sort' => $sort,
        'direction' => strtolower($direction) === 'desc' ? 'desc' : 'asc',
    ], t('nav.clients'));
});

// Détail d'un client (l'identifiant doit être un nombre, sinon 404)
Flight::route('GET /clients/@id:[0-9]+', function ($id) {
    if (!exiger(LECTURE)) return;
    $db = Flight::db();

    $stmt = $db->prepare('SELECT * FROM customers WHERE id = ? AND deleted_at IS NULL');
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
         WHERE o.customer_id = ? AND o.deleted_at IS NULL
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
        'submissionKey' => nouvelleCleSoumission(),
        'erreurs' => [],
        'action'  => '/clients',
        'titreForm' => 'Nouveau client',
    ], 'Nouveau client');
});

Flight::route('POST /clients', function () {
     if (!exiger(ECRITURE)) return;
    $post = Flight::request()->data->getData();
    $db = Flight::db();
    $submissionKey = cleSoumissionDepuis($post);
    if (redirigerSiSoumissionTraitee($db, $submissionKey)) return;

    [$donnees, $erreurs] = validerClient($post);
    if ($submissionKey === '') {
        $erreurs['_soumission'] = 'Formulaire invalide ou expiré. Rechargez la page avant de réessayer.';
    }

    if ($erreurs) {
        afficher('clients/formulaire', [
            'client'  => $donnees,
            'submissionKey' => $submissionKey,
            'erreurs' => $erreurs,
            'action'  => '/clients',
            'titreForm' => 'Nouveau client',
        ], 'Nouveau client');
        return;
    }

    if (!demarrerSoumission($db, $submissionKey, (int) $_SESSION['user']['id'])) {
        redirigerSiSoumissionTraitee($db, $submissionKey);
        return;
    }
    try {
        $stmt = $db->prepare('INSERT INTO customers (name, phone, email) VALUES (?, ?, ?)');
        $stmt->execute([$donnees['name'], $donnees['phone'], $donnees['email']]);
        $customerId = (int) $db->lastInsertId();
        terminerSoumission($db, $submissionKey, '/clients/' . $customerId);
    } catch (Throwable $exception) {
        if ($db->inTransaction()) $db->rollBack();
        throw $exception;
    }

    messageFlash('Client créé avec succès.');
    Flight::redirect('/clients/' . $customerId);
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

    $stmt = Flight::db()->prepare(
        'UPDATE customers SET deleted_at = datetime("now") WHERE id = ? AND deleted_at IS NULL'
    );
    $stmt->execute([$id]);
    journaliser('suppression_logique', 'clients', (int) $id, 'Client déplacé dans la corbeille');

    messageFlash('Client déplacé dans la corbeille.');
    Flight::redirect('/clients');
});

// --- Inscription ---
Flight::route('GET /inscription', function () {
    afficher('auth/inscription', [
        'valeurs' => ['name' => '', 'email' => ''],
        'submissionKey' => nouvelleCleSoumission(),
        'erreurs' => [],
    ], 'Inscription');
});

Flight::route('POST /inscription', function () {
    if (!verifierJetonCsrf()) return;
    $post = Flight::request()->data->getData();
    $db = Flight::db();
    $submissionKey = cleSoumissionDepuis($post);
    if (redirigerSiSoumissionTraitee($db, $submissionKey)) return;

    $nom = trim($post['name'] ?? '');
    $mail = trim($post['email'] ?? '');
    $mdp = $post['password'] ?? '';
    $confirm = $post['password_confirm'] ?? '';
    $erreurs = [];

    if ($submissionKey === '') {
        $erreurs['_soumission'] = 'Formulaire invalide ou expiré. Rechargez la page avant de réessayer.';
    }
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
        afficher('auth/inscription', [
            'valeurs' => ['name' => $nom, 'email' => $mail],
            'submissionKey' => $submissionKey,
            'erreurs' => $erreurs,
        ], 'Inscription');
        return;
    }

    // Le rôle n'est jamais choisi par la personne : tout nouveau compte est "utilisateur"
    if (!demarrerSoumission($db, $submissionKey, null)) {
        redirigerSiSoumissionTraitee($db, $submissionKey);
        return;
    }
    try {
        $stmt = $db->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
        $stmt->execute([$nom, $mail, password_hash($mdp, PASSWORD_DEFAULT), 'utilisateur']);
        $userId = (int) $db->lastInsertId();
        $stmtPreferences = $db->prepare('INSERT INTO user_preferences (user_id) VALUES (?)');
        $stmtPreferences->execute([$userId]);
        $jeton = creerJetonLong();
        $stmt = $db->prepare(
            'INSERT INTO email_verification_tokens (user_id, token_hash, expires_at)
             VALUES (?, ?, datetime("now", "+24 hours"))'
        );
        $stmt->execute([$userId, hashJeton($jeton)]);
        $urlVerification = '/verifier-email/' . rawurlencode($jeton);
        $_SESSION['verification_link'] = envoyerLienSimule('Vérification', $mail, $urlVerification);
        terminerSoumission($db, $submissionKey, '/verification-en-attente');
    } catch (Throwable $exception) {
        if ($db->inTransaction()) $db->rollBack();
        throw $exception;
    }

    messageFlash('Compte créé. Vérifiez votre adresse avec le lien affiché en démonstration.');
    Flight::redirect('/verification-en-attente');
});

// --- Connexion ---
Flight::route('GET /connexion', function () {
    afficher('auth/connexion', ['email' => '', 'erreur' => null], 'Connexion');
});

Flight::route('POST /connexion', function () {
    if (!verifierJetonCsrf()) return;
    $post = Flight::request()->data->getData();
    $mail = trim($post['email'] ?? '');
    $mdp = $post['password'] ?? '';

    $stmt = Flight::db()->prepare('SELECT * FROM users WHERE email = ? AND deleted_at IS NULL');
    $stmt->execute([$mail]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($mdp, $user['password_hash'])) {
        // Même message dans les deux cas : on ne révèle pas si l'e-mail existe
        journaliser('connexion_echec', 'auth', null, 'Adresse ou mot de passe incorrect');
        afficher('auth/connexion', ['email' => $mail, 'erreur' => 'E-mail ou mot de passe incorrect.'], 'Connexion');
        return;
    }
    if ($user['email_verified_at'] === null) {
        afficher('auth/connexion', [
            'email' => $mail,
            'erreur' => 'Votre adresse e-mail doit être vérifiée avant la connexion.',
        ], 'Connexion');
        return;
    }

    session_regenerate_id(true); // nouvel identifiant de session après connexion
    $_SESSION['user'] = ['id' => (int) $user['id'], 'name' => $user['name'], 'role' => $user['role']];

    Flight::redirect('/clients');
});

// Vérification d'adresse en mode démonstration : le lien est affiché dans l'application.
Flight::route('GET /verification-en-attente', function () {
    afficher('auth/verification', [
        'titre' => 'Vérification nécessaire',
        'message' => ($_SESSION['verification_link'] ?? '') !== ''
            ? 'Lien de démonstration : ' . $_SESSION['verification_link']
            : 'Un lien de vérification a été préparé pour votre adresse e-mail.',
    ], 'Vérification de l’adresse');
});

Flight::route('GET /verifier-email/@jeton', function ($jeton) {
    $hash = hashJeton((string) $jeton);
    $stmt = Flight::db()->prepare(
        'SELECT t.*, u.email FROM email_verification_tokens t
         JOIN users u ON u.id = t.user_id
         WHERE t.token_hash = ?'
    );
    $stmt->execute([$hash]);
    $token = $stmt->fetch();
    if (!$token || $token['used_at'] !== null
        || strtotime((string) $token['expires_at']) < time()) {
        afficher('auth/verification', [
            'titre' => 'Lien invalide',
            'message' => 'Ce lien de vérification est expiré ou déjà utilisé.',
        ], 'Vérification de l’adresse');
        return;
    }

    $db = Flight::db();
    try {
        $db->beginTransaction();
        $db->prepare(
            'UPDATE users SET email_verified_at = datetime("now") WHERE id = ?'
        )->execute([(int) $token['user_id']]);
        $db->prepare(
            'UPDATE email_verification_tokens SET used_at = datetime("now") WHERE id = ?'
        )->execute([(int) $token['id']]);
        $db->commit();
    } catch (Throwable $exception) {
        if ($db->inTransaction()) $db->rollBack();
        throw $exception;
    }

    journaliser('verification_email', 'users', (int) $token['user_id'], 'Adresse vérifiée');
    afficher('auth/verification', [
        'titre' => 'Adresse vérifiée',
        'message' => 'Votre adresse ' . $token['email'] . ' est vérifiée. Vous pouvez vous connecter.',
    ], 'Vérification de l’adresse');
});

Flight::route('POST /verifier-email/renvoyer', function () {
    if (!verifierJetonCsrf()) return;
    $email = trim((string) (Flight::request()->data->getData()['email'] ?? ''));
    $stmt = Flight::db()->prepare(
        'SELECT id, email_verified_at FROM users WHERE email = ? AND deleted_at IS NULL'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    $message = 'Si le compte existe, un nouveau lien a été préparé.';

    if ($user && $user['email_verified_at'] === null) {
        // Pas plus de 3 liens par tranche de 15 minutes
        $stmt = Flight::db()->prepare(
            'SELECT COUNT(*) FROM email_verification_tokens
             WHERE user_id = ? AND created_at > datetime("now", "-15 minutes")'
        );
        $stmt->execute([(int) $user['id']]);
        if ((int) $stmt->fetchColumn() < 3) {
            $jeton = creerJetonLong();
            $stmt = Flight::db()->prepare(
                'INSERT INTO email_verification_tokens (user_id, token_hash, expires_at)
                 VALUES (?, ?, datetime("now", "+24 hours"))'
            );
            $stmt->execute([(int) $user['id'], hashJeton($jeton)]);
            $lien = envoyerLienSimule('Vérification', $email, '/verifier-email/' . $jeton);
            if ($lien !== '') {
                $message .= ' Mode démonstration : ' . $lien;
            }
        }
    }

    afficher('auth/verification', [
        'titre' => 'Lien préparé',
        'message' => $message,
    ], 'Vérification de l’adresse');
});

// Demande de réinitialisation : réponse identique même si l'adresse existe ou non.
Flight::route('GET /mot-de-passe-oublie', function () {
    afficher('auth/mot-de-passe-oublie', ['email' => '', 'erreurs' => []], 'Mot de passe oublié');
});

Flight::route('POST /mot-de-passe-oublie', function () {
    if (!verifierJetonCsrf()) return;
    $email = trim((string) (Flight::request()->data->getData()['email'] ?? ''));
    $db = Flight::db();
    $stmt = $db->prepare(
        'SELECT u.id FROM users u
         WHERE u.email = ? AND u.deleted_at IS NULL'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM password_reset_tokens
             WHERE user_id = ? AND created_at > datetime("now", "-15 minutes")'
        );
        $stmt->execute([(int) $user['id']]);
        $nombre = (int) $stmt->fetchColumn();
        if ($nombre < 3) {
            $jeton = creerJetonLong();
            $stmt = $db->prepare(
                'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
                 VALUES (?, ?, datetime("now", "+30 minutes"))'
            );
            $stmt->execute([(int) $user['id'], hashJeton($jeton)]);
            $lien = envoyerLienSimule('Réinitialisation', $email, '/reinitialiser/' . $jeton);
            $messageLien = $lien !== '' ? ' Mode démonstration : ' . $lien : '';
        } else {
            // Même réponse que pour un compte inconnu : on ne révèle pas que le compte existe
            $messageLien = '';
        }
    } else {
        $messageLien = '';
    }

    afficher('auth/mot-de-passe-oublie', [
        'email' => $email,
        'message' => 'Si le compte existe, un lien de réinitialisation a été préparé.' . $messageLien,
        'erreurs' => [],
    ], 'Mot de passe oublié');
});

Flight::route('GET /reinitialiser/@jeton', function ($jeton) {
    $hash = hashJeton((string) $jeton);
    $stmt = Flight::db()->prepare(
        'SELECT * FROM password_reset_tokens
         WHERE token_hash = ?'
    );
    $stmt->execute([$hash]);
    $token = $stmt->fetch();
    $valide = $token
        && $token['used_at'] === null
        && strtotime((string) $token['expires_at']) >= time();

    afficher('auth/reinitialiser', [
        'jeton' => (string) $jeton,
        'valide' => (bool) $valide,
        'erreurs' => [],
    ], 'Réinitialiser le mot de passe');
});

Flight::route('POST /reinitialiser/@jeton', function ($jeton) {
    if (!verifierJetonCsrf()) return;
    $hash = hashJeton((string) $jeton);
    $stmt = Flight::db()->prepare(
        'SELECT * FROM password_reset_tokens WHERE token_hash = ?'
    );
    $stmt->execute([$hash]);
    $token = $stmt->fetch();
    $post = Flight::request()->data->getData();
    $password = (string) ($post['password'] ?? '');
    $confirmation = (string) ($post['password_confirm'] ?? '');
    $erreurs = [];

    if (!$token || $token['used_at'] !== null
        || strtotime((string) $token['expires_at']) < time()) {
        afficher('auth/reinitialiser', [
            'jeton' => (string) $jeton,
            'valide' => false,
            'erreurs' => [],
        ], 'Réinitialiser le mot de passe');
        return;
    }
    if (strlen($password) < 8) {
        $erreurs['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
    }
    if ($password !== $confirmation) {
        $erreurs['password_confirm'] = 'Les deux mots de passe ne sont pas identiques.';
    }
    if ($erreurs) {
        afficher('auth/reinitialiser', [
            'jeton' => (string) $jeton,
            'valide' => true,
            'erreurs' => $erreurs,
        ], 'Réinitialiser le mot de passe');
        return;
    }

    $db = Flight::db();
    try {
        $db->beginTransaction();
        $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([
            password_hash($password, PASSWORD_DEFAULT),
            (int) $token['user_id'],
        ]);
        $db->prepare(
            'UPDATE password_reset_tokens SET used_at = datetime("now") WHERE user_id = ? AND used_at IS NULL'
        )->execute([(int) $token['user_id']]);
        $db->commit();
    } catch (Throwable $exception) {
        if ($db->inTransaction()) $db->rollBack();
        throw $exception;
    }

    journaliser('mot_de_passe_reinitialise', 'users', (int) $token['user_id'], 'Réinitialisation par jeton');
    messageFlash('Mot de passe réinitialisé. Vous pouvez vous connecter.');
    Flight::redirect('/connexion');
});

// --- Déconnexion (en POST : une déconnexion ne se fait pas par simple lien) ---
Flight::route('POST /deconnexion', function () {
    if (!verifierJetonCsrf()) return;
    $_SESSION = [];
    session_regenerate_id(true);
    messageFlash('Vous êtes déconnecté.');
    Flight::redirect('/connexion');
});

// Gestion des rôles réservée à l'administrateur
Flight::route('GET /admin/utilisateurs', function () {
    if (!exiger(['administrateur'])) return;
    $stmt = Flight::db()->query(
        'SELECT id, name, email, role, email_verified_at
         FROM users WHERE deleted_at IS NULL ORDER BY name'
    );
    afficher('admin/utilisateurs', [
        'utilisateurs' => $stmt->fetchAll(),
        'erreurs' => [],
    ], 'Gestion des utilisateurs');
});

Flight::route('POST /admin/utilisateurs/@id:[0-9]+/role', function ($id) {
    if (!exiger(['administrateur'])) return;
    $role = (string) (Flight::request()->data->getData()['role'] ?? '');
    if (!in_array($role, ['utilisateur', 'gestionnaire', 'administrateur'], true)) {
        Flight::response()->status(403);
        afficher('erreurs/403', [], 'Rôle invalide');
        return;
    }
    $stmt = Flight::db()->prepare(
        'SELECT role, name FROM users WHERE id = ? AND deleted_at IS NULL'
    );
    $stmt->execute([(int) $id]);
    $user = $stmt->fetch();
    if (!$user) {
        Flight::notFound();
        return;
    }
    if ((int) $id === (int) $_SESSION['user']['id']) {
        messageFlash('Vous ne pouvez pas modifier votre propre rôle.');
        Flight::redirect('/admin/utilisateurs');
        return;
    }

    $stmt = Flight::db()->prepare('UPDATE users SET role = ? WHERE id = ?');
    $stmt->execute([$role, (int) $id]);
    journaliser(
        'changement_role',
        'users',
        (int) $id,
        $user['role'] . ' -> ' . $role . ' : ' . $user['name']
    );
    messageFlash('Rôle modifié.');
    Flight::redirect('/admin/utilisateurs');
});

// Profil : nom et e-mail de l'utilisateur connecté
Flight::route('GET /profil', function () {
    if (!exiger(LECTURE)) return;

    $stmt = Flight::db()->prepare(
        'SELECT id, name, email, role FROM users WHERE id = ? AND deleted_at IS NULL'
    );
    $stmt->execute([(int) $_SESSION['user']['id']]);
    $profil = $stmt->fetch();
    if (!$profil) {
        Flight::notFound();
        return;
    }

    afficher('profil/index', [
        'profil' => $profil,
        'erreurs' => [],
    ], 'Mon profil');
});

Flight::route('POST /profil', function () {
    if (!exiger(LECTURE)) return;

    $post = Flight::request()->data->getData();
    $nom = trim($post['name'] ?? '');
    $email = trim($post['email'] ?? '');
    $erreurs = [];

    if ($nom === '' || mb_strlen($nom) > 100) {
        $erreurs['name'] = 'Le nom est obligatoire (100 caractères maximum).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = 'Adresse e-mail invalide.';
    } else {
        $stmt = Flight::db()->prepare(
            'SELECT 1 FROM users WHERE email = ? AND id != ?'
        );
        $stmt->execute([$email, (int) $_SESSION['user']['id']]);
        if ($stmt->fetch()) {
            $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
    }

    $profil = [
        'id' => (int) $_SESSION['user']['id'],
        'name' => $nom,
        'email' => $email,
        'role' => $_SESSION['user']['role'],
    ];
    if ($erreurs) {
        afficher('profil/index', [
            'profil' => $profil,
            'erreurs' => $erreurs,
        ], 'Mon profil');
        return;
    }

    $stmt = Flight::db()->prepare(
        'UPDATE users SET name = ?, email = ? WHERE id = ? AND deleted_at IS NULL'
    );
    $stmt->execute([$nom, $email, (int) $_SESSION['user']['id']]);

    $_SESSION['user']['name'] = $nom;
    $_SESSION['user']['email'] = $email;
    messageFlash('Profil mis à jour.');
    Flight::redirect('/profil');
});

// Changement de mot de passe avec ancien mot de passe obligatoire
Flight::route('GET /profil/mot-de-passe', function () {
    if (!exiger(LECTURE)) return;
    afficher('profil/mot-de-passe', ['erreurs' => []], 'Changer mon mot de passe');
});

Flight::route('POST /profil/mot-de-passe', function () {
    if (!exiger(LECTURE)) return;

    $post = Flight::request()->data->getData();
    $ancien = $post['old_password'] ?? '';
    $nouveau = $post['password'] ?? '';
    $confirmation = $post['password_confirm'] ?? '';
    $erreurs = [];

    $stmt = Flight::db()->prepare(
        'SELECT password_hash FROM users WHERE id = ? AND deleted_at IS NULL'
    );
    $stmt->execute([(int) $_SESSION['user']['id']]);
    $compte = $stmt->fetch();

    if (!$compte || !password_verify($ancien, $compte['password_hash'])) {
        $erreurs['old_password'] = 'Ancien mot de passe incorrect.';
    }
    if (strlen($nouveau) < 8) {
        $erreurs['password'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
    }
    if ($nouveau !== $confirmation) {
        $erreurs['password_confirm'] = 'Les deux mots de passe ne sont pas identiques.';
    }
    if ($ancien !== '' && password_verify($ancien, $compte['password_hash'] ?? '')
        && $nouveau !== '' && $nouveau === $ancien) {
        $erreurs['password'] = 'Le nouveau mot de passe doit être différent de l’ancien.';
    }

    if ($erreurs) {
        afficher('profil/mot-de-passe', ['erreurs' => $erreurs], 'Changer mon mot de passe');
        return;
    }

    $stmt = Flight::db()->prepare(
        'UPDATE users SET password_hash = ? WHERE id = ? AND deleted_at IS NULL'
    );
    $stmt->execute([password_hash($nouveau, PASSWORD_DEFAULT), (int) $_SESSION['user']['id']]);

    // Une demande de réinitialisation encore en attente ne doit plus fonctionner
    Flight::db()->prepare(
        'UPDATE password_reset_tokens SET used_at = datetime("now") WHERE user_id = ? AND used_at IS NULL'
    )->execute([(int) $_SESSION['user']['id']]);
    session_regenerate_id(true);
    journaliser('mot_de_passe_modifie', 'users', (int) $_SESSION['user']['id'], 'Changement depuis le profil');

    messageFlash('Mot de passe modifié.');
    Flight::redirect('/profil');
});

// Préférences persistées en base pour chaque utilisateur
Flight::route('GET /preferences', function () {
    if (!exiger(LECTURE)) return;

    $stmt = Flight::db()->prepare(
        'SELECT language, notifications_enabled FROM user_preferences WHERE user_id = ?'
    );
    $stmt->execute([(int) $_SESSION['user']['id']]);
    $preferences = $stmt->fetch() ?: ['language' => 'fr', 'notifications_enabled' => 1];

    afficher('profil/preferences', [
        'preferences' => $preferences,
        'erreurs' => [],
    ], t('preferences.title'));
});

Flight::route('POST /preferences', function () {
    if (!exiger(LECTURE)) return;

    $post = Flight::request()->data->getData();
    $language = (string) ($post['language'] ?? '');
    $notifications = ($post['notifications_enabled'] ?? '') === '1' ? 1 : 0;
    $erreurs = [];

    if (!in_array($language, ['fr', 'mg'], true)) {
        $erreurs['language'] = 'Choisissez une langue proposée.';
    }

    $preferences = [
        'language' => in_array($language, ['fr', 'mg'], true) ? $language : 'fr',
        'notifications_enabled' => $notifications,
    ];

    if ($erreurs) {
        afficher('profil/preferences', [
            'preferences' => $preferences,
            'erreurs' => $erreurs,
        ], t('preferences.title'));
        return;
    }

    $stmt = Flight::db()->prepare(
        'INSERT INTO user_preferences (user_id, language, notifications_enabled)
         VALUES (?, ?, ?)
         ON CONFLICT(user_id) DO UPDATE SET
             language = excluded.language,
             notifications_enabled = excluded.notifications_enabled'
    );
    $stmt->execute([(int) $_SESSION['user']['id'], $language, $notifications]);

    messageFlash($language === 'mg' ? 'Voatahiry ny safidy.' : 'Préférences enregistrées.');
    Flight::redirect('/preferences');
});

// Toute adresse inconnue : vraie réponse HTTP 404.
// (Dans une route, la réponse est tamponnée puis envoyée avec le bon code ;
// le gestionnaire notFound seul écrivait la page avec le code 200.)
Flight::route('*', function () {
    Flight::notFound();
});

Flight::start();