<?php

/**
 * Fichier  : utils/SecurityHelper.php
 * Objet    : Fonctions d'aide pour la sécurité (XSS, CSRF).
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

class SecurityHelper
{
    /**
     * Nettoie une donnée (ou un tableau) pour éviter les injections XSS.
     *
     * @param mixed $data
     * @return mixed
     */
    public static function clean($data)
    {
        if (is_array($data)) {
            return array_map([self::class, 'clean'], $data);
        }
        return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Génère et retourne un token CSRF stocké en session.
     *
     * @return string
     * @throws Exception
     */
    public static function generateCsrfToken()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    /**
     * Vérifie la validité d'un token CSRF envoyé par le formulaire.
     *
     * @param string $token
     * @return bool
     */
    public static function verifyCsrfToken($token)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}
