<?php include(__DIR__ . '/../header.php'); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des torrents</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
<main>
    <h2><?= htmlspecialchars($torrent['title']) ?></h2>

    <?php if (!empty($message)) { ?>
        <p><?= htmlspecialchars($message) ?></p>
    <?php } ?>

    <p><?= nl2br(htmlspecialchars($torrent['description'] ?? '')) ?></p>
    <dl>
        <dt>Catégorie</dt>
        <dd><?= htmlspecialchars($torrent['category_name']) ?></dd>
        <dt>Auteur</dt>
        <dd><?= htmlspecialchars($torrent['username']) ?></dd>
        <dt>Nom du fichier</dt>
        <dd><?= htmlspecialchars($torrent['file_name'] ?? '') ?></dd>
        <dt>Taille</dt>
        <dd><?= (int) $torrent['file_size'] ?> octets</dd>
        <dt>Seeders / Leechers</dt>
        <dd><?= (int) $torrent['seeders'] ?> / <?= (int) $torrent['leechers'] ?></dd>
        <dt>Statut</dt>
        <dd><?= htmlspecialchars($torrent['status_name']) ?></dd>
    </dl>

    <p>
        <?php if ($canManage): ?><a href="/torrents/<?= (int) $torrent['id'] ?>/edit">Modifier</a><?php endif; ?>
        <a href="/">Retour à la liste</a>
    </p>
</main>
</body>
</html>
