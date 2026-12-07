<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Torrents en attente</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
<?php include(__DIR__ . '/../header.php'); ?>
<main>
    <h2>Torrents en attente de modération</h2>

    <?php if (!empty($message)) { ?>
        <p><?= htmlspecialchars($message) ?></p>
    <?php } ?>

    <?php if (empty($torrents)) { ?>
        <p>Aucun torrent en attente.</p>
    <?php } else { ?>
        <div class="torrent-table-wrap">
            <table class="torrent-table">
                <thead>
                    <tr>
                        <th>Titre</th>
                        <th>Catégorie</th>
                        <th>Auteur</th>
                        <th>Taille</th>
                        <th>Fichiers</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($torrents as $torrent) { ?>
                        <tr>
                            <td><a href="/torrents/<?= (int) $torrent['id'] ?>"><?= htmlspecialchars($torrent['title']) ?></a></td>
                            <td><?= htmlspecialchars($torrent['category_name']) ?></td>
                            <td><?= htmlspecialchars($torrent['username']) ?></td>
                            <td><?= htmlspecialchars($torrent['formatted_file_size']) ?></td>
                            <td>
                                <?php if (!empty($torrent['torrent_file_path'])) { ?>
                                    <a href="/torrents/<?= (int) $torrent['id'] ?>/download">.torrent</a>
                                <?php } ?>
                                <?php if (!empty($torrent['image_path'])) { ?>
                                    <a href="<?= htmlspecialchars($torrent['image_path']) ?>">Image</a>
                                <?php } ?>
                            </td>
                            <td>
                                <form class="inline-form" method="post" action="/admin/torrents/<?= (int) $torrent['id'] ?>/moderate">
                                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
                                    <input type="hidden" name="status" value="published">
                                    <button type="submit">Publier</button>
                                </form>
                                <form class="inline-form" method="post" action="/admin/torrents/<?= (int) $torrent['id'] ?>/moderate">
                                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
                                    <input type="hidden" name="status" value="rejected">
                                    <button type="submit">Rejeter</button>
                                </form>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</main>
</body>
</html>
