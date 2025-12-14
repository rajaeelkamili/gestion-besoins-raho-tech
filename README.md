# RaHo Tech – Gestion des besoins internes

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

- PHP (orienté MVC léger)
- MySQL
- HTML, CSS, Bootstrap
- JavaScript (Bootstrap, éventuellement Chart.js)
- Trello (gestion de projet)
- dbdiagram / DBML (modélisation de la base)

## Installation

1. Cloner le dépôt :

git clone https://github.com/rajaeelkamili/gestion-besoins-raho-tech.git

2. Créer une base de données MySQL (ex. `gestion_besoins`).

3. Importer le script SQL fourni dans `database/` (structure + données de test) via phpMyAdmin.

4. Configurer la connexion dans `config/database.php` :

$dbHost = 'localhost';
$dbName = 'gestion_besoins';
$dbUser = 'root';
$dbPass = '';


5. Placer le projet dans le dossier web de votre serveur local (ex. `htdocs` pour XAMPP).

6. Accéder à l’application via :

`http://localhost/gestion_besoins/index.php`

## Comptes de test

- Administrateur  
- Login : admin@rahotech.ma  
- Mot de passe : admin123

- Validateur  
- Login : chef@rahotech.ma  
- Mot de passe : chef123

- Demandeur  
- Login : user@rahotech.ma  
- Mot de passe : user123

## Auteurs

- Rajae Elkamili  
- Houda Riad

Adapte les emails / mots de passe à ta base.

Ensuite dans le terminal :

git add README.md
git commit -m "Add README with installation and test accounts"
git push
