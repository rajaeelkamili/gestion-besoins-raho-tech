<?php

/**
 * Fichier     : controllers/AuthController.php
 * Description : Contrôleur d'authentification (login, logout, vérification des rôles).
 * Auteurs     : Rajae Elkamili , Houda Riad
 * Projet      : Gestion des besoins
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/User.php';

class AuthController
{
    /**
     * Traite la tentative de connexion de l'utilisateur.
     * - Vérifie les champs.
     * - Authentifie l'utilisateur.
     * - Initialise la session et redirige selon le rôle.
     */
    public static function login()
    {
        // Sécurité : on s'assure que la session est démarrée
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // On ne traite que les requêtes POST (soumission du formulaire)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email    = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            // Validation minimale des champs obligatoires
            if (empty($email) || empty($password)) {
                $_SESSION['error'] = "Veuillez remplir tous les champs";
                header('Location: ' . BASE_URL . '/views/auth/login.php');
                exit;
            }

            // Tentative d'authentification via le modèle User
            $user = User::authenticate($email, $password);

            if ($user) {
                // Stockage des informations principales de l'utilisateur en session
                $_SESSION['user_id']      = $user->id;
                $_SESSION['user_name']    = $user->getFullName();
                $_SESSION['user_email']   = $user->email;
                $_SESSION['user_role']    = $user->role;
                $_SESSION['user_service'] = $user->service;

                // Redirection selon le rôle
                switch (strtolower($user->role)) {
                    case 'admin':
                        header('Location: ' . BASE_URL . '/views/admin/dashboard.php');
                        break;
                    case 'validateur':
                        header('Location: ' . BASE_URL . '/views/validateur/dashboard.php');
                        break;
                    default:
                        header('Location: ' . BASE_URL . '/views/demandeur/dashboard.php');
                }
                exit;
            } else {
                // Identifiants invalides
                $_SESSION['error'] = "Email ou mot de passe incorrect";
                header('Location: ' . BASE_URL . '/views/auth/login.php');
                exit;
            }
        }
    }

    /**
     * Déconnecte l'utilisateur courant et détruit la session.
     */
    public static function logout()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        session_destroy();
        header('Location: ' . BASE_URL . '/views/auth/login.php');
        exit;
    }

    /**
     * Indique si un utilisateur est actuellement connecté.
     *
     * @return bool
     */
    public static function isLoggedIn()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        return isset($_SESSION['user_id']);
    }

    /**
     * Vérifie si l'utilisateur courant possède un rôle donné.
     *
     * @param string $role
     * @return bool
     */
    public static function hasRole($role)
    {
        if (!self::isLoggedIn()) {
            return false;
        }

        return strtolower($_SESSION['user_role']) === strtolower($role);
    }

    /**
     * Force la connexion : redirige vers la page de login si non connecté.
     */
    public static function requireLogin()
    {
        if (!self::isLoggedIn()) {
            $_SESSION['error'] = "Vous devez vous connecter";
            header('Location: ' . BASE_URL . '/views/auth/login.php');
            exit;
        }
    }

    /**
     * Force un rôle particulier pour accéder à une ressource.
     *
     * @param string $role
     */
    public static function requireRole($role)
    {
        self::requireLogin();

        if (!self::hasRole($role)) {
            $_SESSION['error'] = "Accès non autorisé";
            header('Location: ' . BASE_URL . '/views/auth/login.php');
            exit;
        }
    }

    /**
     * Retourne l'utilisateur actuellement connecté (objet User) ou null.
     *
     * @return User|null
     */
    public static function getCurrentUser()
    {
        if (!self::isLoggedIn()) {
            return null;
        }

        return User::getById($_SESSION['user_id']);
    }
}

// Router simple si le contrôleur est appelé directement via ?action=...
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'login':
            AuthController::login();
            break;
        case 'logout':
            AuthController::logout();
            break;
    }
}
