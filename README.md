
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

Dans `app/config/config.php`, configurez également `app_url` avec l’URL publique
de l’application et `mail_from` avec une adresse d’expédition valide. La
vérification utilise la fonction `mail()` de PHP : le serveur doit donc être
configuré pour envoyer des e-mails.

En développement local, `email_verification_preview_link` peut être activé
pour afficher directement sur la page de connexion le lien de vérification
après inscription ou renvoi, sans tenter d’envoyer un e-mail. Cette option est
limitée aux URL `localhost`, `127.0.0.1` et `::1` et doit rester désactivée en
production.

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

## Catalogue et gestion des torrents

Le catalogue permet de rechercher par titre, description ou nom de fichier, de filtrer par catégorie et de trier côté serveur par date d’ajout, titre, taille, seeders ou leechers, en ordre croissant ou décroissant.

La suppression d’un torrent est logique : son horodatage `deleted_at` est renseigné. Le torrent disparaît du catalogue, des profils et des statistiques, mais sa ligne et ses fichiers restent conservés dans la base et dans `public/uploads`. Pour mettre à jour une base existante, relancez `php runway init:torrent-db`.

## Mot de passe oublié

Depuis la page de connexion, le formulaire « Mot de passe oublié ? » envoie un lien de réinitialisation simulé dans `storage/password-reset.log`, hors du répertoire public. Ouvrez ce fichier et utilisez le chemin `/reset-password?token=...` dans votre navigateur. Le fichier contient un lien actif : ne le partagez pas et supprimez-le après les essais. L’envoi réel d’e-mails n’est pas configuré.

Les jetons aléatoires sont valides pendant une heure, un compromis entre le temps nécessaire pour ouvrir le lien et la réduction de la durée d’exposition d’un jeton intercepté. Seul leur hash SHA-256 est stocké dans SQLite afin qu’une fuite de la base ne révèle pas directement les jetons actifs. Une fois utilisé, ou lorsqu’un nouveau lien est émis pour le même compte, un jeton ne peut plus servir. Les demandes sont limitées à trois par adresse e-mail sur quinze minutes, y compris les adresses inconnues; l’adresse n’est pas conservée en clair dans le registre de limitation. Le formulaire affiche la même confirmation que le compte existe ou non.

L’e-mail est simulé dans un fichier de log car aucun service SMTP n’est configuré; cette méthode facilite les essais locaux sans introduire de service externe.

Pour une base existante, lancez `php runway init:torrent-db` afin de créer les tables nécessaires.

## Journal d’audit

Les connexions échouées et les suppressions logiques de torrents sont enregistrées dans `audit_logs`; l’écran `/admin/journal` est réservé aux administrateurs et propose pagination et filtres par action, nom d’utilisateur et dates. Le journal conserve les noms d’utilisateur nécessaires à l’audit, mais jamais les mots de passe, les jetons ou les adresses e-mail saisies lors des échecs de connexion. Pour créer la table dans une base existante, relancez `php runway init:torrent-db`.

| Action journalisée | Justification |
| --- | --- |
| Échec de connexion | Repérer les échecs d’authentification répétés sans conserver les identifiants saisis. |
| Suppression logique d’un torrent | Identifier l’administrateur ou le membre et le torrent concernés par le retrait du catalogue. |
| Suppression définitive d’un torrent | Tracer la purge irréversible d’un torrent déjà placé dans la corbeille et de ses fichiers. |

Les administrateurs peuvent purger les torrents déjà supprimés depuis `/admin/torrents/deleted`; cette action retire également les fichiers associés. L’application ne proposant pas de changement de rôle, cette action n’est pas disponible et ne génère pas d’événement d’audit.

Le dépôt ne gère pas de commandes ni de lignes de commande.
