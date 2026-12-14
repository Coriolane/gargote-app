<h1>Supprimer le client</h1>

<p>Voulez-vous vraiment supprimer <strong><?= e($client['name']) ?></strong> ? Cette action est définitive.</p>

<form method="post" action="/clients/<?= (int) $client['id'] ?>/supprimer">
    <?= champCsrf() ?>
    <button type="submit" class="danger">Oui, supprimer</button>
    <a href="/clients/<?= (int) $client['id'] ?>">Non, annuler</a>
</form>