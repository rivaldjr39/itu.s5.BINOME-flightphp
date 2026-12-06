<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des torrents</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
<header>
    <h1>Gestion des torrents</h1>
    <nav>
        <ul>
            <li><a href="/">Liste des torrents</a></li>
            <?php if (!empty($user)): ?>
                <li><a href="/torrents/create">Ajouter un torrent</a></li>
                <li>Connecté : <?= htmlspecialchars($user['username']) ?> (<?= htmlspecialchars($user['role']) ?>)</li>
                <li>
                    <form method="post" action="/logout" style="display:inline">
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf ?? '') ?>">
                        <button type="submit">Déconnexion</button>
                    </form>
                </li>
            <?php else: ?>
                <li><a href="/login">Connexion</a></li>
                <li><a href="/register">Inscription</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>
</body>
</html>