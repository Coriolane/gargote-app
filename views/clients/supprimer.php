<h1>Supprimer le client</h1>

<p>Voulez-vous vraiment déplacer <strong><?= e($client['name']) ?></strong> dans la corbeille ?</p>

<form method="post" action="/clients/<?= (int) $client['id'] ?>/supprimer">
    <?= champCsrf() ?>
    <button type="submit" class="danger">Oui, déplacer dans la corbeille</button>
    <a href="/clients/<?= (int) $client['id'] ?>">Non, annuler</a>
</form>