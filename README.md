# RaHo Tech : Gestion des besoins internes

Application web de gestion des demandes internes au sein d’une organisation.

Les collaborateurs (Demandeurs) peuvent créer et suivre leurs demandes, les Validateurs les approuvent ou les rejettent, et les Administrateurs pilotent l’ensemble du processus.

## Fonctionnalités principales

- Authentification et gestion des rôles (Demandeur, Validateur, Administrateur)
- Création, modification et suivi des demandes de besoins
- Workflow de validation (commentaires, historique)
- Gestion des types de besoins
- Notifications internes (création, validation, rejet, action requise)
- Tableaux de bord et statistiques par rôle

## Technologies utilisées

- PHP (architecture MVC légère)
- MySQL
- HTML, CSS, Bootstrap 5
- JavaScript, Chart.js (graphiques des tableaux de bord)
- Trello (gestion de projet)
- dbdiagram / DBML (modélisation de la base)

## Installation

1. Cloner le dépôt dans le dossier web du serveur local (ex. `htdocs` pour XAMPP), sous le nom `gestion_besoins` :

   ```bash
   git clone https://github.com/rajaeelkamili/gestion-besoins-raho-tech.git gestion_besoins
   ```

2. Importer le script `sql/schema.sql` via phpMyAdmin. Il crée la base `gestion_besoins`, les tables et les données de test.

   > Attention : le script supprime d'abord la base `gestion_besoins` si elle existe déjà.

3. Si besoin, adapter la connexion à MySQL et l'URL de base (`BASE_URL`) dans `config/database.php`.

4. Ouvrir l'application : `http://localhost/gestion_besoins/index.php`

## Comptes de test

Ces comptes fictifs sont créés par `sql/schema.sql`, pour un usage local uniquement. Leur mot de passe est `password`.

| Rôle | Email |
|---|---|
| Administrateur | `k.alami@rahotech.ma` |
| Validateur | `m.tazi@rahotech.ma` |
| Demandeur | `a.mansouri@rahotech.ma` |

## Auteurs

- Rajae Elkamili
- Houda Riad
