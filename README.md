# SkillSwap — Projet de départ en PHP procédural

Ce dépôt contient la version procédurale de SkillSwap. Lancez-la pour observer son fonctionnement. Votre travail consiste à créer votre propre projet PHP orienté objet à partir de ce code et à conserver les fonctionnalités existantes.

SkillSwap permet aux habitants d’un quartier de proposer des ateliers et de partager leurs compétences. Ce projet pédagogique utilise PHP 8.4 sans framework, PDO, PostgreSQL 16 et Apache. Tailwind CSS est chargé par CDN et nécessite une connexion Internet pour afficher les styles.

## Lancer le projet en local

Utilisez un dossier distinct pour ce brief afin de conserver le code de l’atelier précédent. Docker Compose utilise le projet `skillswap-procedural`, son propre réseau et un volume PostgreSQL séparé. Le cookie de session PHP s’appelle `SkillSwapProcedural`.

| Service | Conteneur | Accès depuis votre ordinateur |
|---|---|---|
| Application | `skillswap_procedural_php` | http://localhost:8001 |
| pgAdmin 4 | `skillswap_procedural_pgadmin` | http://localhost:8081 |
| PostgreSQL | `skillswap_procedural_postgres` | `127.0.0.1:5433` |

Dans Docker, PHP et pgAdmin utilisent le serveur `postgres` sur le port interne `5432`. Depuis un outil installé sur votre ordinateur, utilisez `127.0.0.1` et le port `5433`.

1. Démarrer Docker Desktop ou Docker Engine avec Compose.
2. Copier `.env.example` vers `.env` si le fichier est absent. Pour une ancienne installation, reprendre les variables du nouvel exemple. Choisir un mot de passe local pour `POSTGRES_PASSWORD` avant le premier démarrage. Ne pas publier `.env` dans Git.
3. Depuis la racine du projet, lancer les services.

```bash
docker compose up -d --build
```

### Initialisation automatique de PostgreSQL

Au premier démarrage sur un volume vide, PostgreSQL crée la base `skillswap_procedural_db` indiquée par `POSTGRES_DB`. Docker monte ensuite deux scripts dans le dossier d’initialisation de PostgreSQL. Ils sont exécutés dans cet ordre.

1. [schema.sql](database/schema.sql) crée les quatre tables, leurs contraintes et les index uniques.
2. [seed.sql](database/seed.sql) ajoute les cinq comptes, dix compétences et douze ateliers. Il règle aussi les prochains identifiants pour éviter les doublons.

Ne pas importer ces fichiers une deuxième fois. Les données restent dans le volume `procedural_postgres_data`. Les modifications ultérieures des scripts ne sont pas appliquées automatiquement à une base déjà initialisée. Les données de l’ancien atelier restent dans leur volume d’origine.

### Consulter les tables

1. Ouvrir [pgAdmin 4](http://localhost:8081). Se connecter avec `PGADMIN_DEFAULT_EMAIL` et `PGADMIN_DEFAULT_PASSWORD` du fichier `.env`. Ces valeurs créent le compte pgAdmin au premier démarrage.
2. Développer **Servers → SkillSwap - PHP procédural**. Saisir le mot de passe PostgreSQL (`POSTGRES_PASSWORD`) lorsque pgAdmin le demande.
3. Ouvrir **Databases → skillswap_procedural_db → Schemas → public → Tables** pour consulter les quatre tables.

Le serveur est préconfiguré dans [servers.json](docker/pgadmin/servers.json). Si vous avez personnalisé le nom de la base ou de l’utilisateur, adaptez les propriétés du serveur dans pgAdmin.

| Champ | Valeur |
|---|---|
| Serveur | `postgres` |
| Utilisateur | `skillswap` ou la valeur de `POSTGRES_USER` |
| Mot de passe | Valeur de `POSTGRES_PASSWORD` dans `.env` |
| Base de données | `skillswap_procedural_db` ou la valeur de `POSTGRES_DB` |

### Accéder au site

Ouvrir le [catalogue](http://localhost:8001/) puis la [connexion](http://localhost:8001/login.php). Si les ports ont été modifiés dans `.env`, adapter les liens selon `PHP_PORT` et `PGADMIN_PORT`.

Pour arrêter les services en conservant les données du volume `procedural_postgres_data`, utiliser la commande suivante.

```bash
docker compose down
```

## Comptes de démonstration

**Usage local uniquement.** Les cinq profils fictifs partagent le mot de passe public `rasmuslerdorf`, tiré de [l’exemple officiel de password_verify()](https://www.php.net/manual/fr/function.password-verify.php). Les fichiers SQL contiennent le hash bcrypt. Ne jamais réutiliser ces comptes sur un serveur public.

| Rôle | Adresse | Parcours à essayer |
|---|---|---|
| Membre | samira@example.org | Consulter ses quatre ateliers dans [Mes ateliers](http://localhost:8001/dashboard.php) |
| Membre | ali@example.org | Vérifier que les ateliers de Samira ne sont pas modifiables |
| Membre | nora@example.org | Consulter et modifier son profil |
| Membre | mehdi@example.org | Consulter ses ateliers numériques |
| Administratrice | sara@example.org | Gérer les [compétences](http://localhost:8001/admin/competences.php) |

Se déconnecter avant de changer de compte. Pour créer un nouveau membre, utiliser [Inscription](http://localhost:8001/register.php). Après l’inscription, se connecter avec le mot de passe choisi.

## Organisation du code

| Fichier ou dossier | Responsabilité |
|---|---|
| `src/config/db.php` | Ouvrir la connexion PDO avec les variables fournies par Docker Compose |
| `src/includes/` | Afficher la navigation selon le rôle et le pied de page |
| `src/index.php`, `src/atelier.php` | Rechercher, filtrer et consulter les ateliers |
| `src/register.php`, `src/login.php`, `src/logout.php` | Gérer les comptes et les sessions |
| `src/profil.php`, `src/dashboard.php` | Modifier son profil et retrouver ses ateliers |
| `src/ateliers/` | Créer, modifier et supprimer un atelier |
| `src/admin/` | Gérer les compétences |
| `src/statistiques.php` | Afficher les résultats des questions SQL 4, 5 et 6 |

## Modèle de données et choix de conception

```mermaid
erDiagram
    UTILISATEURS ||--o{ ATELIERS : anime
    ATELIERS ||--|{ ATELIER_COMPETENCE : mobilise
    COMPETENCES ||--o{ ATELIER_COMPETENCE : concerne
```

| Table | Clé primaire | Relations et contraintes |
|---|---|---|
| utilisateurs | id | E-mail unique, rôle membre par défaut |
| ateliers | id | animateur_id référence utilisateurs.id et est obligatoire |
| competences | id | Nom unique, domaine obligatoire |
| atelier_competence | atelier_id, competence_id | Chaque colonne référence la table correspondante. La paire est unique. |

- **RG1 et RG2.** Un membre peut animer plusieurs ateliers. Chaque atelier a un seul animateur. La table de liaison permet d’associer plusieurs compétences à plusieurs ateliers. PHP exige au moins une compétence à la création et à la modification.
- **RG3.** La suppression d’un atelier supprime ses liens par `ON DELETE CASCADE`. Les compétences restent disponibles. PostgreSQL bloque la suppression d’une compétence encore utilisée.
- **RG4.** Un membre doit supprimer ses ateliers avant de fermer son compte. Cela évite les ateliers sans animateur et laisse au membre le contrôle de chaque suppression. Le formulaire demande le mot de passe actuel.
- **RG5.** À la création, la date doit être future. La capacité doit être un entier positif et le prix peut être nul. Lors d’une modification, une ancienne date peut être conservée.
- **RG6.** L’inscription exige au moins huit caractères. PHP enregistre un hash avec `password_hash()` et vérifie le mot de passe avec `password_verify()`.

## Parcours d’une requête de création

```mermaid
sequenceDiagram
    actor M as Membre
    participant B as Navigateur
    participant P as Apache et PHP
    participant D as PostgreSQL
    M->>B: Cliquer sur Créer un atelier
    B->>P: GET /ateliers/create.php
    P->>P: Vérifier la session et le rôle
    P->>D: SELECT des compétences
    D-->>P: Liste des compétences
    P-->>B: Formulaire HTML
    M->>B: Remplir le formulaire et publier
    B->>P: POST /ateliers/create.php
    P->>P: Vérifier les champs et les compétences
    alt Données invalides
        P-->>B: Formulaire avec erreur
    else Données valides
        P->>D: Début de transaction et INSERT atelier
        D-->>P: Identifiant du nouvel atelier
        loop Chaque compétence cochée
            P->>D: INSERT dans atelier_competence
        end
        P->>D: COMMIT
        P-->>B: Redirection HTTP 303 vers /index.php
        B->>P: GET /index.php
        P->>D: SELECT du catalogue
        D-->>P: Ateliers
        P-->>B: Catalogue et confirmation
    end
```

PHP lit l’identifiant de l’animateur dans la session. La clause `RETURNING id` du premier `INSERT` renvoie une ligne. La méthode `fetchColumn()` récupère l’identifiant à utiliser dans la table de liaison. Si une insertion échoue, `rollBack()` annule la transaction pour éviter un atelier incomplet.

## Protection des données

Les requêtes préparées PDO séparent les paramètres des instructions SQL. Les pages vérifient les droits côté serveur. Pour modifier ou supprimer un atelier, la requête vérifie son identifiant et celui de son animateur. Les formulaires contrôlent les valeurs reçues et les pages utilisent `htmlspecialchars()` pour afficher le texte saisi. La connexion renouvelle l’identifiant de session.

**Limites de la version pédagogique.** La protection CSRF reste à ajouter aux formulaires qui modifient les données. PHP utilise le compte d’administration local de PostgreSQL. Avant toute mise en ligne, utiliser un compte aux droits limités, retirer les comptes de démonstration et activer HTTPS avec des cookies de session sécurisés.

## Journal de débogage

| Symptôme | Recherche de la cause | Correction |
|---|---|---|
| Les variables `DB_*` attendues par PHP manquaient dans la configuration initiale. | Comparaison de `getenv()` dans `db.php` avec le service PHP dans Compose. | Transmettre les variables au conteneur PHP. Le serveur interne est `postgres` sur le port 5432. |
| La connexion ne vérifiait pas le mot de passe saisi. | En suivant la valeur de `$motDePasse`, on a constaté que l’inclusion de `db.php` la remplaçait par le mot de passe PostgreSQL. | Renommer les variables de connexion en `$dbUser` et `$dbPassword`. Réinitialiser les mots de passe des comptes créés pendant ce défaut. |
| La connexion de Samira renvoyait « Adresse e-mail ou mot de passe incorrect ». | Lecture du jeu de données et comparaison avec la valeur attendue par `password_verify()`. Le marqueur `!` ne représentait aucun hash valide. | Fournir un hash bcrypt valide dès la création des comptes dans `seed.sql`. |

## Vérifications à réaliser en local

Ces résultats sont attendus sur le jeu initial, avant toute modification.

1. Ouvrir le catalogue sans session. Vérifier les 12 ateliers, puis filtrer par « Mécanique vélo » pour en retrouver 3.
2. Se connecter avec Samira. Vérifier que le tableau de bord affiche 4 ateliers et que l’accès à `/ateliers/edit.php?id=2`, propriété d’Ali, est refusé.
3. Créer un atelier avec deux compétences, vérifier sa fiche, modifier une compétence puis supprimer cet atelier. Les compétences doivent rester disponibles.
4. Se connecter avec Sara. Créer, renommer puis supprimer une compétence de test. Vérifier que le nom « HTML » est refusé en double.
5. Ouvrir les [statistiques](http://localhost:8001/statistiques.php). « Yoga » doit afficher zéro atelier. Le domaine « Numérique » compte les ateliers 4, 9 et 11 une seule fois chacun, pour un prix moyen de 6,67 DH.
