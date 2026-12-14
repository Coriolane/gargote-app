<h1><?= e(t('nav.dashboard')) ?></h1>

<form method="get" action="/tableau-de-bord">
    <label for="periode"><?= e(t('dashboard.period')) ?></label>
    <select id="periode" name="periode">
        <option value="jour" <?= $periode === 'jour' ? 'selected' : '' ?>><?= e(t('dashboard.today')) ?></option>
        <option value="7jours" <?= $periode === '7jours' ? 'selected' : '' ?>><?= e(t('dashboard.last7')) ?></option>
        <option value="30jours" <?= $periode === '30jours' ? 'selected' : '' ?>><?= e(t('dashboard.last30')) ?></option>
        <option value="mois" <?= $periode === 'mois' ? 'selected' : '' ?>><?= e(t('dashboard.thisMonth')) ?></option>
    </select>
    <button type="submit"><?= e(t('dashboard.show')) ?></button>
</form>

<p>Période du <?= e($debut) ?> au <?= e($fin) ?>.</p>

<section aria-label="Indicateurs">
    <table>
        <tr>
            <th><?= e(t('dashboard.ordersToday')) ?></th>
            <th><?= e(t('dashboard.ordersPeriod')) ?></th>
            <th><?= e(t('dashboard.pending')) ?></th>
            <th><?= e(t('dashboard.revenue')) ?></th>
        </tr>
        <tr>
            <td><?= (int) $commandesDuJour ?></td>
            <td><?= (int) $commandesPeriode ?></td>
            <td><?= (int) $commandesEnAttente ?></td>
            <td><?= number_format((int) $chiffreAffaires, 0, ',', ' ') ?></td>
        </tr>
    </table>
</section>

<?php if ((int) $preferences['notifications_enabled'] === 1): ?>
<section class="alertes" aria-labelledby="titre-alertes">
    <h2 id="titre-alertes"><?= e(t('dashboard.alerts')) ?></h2>
    <p>
        <strong>⚠ <?= e(t('dashboard.lowStock')) ?> :</strong>
        <?= (int) $produitsStockBas ?> <?= e(t('dashboard.lowStockText')) ?> <?= (int) $seuilStockBas ?> <?= e(t('dashboard.units')) ?>
        <a href="/produits?stock_bas=1"><?= e(t('dashboard.viewProducts')) ?></a>
    </p>
    <p>
        <strong>⏰ <?= e(t('dashboard.overdue')) ?> :</strong>
        <?= (int) $commandesEnRetard ?> <?= e(t('dashboard.overdueText')) ?>
        <a href="/commandes?retard=1"><?= e(t('dashboard.viewOrders')) ?></a>
    </p>
</section>
<?php endif; ?>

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
