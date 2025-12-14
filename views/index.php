<?php

/**
 * Routeur secondaire (dans /views)
 * Utilisé seulement si on appelle directement /views/.
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

session_start();

// Si pas connecté → login
if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit;
}

// Redirection selon le rôle
$role = $_SESSION['user_role'] ?? 'demandeur';

switch ($role) {
    case 'admin':
        header('Location: admin/dashboard.php');
        break;

    case 'validateur':
        header('Location: validateur/dashboard.php');
        break;

    default:
        header('Location: demandeur/dashboard.php');
        break;
}

exit;
