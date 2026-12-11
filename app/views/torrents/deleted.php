<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0a1018">
    <title>Torrents supprimés | T411</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
<?php include(__DIR__ . '/../header.php'); ?>
<main class="admin-dashboard">
    <div class="dashboard-heading">
        <div>
            <h1>Corbeille des torrents</h1>
            <p class="dashboard-subtitle">La suppression définitive retire aussi les fichiers associés et ne peut pas être annulée.</p>
        </div>
    </div>

    <?php if (!empty($message)): ?>
        <p class="torrent-list-message" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if (!$torrents): ?>
        <section class="dashboard-panel audit-empty">Aucun torrent supprimé à traiter.</section>
    <?php else: ?>
        <section class="dashboard-panel">
            <div class="torrent-table-wrap">
                <table class="torrent-table">
                    <thead>
                        <tr>
                            <th>Torrent</th>
                            <th>Auteur</th>
                            <th>Supprimé le (UTC)</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($torrents as $torrent): ?>
                            <tr>
                                <td><?= htmlspecialchars($torrent['title'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($torrent['username'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($torrent['deleted_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <form class="inline-form" method="post" action="/admin/torrents/<?= (int) $torrent['id'] ?>/restore">
                                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit">Restaurer</button>
                                    </form>
                                    <form class="inline-form" method="post" action="/admin/torrents/<?= (int) $torrent['id'] ?>/permanently-delete" data-confirm="Supprimer définitivement ce torrent et ses fichiers ? Cette action est irréversible.">
                                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit">Supprimer définitivement</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
