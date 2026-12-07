<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>T411</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
<?php include(__DIR__ . '/../header.php'); ?>
<main>
    <h2><?= htmlspecialchars($torrent['title']) ?></h2>

    <?php if (!empty($message)) { ?>
        <p><?= htmlspecialchars($message) ?></p>
    <?php } ?>

    <p><?= nl2br(htmlspecialchars($torrent['description'] ?? '')) ?></p>
    <?php if (!empty($torrent['image_path'])) { ?>
        <p><img src="<?= htmlspecialchars($torrent['image_path']) ?>" alt="Image de <?= htmlspecialchars($torrent['title']) ?>" style="max-width: 480px; height: auto;"></p>
    <?php } ?>
    <dl>
        <dt>Catégorie</dt>
        <dd><?= htmlspecialchars($torrent['category_name']) ?></dd>
        <dt>Auteur</dt>
        <dd><?= htmlspecialchars($torrent['username']) ?></dd>
        <dt>Nom du fichier</dt>
        <dd><?= htmlspecialchars($torrent['file_name'] ?? '') ?></dd>
        <?php if (!empty($torrent['torrent_file_path'])) { ?>
            <dt>Fichier torrent</dt>
            <dd><a href="/torrents/<?= (int) $torrent['id'] ?>/download"><?= htmlspecialchars(($torrent['file_name'] ?? 'Télécharger') . '.torrent') ?></a></dd>
        <?php } ?>
        <dt>Taille</dt>
        <dd><?= htmlspecialchars($torrent['formatted_file_size']) ?></dd>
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
