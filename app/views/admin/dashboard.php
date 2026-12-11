<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard administrateur | T411</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
    <script src="/assets/js/chartJs/chart.umd.min.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>" defer></script>
    <script src="/assets/js/admin-dashboard.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>
<body>
<?php include(__DIR__ . '/../header.php'); ?>
<main class="admin-dashboard">
    <div class="dashboard-heading">
        <div>
            <h1>Tableau de bord</h1>
            <p class="dashboard-subtitle">Vue d’ensemble de l’activité de T411.</p>
        </div>
        <form class="dashboard-period" method="get" action="/admin/dashboard">
            <label for="dashboard-period">Période</label>
            <select id="dashboard-period" name="period">
                <option value="7" <?= $periodDays === 7 ? 'selected' : '' ?>>7 derniers jours</option>
                <option value="30" <?= $periodDays === 30 ? 'selected' : '' ?>>30 derniers jours</option>
                <option value="90" <?= $periodDays === 90 ? 'selected' : '' ?>>90 derniers jours</option>
            </select>
            <button type="submit">Appliquer</button>
        </form>
    </div>

    <section class="dashboard-stats" aria-label="Indicateurs clés">
        <article class="dashboard-stat-card">
            <span class="dashboard-stat-icon"><img src="/assets/icons/people.svg" alt="" aria-hidden="true"></span>
            <div>
                <p>Membres actifs</p>
                <strong><?= number_format($dashboard['active_users'], 0, ',', ' ') ?></strong>
                <small>+<?= number_format($dashboard['new_users'], 0, ',', ' ') ?> sur <?= htmlspecialchars($periodLabel, ENT_QUOTES, 'UTF-8') ?></small>
            </div>
        </article>
        <article class="dashboard-stat-card">
            <span class="dashboard-stat-icon"><img src="/assets/icons/cloud-check.svg" alt="" aria-hidden="true"></span>
            <div>
                <p>Torrents publiés</p>
                <strong><?= number_format($dashboard['published_torrents'], 0, ',', ' ') ?></strong>
                <small>+<?= number_format($dashboard['new_torrents'], 0, ',', ' ') ?> ajoutés sur la période</small>
            </div>
        </article>
        <article class="dashboard-stat-card">
            <span class="dashboard-stat-icon"><img src="/assets/icons/cloud-arrow-down.svg" alt="" aria-hidden="true"></span>
            <div>
                <p>Téléchargements enregistrés</p>
                <strong><?= number_format($dashboard['downloads'], 0, ',', ' ') ?></strong>
                <small>Sur <?= htmlspecialchars($periodLabel, ENT_QUOTES, 'UTF-8') ?></small>
            </div>
        </article>
        <a class="dashboard-stat-card dashboard-stat-pending" href="/admin/torrents/pending">
            <span class="dashboard-stat-icon"><img src="/assets/icons/hourglass-split.svg" alt="" aria-hidden="true"></span>
            <div>
                <p>À modérer</p>
                <strong><?= number_format($dashboard['pending_torrents'], 0, ',', ' ') ?></strong>
                <small>Ouvrir la file de modération</small>
            </div>
        </a>
    </section>

    <section class="dashboard-alert <?= $dashboard['pending_torrents'] > 0 ? 'is-pending' : 'is-clear' ?>" role="status">
        <span class="dashboard-alert-icon" aria-hidden="true"><?= $dashboard['pending_torrents'] > 0 ? '!' : '✓' ?></span>
        <div>
            <strong><?= $dashboard['pending_torrents'] > 0 ? 'Modération requise' : 'Aucune modération en attente' ?></strong>
            <p>
                <?php if ($dashboard['pending_torrents'] > 0): ?>
                    <?= number_format($dashboard['pending_torrents'], 0, ',', ' ') ?> torrent(s) attendent une décision.
                    <a href="/admin/torrents/pending">Examiner les torrents</a>
                <?php else: ?>
                    La file de modération est à jour.
                <?php endif; ?>
            </p>
        </div>
    </section>

    <div class="dashboard-content-grid">
        <section class="dashboard-panel dashboard-activity">
            <div class="dashboard-panel-heading">
                <div>
                    <h2>Activité des téléchargements</h2>
                    <p><?= htmlspecialchars($periodLabel, ENT_QUOTES, 'UTF-8') ?><?= $periodDays === 7 ? ' · par jour' : ' · par semaine' ?></p>
                </div>
            </div>
            <div class="dashboard-chart-wrap">
                <canvas
                    class="dashboard-chart"
                    data-labels="<?= htmlspecialchars(json_encode(array_column($dashboard['activity'], 'label'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>"
                    data-values="<?= htmlspecialchars(json_encode(array_column($dashboard['activity'], 'downloads')), ENT_QUOTES, 'UTF-8') ?>"
                    role="img"
                    aria-label="Téléchargements enregistrés sur la période"
                ></canvas>
            </div>
            <?php if ($dashboard['downloads'] === 0): ?>
                <p class="dashboard-chart-empty">Aucun téléchargement enregistré sur cette période.</p>
            <?php endif; ?>
        </section>

        <section class="dashboard-panel dashboard-shortcuts">
            <div class="dashboard-panel-heading">
                <div>
                    <h2>Raccourcis</h2>
                    <p>Actions d’administration</p>
                </div>
            </div>
            <a href="/admin/torrents/pending">
                <img src="/assets/icons/shield-check.svg" alt="" aria-hidden="true">
                <span>Modérer les torrents</span>
                <strong><?= number_format($dashboard['pending_torrents'], 0, ',', ' ') ?></strong>
            </a>
            <a href="/admin/torrents/deleted">
                <img src="/assets/icons/trash3.svg" alt="" aria-hidden="true">
                <span>Gérer les torrents supprimés</span>
                <span aria-hidden="true">→</span>
            </a>
            <a href="/admin/journal">
                <img src="/assets/icons/journal-text.svg" alt="" aria-hidden="true">
                <span>Consulter le journal d’audit</span>
                <span aria-hidden="true">→</span>
            </a>
            <a href="/torrents/create">
                <img src="/assets/icons/cloud-arrow-up.svg" alt="" aria-hidden="true">
                <span>Ajouter un torrent</span>
                <span aria-hidden="true">→</span>
            </a>
            <a href="/">
                <img src="/assets/icons/house-door.svg" alt="" aria-hidden="true">
                <span>Voir le catalogue</span>
                <span aria-hidden="true">→</span>
            </a>
        </section>
    </div>

    <section class="dashboard-panel dashboard-recent">
        <div class="dashboard-panel-heading">
            <div>
                <h2>Derniers torrents ajoutés</h2>
                <p>Dernières soumissions, tous statuts confondus.</p>
            </div>
            <a href="/admin/torrents/pending">Ouvrir la modération <span aria-hidden="true">→</span></a>
        </div>
        <?php if (empty($dashboard['recent_torrents'])): ?>
            <div class="dashboard-empty">
                <p>Aucun torrent n’a encore été ajouté.</p>
                <a href="/torrents/create">Ajouter le premier torrent</a>
            </div>
        <?php else: ?>
            <div class="torrent-table-wrap">
                <table class="torrent-table dashboard-table">
                    <thead>
                        <tr>
                            <th>Torrent</th>
                            <th>Catégorie</th>
                            <th>Auteur</th>
                            <th>Ajouté le</th>
                            <th>Statut</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dashboard['recent_torrents'] as $torrent): ?>
                            <tr>
                                <td><a href="/torrents/<?= (int) $torrent['id'] ?>"><?= htmlspecialchars($torrent['title'], ENT_QUOTES, 'UTF-8') ?></a></td>
                                <td><?= htmlspecialchars($torrent['category_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($torrent['username'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($torrent['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="dashboard-status" data-status="<?= htmlspecialchars($torrent['status_name'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($torrent['status_name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td><a class="dashboard-view-link" href="/torrents/<?= (int) $torrent['id'] ?>">Voir</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
