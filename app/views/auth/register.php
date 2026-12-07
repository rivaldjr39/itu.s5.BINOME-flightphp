<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
<main>
    <h1>Inscription</h1>
    <?php if (!empty($errors)): ?><div role="alert"><ul><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form class="auth-form" method="post" action="/register">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">
        <label for="username">Nom d’utilisateur</label>
        <input id="username" type="text" name="username" required value="<?= htmlspecialchars($values['username']) ?>">
        <label for="email">E-mail</label>
        <input id="email" type="email" name="email" required value="<?= htmlspecialchars($values['email']) ?>">
        <label for="password">Mot de passe</label>
        <input id="password" type="password" name="password" required minlength="8">
        <label for="password_confirmation">Confirmation</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8">
        <button type="submit">S’inscrire</button>
    </form>
    <p><a href="/login">Déjà inscrit ? Se connecter</a></p>
</main>
</body>
</html>
