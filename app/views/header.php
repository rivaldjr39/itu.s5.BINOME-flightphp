<header class="site-header">
    <div class="site-header-inner">
        <a class="brand" href="/">
            <span class="brand-mark"><img src="/assets/icons/cloud-arrow-up.svg" alt="" aria-hidden="true"></span>
            <span class="brand-copy"><strong>T411</strong></span>
        </a>
        <nav class="site-nav">
        <ul>
            <li><a href="/"><img class="nav-icon" src="/assets/icons/house-door.svg" alt="" aria-hidden="true"><span>Torrents</span></a></li>
            <?php if (!empty($user)): ?>
                <li><a href="/torrents/create"><img class="nav-icon" src="/assets/icons/cloud-arrow-up.svg" alt="" aria-hidden="true"><span>Upload</span></a></li>
                <?php if (($user['role'] ?? '') === 'admin'): ?>
                    <li><a href="/admin/dashboard"><img class="nav-icon" src="/assets/icons/speedometer2.svg" alt="" aria-hidden="true"><span>Dashboard</span></a></li>
                    <li><a href="/admin/torrents/pending"><img class="nav-icon" src="/assets/icons/shield-check.svg" alt="" aria-hidden="true"><span>Modération</span></a></li>
                    <li><a href="/admin/torrents/deleted"><img class="nav-icon" src="/assets/icons/trash3.svg" alt="" aria-hidden="true"><span>Corbeille</span></a></li>
                    <li><a href="/admin/journal"><img class="nav-icon" src="/assets/icons/journal-text.svg" alt="" aria-hidden="true"><span>Journal</span></a></li>
                <?php endif; ?>
                <?php
                    $uploadedBytes = (int) ($user['uploaded_bytes'] ?? 0);
                    $downloadedBytes = (int) ($user['downloaded_bytes'] ?? 0);
                    $ratio = $downloadedBytes > 0 ? $uploadedBytes / $downloadedBytes : null;
                ?>
                <li class="account-stats">
                    <span><img class="nav-icon" src="/assets/icons/cloud-arrow-up.svg" alt="" aria-hidden="true"><strong><?= number_format($uploadedBytes / 1073741824, 2, ',', ' ') ?> Go</strong></span>
                    <span><img class="nav-icon" src="/assets/icons/cloud-arrow-down.svg" alt="" aria-hidden="true"><strong><?= number_format($downloadedBytes / 1073741824, 2, ',', ' ') ?> Go</strong></span>
                    <span><img class="nav-icon" src="/assets/icons/speedometer2.svg" alt="" aria-hidden="true"><strong><?= $ratio === null ? ($uploadedBytes > 0 ? '&infin;' : '0,00') : number_format($ratio, 2, ',', ' ') ?></strong></span>
                </li>
                <li class="account-menu">
                    <details class="account-details">
                        <summary class="account-trigger">
                            <img class="nav-icon" src="/assets/icons/person.svg" alt="" aria-hidden="true">
                            <span><?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') ?></span>
                            <img class="nav-icon account-chevron" src="/assets/icons/chevron-down.svg" alt="" aria-hidden="true">
                        </summary>
                        <div class="account-dropdown">
                            <a href="/profile"><img class="nav-icon" src="/assets/icons/person-circle.svg" alt="" aria-hidden="true"><span>Mon profil</span></a>
                            <form class="account-logout-form" method="post" action="/logout">
                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit"><img class="nav-icon" src="/assets/icons/box-arrow-right.svg" alt="" aria-hidden="true"><span>Déconnexion</span></button>
                            </form>
                        </div>
                    </details>
                </li>
            <?php else: ?>
                <li><a href="/login"><img class="nav-icon" src="/assets/icons/box-arrow-in-right.svg" alt="" aria-hidden="true"><span>Connexion</span></a></li>
                <li><a href="/register"><img class="nav-icon" src="/assets/icons/person-add.svg" alt="" aria-hidden="true"><span>Inscription</span></a></li>
            <?php endif; ?>
        </ul>
        </nav>
    </div>
</header>
<script src="/assets/js/confirm-delete.js" nonce="<?= htmlspecialchars(Flight::get('csp_nonce'), ENT_QUOTES, 'UTF-8') ?>" defer></script>