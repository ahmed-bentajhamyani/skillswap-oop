# SkillSwap — Starter

Ce dépôt contient les maquettes HTML/Tailwind et un environnement Docker local pour le workshop. Il ne contient ni code PHP, ni schéma SQL, ni requêtes, ni données SQL.

## Lancement

1. Installer et démarrer Docker Desktop (ou Docker Engine avec Compose).
2. Copier `.env.example` vers `.env` et choisir des mots de passe locaux. Ne pas committer `.env`.
3. Exécuter :

   ```bash
   docker compose up -d --build
   ```

4. Ouvrir les maquettes : http://localhost:8000
5. Ouvrir phpMyAdmin : http://localhost:8080 (serveur MySQL `mysql`, utilisateur et mot de passe de votre fichier `.env`).

Le service MySQL est nommé `mysql` dans le réseau Docker ; son port interne est 3306. Les ports hôte se modifient dans `.env` si nécessaire. Les variables d’environnement disponibles dans le conteneur PHP sont `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` et `DB_PASSWORD`. Seule la base vide est créée automatiquement par MySQL : vous devez concevoir et créer les tables vous-mêmes.

Pour arrêter les services sans effacer la base :

```bash
docker compose down
```

## Pages fournies

| Page HTML | Adresse de prévisualisation |
| --- | --- |
| Catalogue | `/index.html` |
| Détail d’un atelier | `/atelier.html` |
| Connexion | `/login.html` |
| Inscription | `/register.html` |
| Espace membre | `/dashboard.html` |
| Création d’un atelier | `/ateliers/create.html` |
| Modification d’un atelier | `/ateliers/edit.html` |
| Profil | `/profil.html` |
| Gestion des compétences | `/admin/competences.html` |
| Modification d’une compétence | `/admin/competence-edit.html` |
| Statistiques | `/statistiques.html` |

## Composants communs

Les éléments de navigation et le pied de page sont centralisés dans `src/includes/` :

- `header.html` : navigation publique (catalogue, statistiques, inscription, connexion).
- `header-member.html` : navigation de l'espace membre.
- `header-admin.html` : navigation de l'espace administrateur.
- `footer.html` : pied de page commun.

Chaque maquette contient un commentaire indiquant le composant à intégrer. Les fichiers restent en HTML : les navigateurs ne savent pas inclure automatiquement un fragment HTML. La prévisualisation statique affiche donc le contenu principal des pages, sans le header ni le footer. Le binôme devra assembler ces composants avec `include` ou `require` en PHP, puis adapter la navigation et afficher le header approprié selon la session et le rôle. Les chemins absolus des liens des headers sont prévus pour le serveur local à la racine du site.

## À réaliser par le binôme

- Concevoir le MCD/ERD et le modèle relationnel.
- Créer les tables et les données de test dans MySQL.
- Écrire les requêtes SQL du cahier des charges.
- Transformer ou intégrer les pages HTML dans votre propre architecture PHP. Adapter les liens, les actions des formulaires et les champs à votre implémentation.
- Gérer la connexion PDO, l’authentification, les sessions, les droits d’accès, le CRUD, les validations serveur et la sécurité.
- Remplacer les contenus fictifs par des données dynamiques et tester l’application.

**Les maquettes sont statiques :** les contenus sont uniquement des exemples visuels, les formulaires POST n’ont aucun traitement, les boutons de modification/suppression ne réalisent aucune action métier, et les espaces membre/administrateur ne sont pas protégés. Le catalogue, les filtres et les statistiques ne sont pas alimentés par la base. La validation et la sécurité doivent être réalisées côté serveur. N’entrez aucune donnée personnelle ou mot de passe réel dans les maquettes.

Tailwind est chargé via CDN pour éviter une étape d’installation ou de compilation ; un accès Internet est nécessaire pour afficher les styles. Ce mode est destiné au développement et à l’atelier, pas à la production.
