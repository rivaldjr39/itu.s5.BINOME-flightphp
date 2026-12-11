<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0a1018">
    <title>Connexion | T411</title>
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
            <h2>Se connecter à T411</h2>

            <?php if (!empty($_GET['message'])): ?>
                <p class="auth-notice" role="status"><?= htmlspecialchars($_GET['message'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <?php if (!empty($verificationLink)): ?>
                <p class="auth-notice" role="status">
                    Lien de test local :
                    <a href="<?= htmlspecialchars($verificationLink, ENT_QUOTES, 'UTF-8') ?>">Vérifier mon adresse e-mail</a>
                </p>
            <?php endif; ?>
            <?php if (!empty($errors)): ?>
                <p class="auth-error" role="alert"><?= htmlspecialchars(implode(' ', $errors), ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <form class="auth-fields" method="post" action="/login">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                <label class="auth-visually-hidden" for="email">Adresse e-mail</label>
                <input id="email" type="email" name="email" autocomplete="username" placeholder="Adresse e-mail" aria-label="Adresse e-mail" required value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>">
                <label class="auth-visually-hidden" for="password">Mot de passe</label>
                <div class="auth-password-field">
                    <input id="password" type="password" name="password" autocomplete="current-password" placeholder="Mot de passe" aria-label="Mot de passe" required>
                    <button class="auth-password-toggle" type="button" aria-label="Afficher le mot de passe" aria-controls="password" aria-pressed="false">
                        <img src="/assets/icons/eye.svg" alt="" aria-hidden="true">
                    </button>
                </div>
                <button class="auth-submit" type="submit">
                    <img src="/assets/icons/lock.svg" alt="" aria-hidden="true">
                    Connexion
                </button>
            </form>
            <a class="auth-text-link" href="/forgot-password">Mot de passe oublié ?</a>

            <section class="auth-verification" aria-labelledby="verification-heading">
                <h3 id="verification-heading">Vous n’avez pas reçu le lien ?</h3>
                <p>Saisissez l’adresse e-mail de votre compte et nous vous enverrons un nouveau lien de vérification.</p>
                <form class="auth-fields" method="post" action="/resend-verification">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                    <label class="auth-visually-hidden" for="verification-email">Adresse e-mail du compte</label>
                    <input id="verification-email" type="email" name="email" autocomplete="email" placeholder="Adresse e-mail du compte" required>
                    <button class="auth-submit auth-submit-secondary" type="submit">
                        <img src="/assets/icons/envelope-arrow-up.svg" alt="" aria-hidden="true">
                        Renvoyer le lien
                    </button>
                </form>
            </section>

            <a class="auth-switch-button" href="/register">
                <img src="/assets/icons/plus.svg" alt="" aria-hidden="true">
                Créer un compte
            </a>
        </div>
    </div>
</main>
</body>
</html>
