<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0a1018">
    <title>Journal d’audit | T411</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
<?php include(__DIR__ . '/../header.php'); ?>
<main class="admin-dashboard">
    <div class="dashboard-heading">
        <div>
            <h1>Journal des actions sensibles</h1>
            <p class="dashboard-subtitle"><?= number_format($logs['total'], 0, ',', ' ') ?> événement(s) enregistré(s)</p>
        </div>
    </div>

    <?php if ($errors): ?>
        <div class="audit-errors" role="alert">
            <?php foreach ($errors as $error): ?>
                <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <section class="dashboard-panel audit-panel">
        <form class="audit-filters" method="get" action="/admin/journal">
            <label>
                Action
                <select name="action">
                    <option value="">Toutes les actions</option>
                    <?php foreach ($actionLabels as $action => $label): ?>
                        <option value="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>" <?= $filters['action'] === $action ? 'selected' : '' ?>>
                            <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Utilisateur
                <input type="search" name="user" maxlength="100" value="<?= htmlspecialchars($filters['user'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Nom d’utilisateur">
            </label>
            <label>
                Du
                <input type="date" name="from" value="<?= htmlspecialchars($filters['from'], ENT_QUOTES, 'UTF-8') ?>">
            </label>
            <label>
                Au
                <input type="date" name="to" value="<?= htmlspecialchars($filters['to'], ENT_QUOTES, 'UTF-8') ?>">
            </label>
            <button type="submit">Filtrer</button>
            <a class="audit-reset" href="/admin/journal">Effacer</a>
        </form>

        <?php if (!$logs['items']): ?>
            <p class="audit-empty">Aucune action ne correspond aux filtres.</p>
        <?php else: ?>
            <div class="torrent-table-wrap">
                <table class="torrent-table audit-table">
                    <thead>
                        <tr>
                            <th>Date et heure (UTC)</th>
                            <th>Action</th>
                            <th>Initiée par</th>
                            <th>Cible</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs['items'] as $entry): ?>
                            <tr>
                                <td><?= htmlspecialchars($entry['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($actionLabels[$entry['action']] ?? $entry['action'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($entry['actor_username'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <?php if ($entry['target_username'] !== null): ?>
                                        <?= htmlspecialchars($entry['target_username'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php elseif ($entry['target_label'] !== null): ?>
                                        <?= htmlspecialchars($entry['target_label'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php else: ?>
                                        <?= $entry['target_type'] === 'torrent' ? 'Torrent' : '—' ?>
                                    <?php endif; ?>
                                    <?php if ($entry['target_type'] === 'torrent' && $entry['target_label'] !== null): ?>
                                        <span> — <?= htmlspecialchars($entry['target_label'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                    <?php if ($entry['target_id'] !== null): ?>
                                        <small>#<?= (int) $entry['target_id'] ?></small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if ($logs['pages'] > 1): ?>
            <nav class="audit-pagination" aria-label="Pagination du journal">
                <?php if ($logs['page'] > 1): ?>
                    <?php $previousQuery = $filters; $previousQuery['page'] = $logs['page'] - 1; ?>
                    <a href="/admin/journal?<?= htmlspecialchars(http_build_query($previousQuery), ENT_QUOTES, 'UTF-8') ?>">Précédent</a>
                <?php endif; ?>
                <span>Page <?= (int) $logs['page'] ?> sur <?= (int) $logs['pages'] ?></span>
                <?php if ($logs['page'] < $logs['pages']): ?>
                    <?php $nextQuery = $filters; $nextQuery['page'] = $logs['page'] + 1; ?>
                    <a href="/admin/journal?<?= htmlspecialchars(http_build_query($nextQuery), ENT_QUOTES, 'UTF-8') ?>">Suivant</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
