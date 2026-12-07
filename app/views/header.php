<header>
    <h1>T411</h1>
    <nav>
        <ul>
            <li><a href="/">Liste des torrents</a></li>
            <?php if (!empty($user)): ?>
                <li><a href="/torrents/create">Ajouter un torrent</a></li>
                <li>Connecté : <?= htmlspecialchars($user['username']) ?> (<?= htmlspecialchars($user['role']) ?>)</li>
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