<h1>Tableau de bord</h1>

<form method="get" action="/tableau-de-bord">
    <label for="periode">Période</label>
    <select id="periode" name="periode">
        <option value="jour" <?= $periode === 'jour' ? 'selected' : '' ?>>Aujourd'hui</option>
        <option value="7jours" <?= $periode === '7jours' ? 'selected' : '' ?>>7 derniers jours</option>
        <option value="30jours" <?= $periode === '30jours' ? 'selected' : '' ?>>30 derniers jours</option>
        <option value="mois" <?= $periode === 'mois' ? 'selected' : '' ?>>Ce mois</option>
    </select>
    <button type="submit">Afficher</button>
</form>

<p>Période du <?= e($debut) ?> au <?= e($fin) ?>.</p>

<section aria-label="Indicateurs">
    <table>
        <tr>
            <th>Commandes du jour</th>
            <th>Commandes sur la période</th>
            <th>Commandes en attente</th>
            <th>Chiffre d'affaires livré (Ar)</th>
        </tr>
        <tr>
            <td><?= (int) $commandesDuJour ?></td>
            <td><?= (int) $commandesPeriode ?></td>
            <td><?= (int) $commandesEnAttente ?></td>
            <td><?= number_format((int) $chiffreAffaires, 0, ',', ' ') ?></td>
        </tr>
    </table>
</section>

<section class="alertes" aria-labelledby="titre-alertes">
    <h2 id="titre-alertes">Alertes</h2>
    <p>
        <strong>⚠ Stock bas :</strong>
        <?= (int) $produitsStockBas ?> produit(s) avec moins de <?= (int) $seuilStockBas ?> unités.
        <a href="/produits?stock_bas=1">Voir les produits concernés</a>
    </p>
    <p>
        <strong>⏰ Commandes en retard :</strong>
        <?= (int) $commandesEnRetard ?> commande(s) en brouillon ou validée depuis plus de 24 heures.
        <a href="/commandes?retard=1">Voir les commandes concernées</a>
    </p>
</section>

<h2>Évolution du chiffre d'affaires livré</h2>
<?php if (!$evolution): ?>
    <p class="vide">Aucune commande livrée pendant cette période. Choisissez une autre période.</p>
<?php else:
    $maximum = 1;
    foreach ($evolution as $point) {
        $maximum = max($maximum, (int) $point['total']);
    }
?>
    <table>
        <tr>
            <th>Date</th>
            <th>Chiffre d'affaires (Ar)</th>
            <th>Volume</th>
        </tr>
        <?php foreach ($evolution as $point):
            $total = (int) $point['total'];
            $largeur = (int) round(($total / $maximum) * 100);
        ?>
            <tr>
                <td><?= e($point['jour']) ?></td>
                <td><?= number_format($total, 0, ',', ' ') ?></td>
                <td>
                    <div style="width:100%; background:#eee;" aria-label="<?= $largeur ?> pour cent">
                        <div style="width:<?= $largeur ?>%; height:18px; background:#7a3e1d;"></div>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
