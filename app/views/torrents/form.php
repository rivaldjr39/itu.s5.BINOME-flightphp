<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des torrents</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
<?php include(__DIR__ . '/../header.php'); ?>

<main>
    <h2><?= $editing ? 'Modifier le torrent' : 'Créer un torrent' ?></h2>

    <?php if (!empty($errors)) { ?>
        <div>
            <strong>Veuillez corriger les erreurs :</strong>
            <ul>
                <?php foreach ($errors as $error) { ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php } ?>
            </ul>
        </div>
    <?php } ?>

    <form method="post" action="<?= $editing ? '/torrents/' . (int) $torrent['id'] . '/update' : '/torrents' ?>">
        <label>
            Titre
            <input type="text" name="title" required value="<?= htmlspecialchars($torrent['title'] ?? '') ?>">
        </label>

        <label>
            Description
            <textarea name="description"><?= htmlspecialchars($torrent['description'] ?? '') ?></textarea>
        </label>

        <label>
            Utilisateur
            <select name="user_id" required>
                <option value="">Choisir un utilisateur</option>
                <?php foreach ($users as $user) { ?>
                    <option value="<?= (int) $user['id'] ?>" <?= (int) ($torrent['user_id'] ?? 0) === (int) $user['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($user['username']) ?>
                    </option>
                <?php } ?>
            </select>
        </label>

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
            Nom du fichier
            <input type="text" name="file_name" value="<?= htmlspecialchars($torrent['file_name'] ?? '') ?>">
        </label>

        <label>
            Taille (octets)
            <input type="number" name="file_size" min="0" value="<?= (int) ($torrent['file_size'] ?? 0) ?>">
        </label>

        <label>
            Seeders
            <input type="number" name="seeders" min="0" value="<?= (int) ($torrent['seeders'] ?? 0) ?>">
        </label>

        <label>
            Leechers
            <input type="number" name="leechers" min="0" value="<?= (int) ($torrent['leechers'] ?? 0) ?>">
        </label>

        <label>
            Statut
            <select name="status_id" required>
                <option value="">Choisir un statut</option>
                <?php foreach ($statuses as $status) { ?>
                    <option value="<?= (int) $status['id'] ?>" <?= (int) ($torrent['status_id'] ?? 0) === (int) $status['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($status['name']) ?>
                    </option>
                <?php } ?>
            </select>
        </label>

        <button type="submit"><?= $editing ? 'Enregistrer les modifications' : 'Créer le torrent' ?></button>
    </form>
</main>

</body>
</html>
