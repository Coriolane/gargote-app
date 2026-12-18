<?php

class CommandeControllerV1
{
    public static function lister(): void
    {
        Flight::json(CommandeModel::lister());
    }

    public static function lire(string $id): void
    {
        if (!preg_match('/^\d+$/', $id)) {
            Flight::json(['erreur' => 'Commande introuvable.'], 404);
            return;
        }

        $commande = CommandeModel::trouver((int) $id);
        if ($commande === null) {
            Flight::json(['erreur' => 'Commande introuvable.'], 404);
            return;
        }

        Flight::json($commande);
    }
}
