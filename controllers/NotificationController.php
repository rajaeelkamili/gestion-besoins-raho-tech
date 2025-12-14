<?php

/**
 * Fichier     : controllers/NotificationController.php
 * Description : Contrôleur de gestion des notifications (lecture, suppression, etc.).
 * Auteurs     : Rajae Elkamili , Houda Riad
 * Projet      : Gestion des besoins
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Notification.php';

// S'assurer que la session est démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier que l'utilisateur est connecté, sinon redirection vers login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../views/auth/login.php');
    exit;
}

// Action demandée (read, read_all, delete, delete_all_read, ...)
$action = $_GET['action'] ?? '';

switch ($action) {

    // Marquer UNE notification comme lue et rediriger vers son URL
    case 'read':
        if (isset($_GET['id'])) {
            $notifId = intval($_GET['id']);

            // Récupérer la notification pour connaître l'URL cible
            $db   = Database::getInstance();
            $sql  = "SELECT url, demande_id FROM notifications WHERE id = ? AND user_id = ?";
            $notif = $db->fetch($sql, [$notifId, $_SESSION['user_id']]);

            if ($notif) {
                // Marquer la notification comme lue
                Notification::markOneAsRead($notifId, $_SESSION['user_id']);

                // Redirection vers l'URL associée si elle existe
                if (!empty($notif['url'])) {
                    $role = $_SESSION['user_role'];
                    header('Location: ../../views/' . $role . '/' . $notif['url']);
                    exit;
                }
            }
        }

        // Si pas d'URL ou pas de notification valide, retour à la page précédente
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '../../index.php'));
        exit;

        // Marquer TOUTES les notifications de l'utilisateur comme lues
    case 'read_all':
        Notification::markAsRead($_SESSION['user_id']);
        $_SESSION['success'] = "✅ Toutes les notifications ont été marquées comme lues";
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '../../index.php'));
        exit;

        // Supprimer UNE notification
    case 'delete':
        if (isset($_GET['id'])) {
            $notifId = intval($_GET['id']);
            Notification::delete($notifId, $_SESSION['user_id']);
            $_SESSION['success'] = "🗑️ Notification supprimée";
        }
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '../../index.php'));
        exit;

        // Supprimer toutes les notifications lues
    case 'delete_all_read':
        Notification::deleteAllRead($_SESSION['user_id']);
        $_SESSION['success'] = "🗑️ Toutes les notifications lues ont été supprimées";
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '../../index.php'));
        exit;

        // Action inconnue : on renvoie à l'accueil
    default:
        header('Location: ../../index.php');
        exit;
}
