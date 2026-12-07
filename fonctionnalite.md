# Cahier des charges — Gestion des torrents

## 1. Identification du projet

- **Nom du projet :** Gestion des torrents
- **Type :** Application web de référencement et de gestion de fichiers torrents
- **Technologies :** PHP, FlightPHP, SQLite, HTML/CSS, Bootstrap
- **Architecture :** MVC
- **Langue de l'interface :** Français

## 2. Présentation

L'application permet à des utilisateurs authentifiés de créer, consulter, modifier et supprimer des fiches de torrents. Chaque torrent est associé à une catégorie, un auteur et un statut. Un administrateur dispose de droits supplémentaires pour gérer les statuts et les torrents des autres utilisateurs.

L'application gère les informations descriptives d'un torrent, mais ne réalise pas directement le téléchargement ou l'hébergement du fichier torrent.

## 3. Objectifs

- Centraliser les informations relatives aux torrents.
- Permettre une recherche rapide par mots-clés.
- Organiser les torrents par catégories.
- Contrôler les droits de création, modification et suppression.
- Protéger les comptes et les formulaires contre les accès non autorisés.
- Fournir une interface simple et utilisable depuis un navigateur.

## 4. Acteurs

### 4.1 Visiteur

Le visiteur peut :

- consulter la page de connexion ;
- créer un compte ;
- se connecter à son compte.

### 4.2 Utilisateur authentifié

L'utilisateur peut :

- consulter la liste des torrents ;
- rechercher un torrent ;
- filtrer les torrents par catégorie ;
- consulter le détail d'un torrent ;
- créer un torrent ;
- modifier ses propres torrents ;
- supprimer ses propres torrents ;
- se déconnecter.

Tout torrent créé par un utilisateur non administrateur reçoit automatiquement le statut `pending`.

### 4.3 Administrateur

L'administrateur dispose des droits utilisateur et peut également :

- modifier ou supprimer les torrents des autres utilisateurs ;
- choisir le statut d'un torrent ;
- publier ou rejeter un torrent ;
- administrer les données selon les règles de gestion de l'application.

## 5. Fonctionnalités fonctionnelles

### F01 — Inscription

Le formulaire d'inscription doit permettre de saisir :

- un nom d'utilisateur de 3 à 50 caractères ;
- une adresse e-mail valide ;
- un mot de passe d'au moins 8 caractères ;
- la confirmation du mot de passe.

Le nom d'utilisateur et l'adresse e-mail doivent être uniques. Le compte créé possède le rôle `user` et le statut `active`.

### F02 — Connexion

L'utilisateur se connecte avec son adresse e-mail et son mot de passe. Les comptes bloqués ou les identifiants invalides doivent être refusés avec un message explicite.

### F03 — Déconnexion

La déconnexion doit supprimer la session active et rediriger l'utilisateur vers la page de connexion.

### F04 — Consultation des torrents

La page d'accueil doit afficher :

- le nombre total de torrents ;
- le titre ;
- la catégorie ;
- l'auteur ;
- le statut ;
- le nombre de seeders ;
- le nombre de leechers ;
- les actions autorisées.

Les résultats sont affichés par ordre décroissant de date de création, avec une pagination de 10 torrents par page.

### F05 — Recherche et filtrage

L'utilisateur doit pouvoir :

- rechercher par titre ;
- rechercher par description ;
- rechercher par nom de fichier ;
- filtrer par catégorie ;
- parcourir les résultats avec la pagination.

Un message doit être affiché lorsqu'aucun résultat ne correspond aux critères.

### F06 — Création d'un torrent

Le formulaire doit permettre de saisir :

- le titre ;
- la description ;
- la catégorie ;
- le nom du fichier ;
- la taille du fichier en octets ;
- le nombre de seeders ;
- le nombre de leechers ;
- le statut, uniquement pour un administrateur.

Le titre, la catégorie et le statut sont obligatoires. Les valeurs numériques ne peuvent pas être négatives.

### F07 — Consultation du détail

La fiche détail doit afficher toutes les informations disponibles :

- titre et description ;
- catégorie ;
- auteur ;
- nom du fichier ;
- taille ;
- seeders et leechers ;
- statut.

### F08 — Modification d'un torrent

Un utilisateur peut modifier uniquement ses propres torrents. L'administrateur peut modifier tous les torrents.

Les mêmes règles de validation que lors de la création doivent être appliquées. Lorsqu'un utilisateur standard modifie un torrent, son statut est remis à `pending`.

### F09 — Suppression d'un torrent

Un utilisateur peut supprimer uniquement ses propres torrents. L'administrateur peut supprimer tous les torrents. Une confirmation doit être demandée avant la suppression.

### F10 — Gestion des catégories et statuts

Les catégories disponibles sont notamment :

- Films ;
- Séries ;
- Musique ;
- Logiciels ;
- Jeux ;
- Livres ;
- Autres.

Les statuts prévus sont :

- `pending` : en attente de validation ;
- `published` : publié ;
- `rejected` : rejeté.

## 6. Règles de sécurité

- Toutes les actions de création, modification, suppression, connexion et déconnexion doivent vérifier un jeton CSRF.
- Les mots de passe doivent être stockés sous forme de hash sécurisé.
- Les sessions doivent utiliser des cookies `HttpOnly` et `SameSite`.
- L'identifiant de session doit être renouvelé après une connexion réussie.
- Les requêtes SQL doivent utiliser des requêtes préparées.
- Les sorties affichées dans les vues doivent être échappées contre les injections HTML.
- Les routes de gestion des torrents doivent être accessibles uniquement aux utilisateurs authentifiés.
- Les droits doivent être vérifiés côté serveur, et non uniquement dans l'interface.
- Les en-têtes de sécurité HTTP doivent être appliqués aux réponses.

## 7. Données principales

### Utilisateur

`id`, `username`, `email`, `password_hash`, `role`, `status`, dates de création et de modification.

### Catégorie

`id`, `name`, `slug`, date de création.

### Statut

`id`, `name`.

### Torrent

`id`, `user_id`, `category_id`, `status_id`, `title`, `description`, `file_name`, `file_size`, `seeders`, `leechers`, dates de création et de modification.

### Session

`id`, `user_id`, `token`, adresse IP, navigateur, date d'expiration et date de création.

## 8. Parcours principaux

### Parcours visiteur

1. Le visiteur ouvre l'application.
2. Il choisit **Inscription** ou **Connexion**.
3. Après une connexion réussie, il accède à la liste des torrents.

### Parcours de création

1. L'utilisateur ouvre **Ajouter un torrent**.
2. Il renseigne les informations demandées.
3. Le système vérifie les données et le jeton CSRF.
4. Le torrent est enregistré.
5. L'utilisateur est redirigé vers sa fiche détail.

### Parcours administrateur

1. L'administrateur se connecte.
2. Il consulte les torrents en attente.
3. Il ouvre un torrent et modifie son statut.
4. Le torrent est publié ou rejeté.

## 9. Routes principales

| Méthode | URL | Fonction |
|---|---|---|
| GET | `/login` | Afficher la connexion |
| POST | `/login` | Authentifier un utilisateur |
| GET | `/register` | Afficher l'inscription |
| POST | `/register` | Créer un compte |
| POST | `/logout` | Déconnecter l'utilisateur |
| GET | `/` | Afficher et rechercher les torrents |
| GET | `/torrents/create` | Afficher le formulaire de création |
| POST | `/torrents` | Créer un torrent |
| GET | `/torrents/{id}` | Afficher le détail |
| GET | `/torrents/{id}/edit` | Afficher le formulaire de modification |
| POST | `/torrents/{id}/update` | Modifier un torrent |
| POST | `/torrents/{id}/delete` | Supprimer un torrent |

## 10. Exigences non fonctionnelles

- L'application doit fonctionner avec PHP 7.4 ou une version compatible.
- La base de données utilisée est SQLite.
- L'interface doit être responsive et utilisable sur ordinateur comme sur mobile.
- Les messages d'erreur doivent être compréhensibles par l'utilisateur.
- Les données doivent rester cohérentes grâce aux contraintes de la base de données.
- Le code doit respecter une séparation claire entre contrôleurs, modèles et vues.
- Les performances doivent rester satisfaisantes lors de la recherche et de la pagination.

## 11. Critères d'acceptation

- Un visiteur peut créer un compte et se connecter.
- Un utilisateur non authentifié ne peut pas accéder à la gestion des torrents.
- Un utilisateur peut créer, consulter, modifier et supprimer ses propres torrents.
- Un utilisateur ne peut pas modifier ou supprimer le torrent d'un autre utilisateur.
- Un administrateur peut gérer tous les torrents.
- La recherche, le filtrage et la pagination retournent les résultats attendus.
- Les champs obligatoires et les valeurs invalides sont correctement contrôlés.
- Les formulaires sans jeton CSRF valide sont refusés.
- Les messages de succès et d'erreur sont affichés après chaque opération.
- Les données sont correctement enregistrées dans SQLite.

## 12. Évolutions possibles

Les fonctionnalités suivantes ne sont pas incluses dans le périmètre actuel, mais peuvent être ajoutées ultérieurement :

- téléchargement réel des fichiers `.torrent` ;
- import et validation automatique des métadonnées torrent ;
- gestion complète des utilisateurs par l'administrateur ;
- notifications lors d'une publication ou d'un rejet ;
- tri avancé des résultats ;
- statistiques sur les torrents ;
- API REST ;
- journalisation des actions d'administration.

