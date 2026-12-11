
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
La commande ajoute également les colonnes manquantes aux bases existantes.

## Comptes de démonstration

Pour ajouter les comptes, torrents et sessions de démonstration, exécutez à la racine du dépôt :

```bash
sqlite3 database/torrent.sqlite < database/seed.sql
```

| Rôle | Adresse e-mail | Mot de passe |
| --- | --- | --- |
| Utilisateur | `demo@example.com` | `user1234` |
| Administrateur | `admin@example.com` | `admin1234` |

La connexion se fait avec l’adresse e-mail. N’exécutez le script qu’une seule fois : les torrents de démonstration seraient ajoutés à nouveau à chaque exécution.

## Lancement

Avec Composer, démarrez le serveur de développement :

```bash
composer start
```

Puis ouvrez <http://localhost:8000>.

Sous Windows avec XAMPP, vous pouvez également lancer `run.bat`. Il démarre le serveur PHP et ouvre le navigateur. Si PHP n’est pas installé dans `C:\xampp\php\php.exe`, modifiez la variable `PHP_EXE` en haut du fichier `run.bat`.

## Catalogue et gestion des torrents

Le catalogue permet de rechercher par titre, description ou nom de fichier, de filtrer par catégorie et de trier côté serveur par date d’ajout, titre, taille, seeders ou leechers, en ordre croissant ou décroissant.

La suppression d’un torrent est logique : son horodatage `deleted_at` est renseigné. Le torrent disparaît du catalogue, des profils et des statistiques, mais sa ligne et ses fichiers restent conservés dans la base et dans `public/uploads`. Pour mettre à jour une base existante, relancez `php runway init:torrent-db`.

Le dépôt ne gère pas de commandes ni de lignes de commande.
