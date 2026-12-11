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
    <h2>Liste des torrents</h2>

    <p>Nombre total de torrents : <?= $NbTorrents ?></p>


    <?php if (!empty($message)) { ?>
        <p class="torrent-list-message" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
    <?php } ?>

    <form class="torrent-filters" method="get" action="/">
        <label>
            Recherche
            <input type="search" name="search" value="<?= htmlspecialchars($filters['search']) ?>">
        </label>
        <label>
            Catégorie
            <select name="category_id">
                <option value="0">Toutes les catégories</option>
                <?php foreach ($categories as $category) { ?>
                    <option value="<?= (int) $category['id'] ?>" <?= (int) $filters['category_id'] === (int) $category['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($category['name']) ?>
                    </option>
                <?php } ?>
            </select>
        </label>
        <label>
            Trier par
            <select name="sort">
                <option value="created_at" <?= $filters['sort'] === 'created_at' ? 'selected' : '' ?>>Date d’ajout</option>
                <option value="title" <?= $filters['sort'] === 'title' ? 'selected' : '' ?>>Titre</option>
                <option value="file_size" <?= $filters['sort'] === 'file_size' ? 'selected' : '' ?>>Taille</option>
                <option value="seeders" <?= $filters['sort'] === 'seeders' ? 'selected' : '' ?>>Seeders</option>
                <option value="leechers" <?= $filters['sort'] === 'leechers' ? 'selected' : '' ?>>Leechers</option>
            </select>
        </label>
        <label>
            Ordre
            <select name="direction">
                <option value="desc" <?= $filters['direction'] === 'desc' ? 'selected' : '' ?>>Décroissant</option>
                <option value="asc" <?= $filters['direction'] === 'asc' ? 'selected' : '' ?>>Croissant</option>
            </select>
        </label>
        <button type="submit">Rechercher</button>
    </form>

    <?php if (empty($result['items'])) { ?>
        <p>Aucun torrent trouvé.</p>
    <?php } else { ?>
        <div class="torrent-table-wrap">
        <table class="torrent-table">
            <thead>
                <tr>
                    <th>Titre</th>
                    <th>Catégorie</th>
                    <th>Auteur</th>
                    <th>Statut</th>
                    <th>Seeders</th>
                    <th>Leechers</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($result['items'] as $torrent) { ?>
                    <tr>
                        <td><?= htmlspecialchars($torrent['title']) ?></td>
                        <td><?= htmlspecialchars($torrent['category_name']) ?></td>
                        <td><?= htmlspecialchars($torrent['username']) ?></td>
                        <td><?= htmlspecialchars($torrent['status_name']) ?></td>
                        <td><?= (int) $torrent['seeders'] ?></td>
                        <td><?= (int) $torrent['leechers'] ?></td>
                        <td>
                            <div class="torrent-row-actions">
                            <a class="torrent-row-action torrent-row-detail" href="/torrents/<?= (int) $torrent['id'] ?>">
                                <img src="/assets/icons/eye.svg" alt="" aria-hidden="true">
                            </a>
                            <?php if (!empty($user) && ($user['role'] ?? '') === 'admin'): ?>
                                <a class="torrent-row-action torrent-row-edit" href="/torrents/<?= (int) $torrent['id'] ?>/edit">
                                    <img src="/assets/icons/pencil-square.svg" alt="" aria-hidden="true">
                                </a>
                                <form method="post" action="/torrents/<?= (int) $torrent['id'] ?>/delete" data-confirm="Supprimer ce torrent ?">
                                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
                                    <button class="torrent-row-action torrent-row-delete" type="submit">
                                        <img src="/assets/icons/trash3.svg" alt="" aria-hidden="true">
                                    </button>
                                </form>
                            <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
        </div>

        <?php if ($result['pages'] > 1) { ?>
            <nav aria-label="Pagination">
                <?php for ($page = 1; $page <= $result['pages']; $page++) { ?>
                    <a href="?<?= htmlspecialchars(http_build_query([
                        'search' => $filters['search'],
                        'category_id' => $filters['category_id'],
                        'sort' => $filters['sort'],
                        'direction' => $filters['direction'],
                        'page' => $page,
                    ]), ENT_QUOTES, 'UTF-8') ?>">
                        <?= $page ?>
                    </a>
                <?php } ?>
            </nav>
        <?php } ?>
    <?php } ?>
</main>
</body>
</html>
