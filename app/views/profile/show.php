<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon profil | T411</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
<?php include(__DIR__ . '/../header.php'); ?>
<main class="profile-page">
    <section class="profile-hero">
        <div class="profile-identity">
            <span class="profile-avatar" aria-hidden="true">
                <img src="/assets/icons/person-circle.svg" alt="">
            </span>
            <div>
                <h1><?= htmlspecialchars($profile['username'], ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="profile-email"><?= htmlspecialchars($profile['email'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>
        <a class="profile-upload-button" href="/torrents/create">
            <img src="/assets/icons/cloud-arrow-up.svg" alt="" aria-hidden="true">
            Publier un torrent
        </a>
    </section>

    <div class="profile-stats" aria-label="Statistiques de transfert">
        <article class="profile-stat">
            <span class="profile-stat-icon"><img src="/assets/icons/cloud-arrow-up.svg" alt="" aria-hidden="true"></span>
            <div>
                <p>Upload total</p>
                <strong><?= htmlspecialchars($profile['formatted_uploaded_bytes'], ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
        </article>
        <article class="profile-stat">
            <span class="profile-stat-icon"><img src="/assets/icons/cloud-arrow-down.svg" alt="" aria-hidden="true"></span>
            <div>
                <p>Téléchargé</p>
                <strong><?= htmlspecialchars($profile['formatted_downloaded_bytes'], ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
        </article>
        <article class="profile-stat">
            <span class="profile-stat-icon"><img src="/assets/icons/speedometer2.svg" alt="" aria-hidden="true"></span>
            <div>
                <p>Ratio</p>
                <strong><?= htmlspecialchars($profile['formatted_ratio'], ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
        </article>
    </div>

    <section class="profile-section profile-account">
        <div class="profile-account-heading">
            <h2>Informations du compte</h2>
            <p>Membre depuis <?= htmlspecialchars($profile['created_at'], ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <span class="profile-role"><?= htmlspecialchars($profile['role_label'], ENT_QUOTES, 'UTF-8') ?></span>
        <?php if (!empty($message)): ?>
            <p class="profile-success" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
            <div class="form-errors" role="alert">
                <?= htmlspecialchars(implode(' ', $errors), ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>
        <form class="profile-edit-form" method="post" action="/profile/update">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <div class="profile-edit-fields">
                <label for="profile-username">Nom d’utilisateur</label>
                <input id="profile-username" type="text" name="username" autocomplete="username" required minlength="3" maxlength="50" value="<?= htmlspecialchars($profileValues['username'], ENT_QUOTES, 'UTF-8') ?>">
                <label for="profile-email">Adresse e-mail</label>
                <input id="profile-email" type="email" name="email" autocomplete="email" required value="<?= htmlspecialchars($profileValues['email'], ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <?php if (!empty($profile['pending_email'])): ?>
                <p class="profile-success" role="status">
                    Confirmation en attente pour
                    <strong><?= htmlspecialchars($profile['pending_email'], ENT_QUOTES, 'UTF-8') ?></strong>.
                    Votre adresse actuelle reste active jusqu’à confirmation.
                </p>
            <?php endif; ?>
            <button class="profile-save" type="submit">Enregistrer les modifications</button>
        </form>
    </section>

    <section class="profile-section">
        <div class="profile-section-heading">
            <div>
                <h2>Mes torrents</h2>
                <p>Gérez vos uploads et consultez leur statut.</p>
            </div>
            <span class="profile-count"><?= count($uploads) ?></span>
        </div>
        <?php if (empty($uploads)): ?>
            <div class="profile-empty">
                <img src="/assets/icons/cloud-arrow-up.svg" alt="" aria-hidden="true">
                <p>Vous n’avez pas encore ajouté de torrent.</p>
                <a href="/torrents/create">Publier votre premier torrent</a>
            </div>
        <?php else: ?>
            <div class="torrent-table-wrap">
                <table class="torrent-table profile-table">
                    <thead>
                        <tr>
                            <th>Titre</th>
                            <th>Catégorie</th>
                            <th>Taille</th>
                            <th>Statut</th>
                            <th>Ajouté le</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($uploadPreview as $torrent): ?>
                            <tr>
                                <td><a href="/torrents/<?= (int) $torrent['id'] ?>"><?= htmlspecialchars($torrent['title'], ENT_QUOTES, 'UTF-8') ?></a></td>
                                <td><?= htmlspecialchars($torrent['category_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($torrent['formatted_file_size'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="profile-status"><?= htmlspecialchars($torrent['status_name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td><?= htmlspecialchars($torrent['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <div class="profile-actions">
                                        <a class="profile-edit" href="/torrents/<?= (int) $torrent['id'] ?>/edit">Modifier</a>
                                        <form method="post" action="/torrents/<?= (int) $torrent['id'] ?>/delete" data-confirm="Supprimer ce torrent ?">
                                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                            <button class="profile-delete" type="submit">Supprimer</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (!empty($moreUploads)): ?>
                <details class="profile-more">
                    <summary>Voir plus (<?= count($moreUploads) ?>)</summary>
                    <div class="torrent-table-wrap">
                        <table class="torrent-table profile-table">
                            <thead>
                                <tr>
                                    <th>Titre</th>
                                    <th>Catégorie</th>
                                    <th>Taille</th>
                                    <th>Statut</th>
                                    <th>Ajouté le</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($moreUploads as $torrent): ?>
                                    <tr>
                                        <td><a href="/torrents/<?= (int) $torrent['id'] ?>"><?= htmlspecialchars($torrent['title'], ENT_QUOTES, 'UTF-8') ?></a></td>
                                        <td><?= htmlspecialchars($torrent['category_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($torrent['formatted_file_size'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><span class="profile-status"><?= htmlspecialchars($torrent['status_name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td><?= htmlspecialchars($torrent['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <div class="profile-actions">
                                                <a class="profile-edit" href="/torrents/<?= (int) $torrent['id'] ?>/edit">Modifier</a>
                                                <form method="post" action="/torrents/<?= (int) $torrent['id'] ?>/delete" data-confirm="Supprimer ce torrent ?">
                                                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                                                    <button class="profile-delete" type="submit">Supprimer</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </details>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <section class="profile-section">
        <div class="profile-section-heading">
            <div>
                <h2>Mes téléchargements</h2>
                <p>Retrouvez les torrents téléchargés avec votre compte.</p>
            </div>
            <span class="profile-count"><?= count($downloads) ?></span>
        </div>
        <?php if (empty($downloads)): ?>
            <div class="profile-empty">
                <img src="/assets/icons/cloud-arrow-down.svg" alt="" aria-hidden="true">
                <p>Vous n’avez pas encore téléchargé de torrent.</p>
                <a href="/">Parcourir les torrents</a>
            </div>
        <?php else: ?>
            <div class="torrent-table-wrap">
                <table class="torrent-table profile-download-table">
                    <thead>
                        <tr>
                            <th>Titre</th>
                            <th>Taille</th>
                            <th>Téléchargé le</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($downloadPreview as $torrent): ?>
                            <tr>
                                <td><a href="/torrents/<?= (int) $torrent['id'] ?>"><?= htmlspecialchars($torrent['title'], ENT_QUOTES, 'UTF-8') ?></a></td>
                                <td><?= htmlspecialchars($torrent['formatted_file_size'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($torrent['downloaded_at'], ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (!empty($moreDownloads)): ?>
                <details class="profile-more">
                    <summary>Voir plus (<?= count($moreDownloads) ?>)</summary>
                    <div class="torrent-table-wrap">
                        <table class="torrent-table profile-download-table">
                            <thead>
                                <tr>
                                    <th>Titre</th>
                                    <th>Taille</th>
                                    <th>Téléchargé le</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($moreDownloads as $torrent): ?>
                                    <tr>
                                        <td><a href="/torrents/<?= (int) $torrent['id'] ?>"><?= htmlspecialchars($torrent['title'], ENT_QUOTES, 'UTF-8') ?></a></td>
                                        <td><?= htmlspecialchars($torrent['formatted_file_size'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($torrent['downloaded_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </details>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
