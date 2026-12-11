
# T411

Application de partage et de gestion de torrents construite avec FlightPHP et SQLite.

## Prérequis

- PHP 7.4 ou PHP 8.x, avec l’extension `pdo_sqlite` activée
- Composer
- SQLite en ligne de commande, uniquement pour charger les données de démonstration

## Installation

Depuis un terminal, à la racine du dépôt :

```bash
composer install
```

Si `app/config/config.php` n’existe pas, créez-le à partir du fichier exemple :

```bash
cp app/config/config_sample.php app/config/config.php
```

Sous PowerShell, utilisez plutôt :

```powershell
Copy-Item app\config\config_sample.php app\config\config.php
```

Initialisez ensuite la base SQLite et ses tables :

```bash
php runway init:torrent-db
```

La base est créée dans `database/torrent.sqlite`.

Dans `app/config/config.php`, configurez également `app_url` avec l’URL publique
de l’application et `mail_from` avec une adresse d’expédition valide. La
vérification utilise la fonction `mail()` de PHP : le serveur doit donc être
configuré pour envoyer des e-mails.

En développement local, `email_verification_preview_link` peut être activé
pour afficher directement sur la page de connexion le lien de vérification
après inscription ou renvoi. Cette option est limitée aux URL `localhost`,
`127.0.0.1` et `::1` et doit rester désactivée en production.

## Comptes de démonstration

Pour ajouter les comptes, torrents et sessions de démonstration, exécutez à la racine du dépôt :

```bash
sqlite3 database/torrent.sqlite < database/seed.sql
```

| Rôle | Adresse e-mail | Mot de passe |
| --- | --- | --- |
| Utilisateur | `demo@example.com` | `user1234` |
| Administrateur | `admin@example.com` | `admin1234` |

La connexion et l’accès à l’application nécessitent une adresse e-mail vérifiée.
Les comptes de démonstration sont pré-vérifiés. Après une modification de l’adresse,
l’ancienne reste active jusqu’à confirmation de la nouvelle. Utilisez le formulaire
de renvoi sur la page de connexion si le lien a expiré.

La connexion se fait avec l’adresse e-mail. N’exécutez le script qu’une seule fois : les torrents de démonstration seraient ajoutés à nouveau à chaque exécution.

## Lancement

Avec Composer, démarrez le serveur de développement :

```bash
composer start
```

Puis ouvrez <http://localhost:8000>.

Sous Windows avec XAMPP, vous pouvez également lancer `run.bat`. Il démarre le serveur PHP et ouvre le navigateur. Si PHP n’est pas installé dans `C:\xampp\php\php.exe`, modifiez la variable `PHP_EXE` en haut du fichier `run.bat`.
