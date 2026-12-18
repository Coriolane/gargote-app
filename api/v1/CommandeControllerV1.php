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
}
