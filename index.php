<?php

/**
 * Routeur principal (racine)
 * Point d'entrée de l'application.
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

session_start();
require_once __DIR__ . '/config/database.php';

// Si pas connecté → login
if (!isset($_SESSION['user_id'])) {
    header('Location: views/auth/login.php'); // redirection HTTP propre
    exit;
}

// Redirection selon le rôle
$role = $_SESSION['user_role'] ?? 'demandeur';

switch ($role) {
    case 'admin':
        header('Location: views/admin/dashboard.php');
        break;

    case 'validateur':
        header('Location: views/validateur/dashboard.php');
        break;

    default: // demandeur
        header('Location: views/demandeur/dashboard.php');
        break;
}

exit;
