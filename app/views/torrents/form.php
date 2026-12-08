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
    <nav class="breadcrumbs" aria-label="Fil d’Ariane">
        <a href="/">Accueil</a>
        <span aria-hidden="true">/</span>
        <a href="/">Torrents</a>
        <span aria-hidden="true">/</span>
        <?php if ($editing): ?>
            <a href="/torrents/<?= (int) $torrent['id'] ?>"><?= htmlspecialchars($torrent['title'] ?? 'Torrent', ENT_QUOTES, 'UTF-8') ?></a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">Modifier</span>
        <?php else: ?>
            <span aria-current="page">Envoyer un torrent</span>
        <?php endif; ?>
    </nav>

    <h2><?= $editing ? 'Modifier le torrent' : 'Envoyer un torrent' ?></h2>

    <?php if (!empty($errors)) { ?>
        <div class="form-errors">
            <strong>Veuillez corriger les erreurs :</strong>
            <ul>
                <?php foreach ($errors as $error) { ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php } ?>
            </ul>
        </div>
    <?php } ?>

    <form class="torrent-form" method="post" enctype="multipart/form-data" action="<?= $editing ? '/torrents/' . (int) $torrent['id'] . '/update' : '/torrents' ?>">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
        <label>
            Titre
            <input type="text" name="title" required value="<?= htmlspecialchars($torrent['title'] ?? '') ?>">
        </label>

        <label>
            Description
            <textarea name="description"><?= htmlspecialchars($torrent['description'] ?? '') ?></textarea>
        </label>

        <label>
            Nom du fichier (sans extension)
            <input type="text" name="file_name" required maxlength="80" value="<?= htmlspecialchars($torrent['file_name'] ?? '') ?>">
        </label>

        <label>
            Taille du contenu (octets)
            <?php
                $fileSizeInput = isset($_POST['file_size'])
                    ? (string) $_POST['file_size']
                    : (string) ($torrent['file_size'] ?? 0);
            ?>
            <input type="number" name="file_size" min="0" step="any" required value="<?= htmlspecialchars($fileSizeInput) ?>">
        </label>

        <input type="hidden" name="user_id" value="<?= (int) ($torrent['user_id'] ?: ($user['id'] ?? 0)) ?>">

        <label>
            Catégorie
            <select name="category_id" required>
                <option value="">Choisir une catégorie</option>
                <?php foreach ($categories as $category) { ?>
                    <option value="<?= (int) $category['id'] ?>" <?= (int) ($torrent['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($category['name']) ?>
                    </option>
                <?php } ?>
            </select>
        </label>

        <label>
            Fichier torrent (.torrent) <?= $editing ? '' : '*' ?>
            <input type="file" name="torrent_file" accept=".torrent,application/x-bittorrent" <?= $editing ? '' : 'required' ?>>
        </label>
        <?php if (!empty($torrent['torrent_file_path'])) { ?>
            <p>Fichier actuel : <a href="/torrents/<?= (int) $torrent['id'] ?>/download"><?= htmlspecialchars(($torrent['file_name'] ?? 'torrent') . '.torrent') ?></a></p>
        <?php } ?>

        <label>
            Image (JPG, PNG, GIF ou WebP) <?= $editing ? '' : '*' ?>
            <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp" <?= $editing ? '' : 'required' ?>>
        </label>
        <?php if (!empty($torrent['image_path'])) { ?>
            <p><img class="torrent-image-preview" src="<?= htmlspecialchars($torrent['image_path']) ?>" alt="Image actuelle du torrent"></p>
        <?php } ?>

        <button type="submit"><?= $editing ? 'Enregistrer les modifications' : 'Créer le torrent' ?></button>
    </form>
</main>

</body>
</html>
