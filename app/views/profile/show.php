<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon profil</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
<?php include(__DIR__ . '/../header.php'); ?>
<main>
    <h2>Mon profil</h2>

    <section>
        <h3>Informations du compte</h3>
        <dl>
            <dt>Nom d’utilisateur</dt>
            <dd><?= htmlspecialchars($profile['username']) ?></dd>
            <dt>E-mail</dt>
            <dd><?= htmlspecialchars($profile['email']) ?></dd>
            <dt>Membre depuis</dt>
            <dd><?= htmlspecialchars($profile['created_at']) ?></dd>
            <dt>Upload</dt>
            <dd><?= number_format((int) $profile['uploaded_bytes'] / 1073741824, 2, ',', ' ') ?> Go</dd>
            <dt>Téléchargé</dt>
            <dd><?= number_format((int) $profile['downloaded_bytes'] / 1073741824, 2, ',', ' ') ?> Go</dd>
            <dt>Ratio</dt>
            <dd>
                <?php
                    $uploadedBytes = (int) $profile['uploaded_bytes'];
                    $downloadedBytes = (int) $profile['downloaded_bytes'];
                    $ratio = $downloadedBytes > 0 ? $uploadedBytes / $downloadedBytes : null;
                    echo $ratio === null
                        ? ($uploadedBytes > 0 ? '&infin;' : '0,00')
                        : number_format($ratio, 2, ',', ' ');
                ?>
            </dd>
        </dl>
    </section>

    <section>
        <h3>Mes torrents (uploads)</h3>
        <?php if (empty($uploads)) { ?>
            <p>Vous n’avez pas encore ajouté de torrent.</p>
        <?php } else { ?>
            <div class="torrent-table-wrap">
                <table class="torrent-table">
                    <thead>
                        <tr>
                            <th>Titre</th>
                            <th>Catégorie</th>
                            <th>Taille</th>
                            <th>Statut</th>
                            <th>Ajouté le</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($uploads as $torrent) { ?>
                            <tr>
                                <td><a href="/torrents/<?= (int) $torrent['id'] ?>"><?= htmlspecialchars($torrent['title']) ?></a></td>
                                <td><?= htmlspecialchars($torrent['category_name']) ?></td>
                                <td><?= htmlspecialchars($torrent['formatted_file_size']) ?></td>
                                <td><?= htmlspecialchars($torrent['status_name']) ?></td>
                                <td><?= htmlspecialchars($torrent['created_at']) ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </section>

    <section>
        <h3>Mes téléchargements</h3>
        <?php if (empty($downloads)) { ?>
            <p>Vous n’avez pas encore téléchargé de torrent.</p>
        <?php } else { ?>
            <div class="torrent-table-wrap">
                <table class="torrent-table">
                    <thead>
                        <tr>
                            <th>Titre</th>
                            <th>Taille</th>
                            <th>Téléchargé le</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($downloads as $torrent) { ?>
                            <tr>
                                <td><a href="/torrents/<?= (int) $torrent['id'] ?>"><?= htmlspecialchars($torrent['title']) ?></a></td>
                                <td><?= htmlspecialchars($torrent['formatted_file_size']) ?></td>
                                <td><?= htmlspecialchars($torrent['downloaded_at']) ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </section>
</main>
</body>
</html>
