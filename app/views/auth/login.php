<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
<main>
    <h1>Connexion</h1>
    <?php if (!empty($_GET['message'])): ?><p><?= htmlspecialchars($_GET['message']) ?></p><?php endif; ?>
    <?php if (!empty($errors)): ?><p role="alert"><?= htmlspecialchars(implode(' ', $errors)) ?></p><?php endif; ?>
    <form class="auth-form" method="post" action="/login">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
        <label for="email">E-mail</label>
        <input id="email" type="email" name="email" required value="<?= htmlspecialchars($email) ?>">
        <label for="password">Mot de passe</label>
        <input id="password" type="password" name="password" required>
        <button type="submit">Se connecter</button>
    </form>
    <p><a href="/register">Créer un compte</a></p>
</main>
</body>
</html>
