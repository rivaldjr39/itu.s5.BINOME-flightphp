<header>
    <h1>T411</h1>
    <nav>
        <ul>
            <li><a href="/">Liste des torrents</a></li>
            <?php if (!empty($user)): ?>
                <li><a href="/profile">Mon profil</a></li>
                <li><a href="/torrents/create">Ajouter un torrent</a></li>
                <?php if (($user['role'] ?? '') === 'admin'): ?>
                    <li><a href="/admin/torrents/pending">Modération</a></li>
                <?php endif; ?>
                <li>Connecté : <?= htmlspecialchars($user['username']) ?> (<?= htmlspecialchars($user['role']) ?>)</li>
                <?php
                    $uploadedBytes = (int) ($user['uploaded_bytes'] ?? 0);
                    $downloadedBytes = (int) ($user['downloaded_bytes'] ?? 0);
                    $ratio = $downloadedBytes > 0 ? $uploadedBytes / $downloadedBytes : null;
                ?>
                <li>
                    Upload : <?= number_format($uploadedBytes / 1073741824, 2, ',', ' ') ?> Go |
                    Téléchargé : <?= number_format($downloadedBytes / 1073741824, 2, ',', ' ') ?> Go |
                    Ratio : <?= $ratio === null ? ($uploadedBytes > 0 ? '&infin;' : '0,00') : number_format($ratio, 2, ',', ' ') ?>
                </li>
                <li>
                    <form class="inline-form" method="post" action="/logout">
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