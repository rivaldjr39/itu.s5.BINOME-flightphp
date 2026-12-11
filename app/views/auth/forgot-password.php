<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <meta name="theme-color" content="#0a1018">
    <title>Mot de passe oublié | T411</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
    <script src="/assets/js/auth.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>" defer></script>
</head>
<body class="auth-page">
<main class="auth-layout">
    <div class="auth-hero">
        <div class="auth-hero-copy">
            <h1>Bienvenue sur T411</h1>
        </div>
    </div>

    <div class="auth-side">
        <div class="auth-panel">
            <a class="auth-brand auth-brand-panel" href="/" aria-label="T411, accueil">
                <span class="auth-brand-mark" aria-hidden="true">
                    <img src="/assets/icons/box-seam.svg" alt="">
                </span>
                <span>T411</span>
            </a>
            <h2>Réinitialiser le mot de passe</h2>

            <?php if ($message !== ''): ?>
                <p class="auth-notice" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <p class="auth-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <form class="auth-fields" method="post" action="/forgot-password">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                <label class="auth-visually-hidden" for="email">Adresse e-mail</label>
                <input id="email" type="email" name="email" autocomplete="email" placeholder="Adresse e-mail" aria-label="Adresse e-mail" required value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>">
                <button class="auth-submit" type="submit">Envoyer le lien</button>
            </form>

            <a class="auth-switch-button" href="/login">Retour à la connexion</a>
        </div>
    </div>
</main>
</body>
</html>
