<?php
$statusLabels = [
    'pending' => 'En attente',
    'published' => 'Publié',
    'rejected' => 'Rejeté',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($torrent['title'], ENT_QUOTES, 'UTF-8') ?> | T411</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
<?php include(__DIR__ . '/../header.php'); ?>
<main class="torrent-detail-page">
    <nav class="breadcrumbs" aria-label="Fil d’Ariane">
        <a href="/">Accueil</a>
        <span aria-hidden="true">/</span>
        <a href="/">Torrents</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page"><?= htmlspecialchars($torrent['title'], ENT_QUOTES, 'UTF-8') ?></span>
    </nav>

    <?php if (!empty($message)): ?>
        <p class="torrent-detail-message" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <section class="torrent-detail-hero">
        <?php if (!empty($torrent['image_path'])): ?>
            <img class="torrent-detail-poster" src="<?= htmlspecialchars($torrent['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="Illustration de <?= htmlspecialchars($torrent['title'], ENT_QUOTES, 'UTF-8') ?>">
        <?php else: ?>
            <span class="torrent-detail-poster torrent-detail-placeholder" aria-hidden="true">
                <img src="/assets/icons/file-earmark-arrow-down.svg" alt="">
            </span>
        <?php endif; ?>

        <div class="torrent-detail-heading">
            <h1><?= htmlspecialchars($torrent['title'], ENT_QUOTES, 'UTF-8') ?></h1>
            <div class="torrent-detail-badges">
                <span class="torrent-detail-category"><?= htmlspecialchars($torrent['category_name'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="torrent-detail-status" data-status="<?= htmlspecialchars($torrent['status_name'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($torrent['status_name'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <p class="torrent-detail-byline">
                Publié par <strong><?= htmlspecialchars($torrent['username'], ENT_QUOTES, 'UTF-8') ?></strong>
                <span aria-hidden="true">·</span>
                <time><?= htmlspecialchars($torrent['created_at'], ENT_QUOTES, 'UTF-8') ?></time>
            </p>
        </div>

        <div class="torrent-detail-actions">
            <?php if (!empty($torrent['torrent_file_path'])): ?>
                <a class="torrent-detail-download" href="/torrents/<?= (int) $torrent['id'] ?>/download">
                    <img src="/assets/icons/cloud-arrow-down.svg" alt="" aria-hidden="true">
                    Télécharger
                </a>
            <?php endif; ?>
            <?php if ($canManage): ?>
                <a class="torrent-detail-edit" href="/torrents/<?= (int) $torrent['id'] ?>/edit">Modifier</a>
            <?php endif; ?>
        </div>
    </section>

    <?php if (($torrent['status_name'] ?? '') !== 'published'): ?>
        <div class="torrent-detail-notice" role="status">
            Ce torrent n’est pas encore publié. Son téléchargement est réservé à son propriétaire et aux administrateurs.
        </div>
    <?php endif; ?>

    <div class="torrent-detail-stats">
        <article class="torrent-detail-stat">
            <img src="/assets/icons/hdd-stack.svg" alt="" aria-hidden="true">
            <div><span>Taille</span><strong><?= htmlspecialchars($torrent['formatted_file_size'], ENT_QUOTES, 'UTF-8') ?></strong></div>
        </article>
        <article class="torrent-detail-stat">
            <img src="/assets/icons/people.svg" alt="" aria-hidden="true">
            <div><span>Seeders</span><strong><?= (int) $torrent['seeders'] ?></strong></div>
        </article>
        <article class="torrent-detail-stat">
            <img src="/assets/icons/person.svg" alt="" aria-hidden="true">
            <div><span>Leechers</span><strong><?= (int) $torrent['leechers'] ?></strong></div>
        </article>
    </div>

    <div class="torrent-detail-grid">
        <section class="torrent-detail-section">
            <h2>Description</h2>
            <?php if (trim((string) ($torrent['description'] ?? '')) !== ''): ?>
                <div class="torrent-detail-description"><?= nl2br(htmlspecialchars($torrent['description'], ENT_QUOTES, 'UTF-8')) ?></div>
            <?php else: ?>
                <p class="torrent-detail-muted">Aucune description n’a été ajoutée.</p>
            <?php endif; ?>
        </section>

        <aside class="torrent-detail-section torrent-detail-files">
            <h2>Fichier torrent</h2>
            <?php if (!empty($torrent['torrent_file_path'])): ?>
                <div class="torrent-detail-file">
                    <img src="/assets/icons/file-earmark-arrow-down.svg" alt="" aria-hidden="true">
                    <div>
                        <strong><?= htmlspecialchars(($torrent['file_name'] ?? 'torrent') . '.torrent', ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                </div>
            <?php else: ?>
                <p class="torrent-detail-muted">Aucun fichier torrent n’est disponible.</p>
            <?php endif; ?>

            <dl class="torrent-detail-meta">
                <dt>Catégorie</dt>
                <dd><?= htmlspecialchars($torrent['category_name'], ENT_QUOTES, 'UTF-8') ?></dd>
                <dt>Nom du fichier</dt>
                <dd><?= htmlspecialchars($torrent['file_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></dd>
            </dl>
        </aside>
    </div>

    <section class="torrent-detail-section torrent-status-history">
        <h2>Historique des statuts</h2>
        <?php if ($statusHistory): ?>
            <ol class="torrent-status-history-list">
                <?php foreach ($statusHistory as $event): ?>
                    <li class="torrent-status-history-event">
                        <p>
                            <span><?= htmlspecialchars($statusLabels[$event['old_status']] ?? $event['old_status'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span aria-hidden="true">&rarr;</span>
                            <strong><?= htmlspecialchars($statusLabels[$event['new_status']] ?? $event['new_status'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </p>
                        <div>
                            Par <strong><?= htmlspecialchars($event['actor_username'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <span aria-hidden="true">·</span>
                            <time><?= htmlspecialchars($event['changed_at'], ENT_QUOTES, 'UTF-8') ?></time>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php else: ?>
            <p class="torrent-detail-muted">Aucun changement de statut enregistré.</p>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
