<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0a1018">
    <title>Créer un compte | T411</title>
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
            <h2>Créer un compte sur T411</h2>

            <?php if (!empty($errors)): ?>
                <p class="auth-error" role="alert"><?= htmlspecialchars(implode(' ', $errors), ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <form class="auth-fields" method="post" action="/register">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                <label class="auth-visually-hidden" for="username">Nom d’utilisateur</label>
                <input id="username" type="text" name="username" autocomplete="username" placeholder="Nom d’utilisateur" aria-label="Nom d’utilisateur" required value="<?= htmlspecialchars($values['username'], ENT_QUOTES, 'UTF-8') ?>">
                <label class="auth-visually-hidden" for="email">Adresse e-mail</label>
                <input id="email" type="email" name="email" autocomplete="email" placeholder="E-mail" aria-label="Adresse e-mail" required value="<?= htmlspecialchars($values['email'], ENT_QUOTES, 'UTF-8') ?>">
                <label class="auth-visually-hidden" for="password">Mot de passe</label>
                <div class="auth-password-field">
                    <input id="password" type="password" name="password" autocomplete="new-password" placeholder="Mot de passe (8 caractères minimum)" aria-label="Mot de passe" required minlength="8">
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
                <button class="auth-submit" type="submit">
                    <img src="/assets/icons/person-plus.svg" alt="" aria-hidden="true">
                    Créer mon compte
                </button>
            </form>

            <a class="auth-switch-button" href="/login">
                <img src="/assets/icons/box-arrow-in-right.svg" alt="" aria-hidden="true">
                Se connecter
            </a>
        </div>
    </div>
</main>
</body>
</html>
