<?php

/**
 * Fichier     : config/database.php
 * Description : Configuration globale de la base de données et de l'application.
 * Auteurs     : Rajae Elkamili , Houda Riad
 * Projet      : Gestion des besoins
 */

// Définition des constantes de connexion à la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'gestion_besoins');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// URL de base du projet (pour les redirections)
define('BASE_URL', 'http://localhost/gestion_besoins/');

// Fuseau horaire par défaut de l'application
date_default_timezone_set('Africa/Casablanca');

// Affichage des erreurs en environnement de développement
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Démarrer la session si elle n'est pas déjà active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
