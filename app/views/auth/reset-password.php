<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <meta name="theme-color" content="#0a1018">
    <title>Nouveau mot de passe | T411</title>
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
            <h2>Choisir un nouveau mot de passe</h2>

            <?php if ($error !== ''): ?>
                <p class="auth-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <?php if ($valid): ?>
                <form class="auth-fields" method="post" action="/reset-password">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                    <label class="auth-visually-hidden" for="password">Nouveau mot de passe</label>
                    <div class="auth-password-field">
                        <input id="password" type="password" name="password" autocomplete="new-password" placeholder="Nouveau mot de passe (8 caractères minimum)" aria-label="Nouveau mot de passe" required minlength="8">
                        <button class="auth-password-toggle" type="button" aria-label="Afficher le mot de passe" aria-controls="password" aria-pressed="false">
                            <img src="/assets/icons/eye.svg" alt="" aria-hidden="true">
                        </button>
                    </div>
                    <label class="auth-visually-hidden" for="password_confirmation">Confirmer le mot de passe</label>
                    <div class="auth-password-field">
                        <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" placeholder="Confirmer le mot de passe" aria-label="Confirmer le mot de passe" required minlength="8">
                        <button class="auth-password-toggle" type="button" aria-label="Afficher le mot de passe" aria-controls="password_confirmation" aria-pressed="false">
                            <img src="/assets/icons/eye.svg" alt="" aria-hidden="true">
                        </button>
                    </div>
                    <button class="auth-submit" type="submit">Modifier le mot de passe</button>
                </form>
            <?php else: ?>
                <a class="auth-submit auth-submit-link" href="/forgot-password">Demander un nouveau lien</a>
            <?php endif; ?>

            <a class="auth-switch-button" href="/login">Retour à la connexion</a>
        </div>
    </div>
</main>
</body>
</html>
