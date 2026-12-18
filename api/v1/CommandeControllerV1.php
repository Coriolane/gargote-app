<?php

class CommandeControllerV1
{
    public static function lister(): void
    {
        Reponse::ok(CommandeModel::lister());
    }

    public static function lire(string $id): void
    {
        if (!preg_match('/^\d+$/', $id)) {
            Reponse::erreur('Commande introuvable.', 404);
            return;
        }

        $commande = CommandeModel::trouver((int) $id);
        if ($commande === null) {
            Reponse::erreur('Commande introuvable.', 404);
            return;
        }

        Reponse::ok($commande);
    }

    public static function creer(): void
    {
        $utilisateur = self::exigerUtilisateur(['utilisateur', 'gestionnaire']);
        if ($utilisateur === null) {
            return;
        }

        $data = self::lireCorpsJson();
        if ($data === null) {
            return;
        }

        $data['customer_id'] = $data['customer_id'] ?? null;
        $errors = CommandeModel::valider($data);
        if ($errors !== []) {
            Reponse::erreur(self::messageErreurs($errors), 400);
            return;
        }

        try {
            $lines = CommandeModel::lignesAvecPrixCatalogue($data['lines']);
        } catch (DomainException) {
            Reponse::erreur('Le produit ou son stock a changé après la validation.', 400);
            return;
        }

        $id = CommandeModel::creer([
            'customer_id' => (int) $data['customer_id'],
            'user_id' => (int) $utilisateur['id'],
            'lines' => $lines,
        ]);
        Flight::response()->header('Location', "/api/v1/commandes/$id");
        Reponse::ok(CommandeModel::trouver($id), 201);
    }

    public static function modifier(string $id): void
    {
        if (!preg_match('/^\d+$/', $id)) {
            Reponse::erreur('Commande introuvable.', 404);
            return;
        }

        $utilisateur = self::exigerUtilisateur(['utilisateur', 'gestionnaire']);
        if ($utilisateur === null) {
            return;
        }

        $commande = CommandeModel::trouver((int) $id);
        if ($commande === null) {
            Reponse::erreur('Commande introuvable.', 404);
            return;
        }
        $estResponsable = $utilisateur['role'] === 'gestionnaire';
        $estProprietaire = (int) $commande['user_id'] === (int) $utilisateur['id'];
        if (!$estResponsable && !$estProprietaire) {
            Reponse::erreur('Vous ne pouvez pas modifier cette commande.', 403);
            return;
        }
        if (in_array($commande['status'], ['delivered', 'cancelled'], true)) {
            Reponse::erreur('Cette commande ne peut plus être modifiée.', 403);
            return;
        }

        $data = self::lireCorpsJson();
        if ($data === null) {
            return;
        }
        unset($data['customer_id']);
        $errors = CommandeModel::valider($data);
        if ($errors !== []) {
            Reponse::erreur(self::messageErreurs($errors), 400);
            return;
        }
        try {
            $lines = CommandeModel::lignesAvecPrixCatalogue($data['lines']);
        } catch (DomainException) {
            Reponse::erreur('Le produit ou son stock a changé après la validation.', 400);
            return;
        }

        if (!CommandeModel::modifier((int) $id, $lines)) {
            Reponse::erreur('Commande introuvable.', 404);
            return;
        }

        Reponse::ok(CommandeModel::trouver((int) $id));
    }

    public static function supprimer(string $id): void
    {
        if (!preg_match('/^\d+$/', $id)) {
            Reponse::erreur('Commande introuvable.', 404);
            return;
        }

        $utilisateur = self::exigerUtilisateur(['gestionnaire', 'administrateur']);
        if ($utilisateur === null) {
            return;
        }

        if (CommandeModel::trouver((int) $id) === null) {
            Reponse::erreur('Commande introuvable.', 404);
            return;
        }
        if (!CommandeModel::supprimer((int) $id, (int) $utilisateur['id'])) {
            Reponse::erreur('Commande introuvable.', 404);
            return;
        }

        Flight::response()->status(204);
    }

    private static function exigerUtilisateur(array $roles): ?array
    {
        $utilisateur = $_SESSION['user'] ?? null;
        if (!is_array($utilisateur) || empty($utilisateur['id'])) {
            Reponse::erreur('Authentification requise.', 401);
            return null;
        }

        $stmt = Flight::db()->prepare(
            'SELECT role FROM users WHERE id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([(int) $utilisateur['id']]);
        $role = $stmt->fetchColumn();
        if ($role === false) {
            unset($_SESSION['user']);
            Reponse::erreur('Authentification requise.', 401);
            return null;
        }

        $_SESSION['user']['role'] = $role;
        $utilisateur['role'] = $role;
        if (!in_array($role, $roles, true)) {
            Reponse::erreur('Action non autorisée.', 403);
            return null;
        }

        $csrfToken = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if ($csrfToken === '' || empty($_SESSION['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            Reponse::erreur('Jeton CSRF invalide.', 403);
            return null;
        }

        return $utilisateur;
    }

    private static function lireCorpsJson(): ?array
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide.', 400);
            return null;
        }

        return $data;
    }

    private static function messageErreurs(array $errors): string
    {
        $messages = [];
        foreach ($errors as $field => $message) {
            $messages[] = $field . ' : ' . $message;
        }

        return implode('; ', $messages);
    }
}
