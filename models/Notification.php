<?php

/**
 * Fichier  : models/Notification.php
 * Objet    : Modèle Notification (création, lecture, suppression, statistiques).
 * Auteurs  : Rajae Elkamili , Houda Riad
 *
 * Adapté à la table : id, user_id, demande_id, type, titre, message, lu, url, created_at
 */

require_once __DIR__ . '/Database.php';

class Notification
{
    /**
     * Crée une nouvelle notification.
     *
     * @param int         $userId
     * @param int|null    $demandeId
     * @param string      $type
     * @param string      $titre
     * @param string      $message
     * @param string|null $url
     * @return bool
     */
    public static function create($userId, $demandeId, $type, $titre, $message, $url = null)
    {
        $db = Database::getInstance();

        // Si l'URL n'est pas fournie, on la génère vers le détail de la demande
        if (empty($url) && $demandeId) {
            $url = "detail-demande.php?id=" . $demandeId;
        }

        $sql = "INSERT INTO notifications (user_id, demande_id, type, titre, message, url, lu) 
                VALUES (?, ?, ?, ?, ?, ?, 0)";

        return $db->execute($sql, [
            $userId,
            $demandeId,
            $type,
            $titre,
            $message,
            $url
        ]);
    }

    /**
     * Récupère les notifications non lues d'un utilisateur.
     *
     * @param int $userId
     * @return array
     */
    public static function getUnread($userId)
    {
        $db  = Database::getInstance();
        // On trie par date décroissante (la plus récente en haut)
        $sql = "SELECT * FROM notifications WHERE user_id = ? AND lu = 0 ORDER BY created_at DESC";
        return $db->fetchAll($sql, [$userId]);
    }

    /**
     * Marque toutes les notifications d'un utilisateur comme lues.
     *
     * @param int $userId
     * @return bool
     */
    public static function markAsRead($userId)
    {
        $db  = Database::getInstance();
        $sql = "UPDATE notifications SET lu = 1 WHERE user_id = ?";
        return $db->execute($sql, [$userId]);
    }

    /**
     * Compte les notifications non lues d'un utilisateur.
     *
     * @param int $userId
     * @return int
     */
    public static function countUnread($userId)
    {
        $db     = Database::getInstance();
        $sql    = "SELECT COUNT(*) as total FROM notifications WHERE user_id = ? AND lu = 0";
        $result = $db->fetch($sql, [$userId]);
        return $result['total'] ?? 0;
    }

    /**
     * Récupère toutes les notifications (lues et non lues) avec la demande associée.
     *
     * @param int $userId
     * @param int $limit
     * @return array
     */
    public static function getAll($userId, $limit = 50)
    {
        $db  = Database::getInstance();
        $sql = "SELECT n.*, d.titre as demande_titre 
                FROM notifications n
                LEFT JOIN demandes d ON n.demande_id = d.id
                WHERE n.user_id = ?
                ORDER BY n.created_at DESC
                LIMIT ?";
        return $db->fetchAll($sql, [$userId, $limit]);
    }

    /**
     * Marque une seule notification comme lue.
     *
     * @param int $notificationId
     * @param int $userId
     * @return bool
     */
    public static function markOneAsRead($notificationId, $userId)
    {
        $db  = Database::getInstance();
        $sql = "UPDATE notifications SET lu = 1 WHERE id = ? AND user_id = ?";
        return $db->execute($sql, [$notificationId, $userId]);
    }

    /**
     * Supprime une notification précise.
     *
     * @param int $notificationId
     * @param int $userId
     * @return bool
     */
    public static function delete($notificationId, $userId)
    {
        $db  = Database::getInstance();
        $sql = "DELETE FROM notifications WHERE id = ? AND user_id = ?";
        return $db->execute($sql, [$notificationId, $userId]);
    }

    /**
     * Supprime toutes les notifications lues d'un utilisateur.
     *
     * @param int $userId
     * @return bool
     */
    public static function deleteAllRead($userId)
    {
        $db  = Database::getInstance();
        $sql = "DELETE FROM notifications WHERE user_id = ? AND lu = 1";
        return $db->execute($sql, [$userId]);
    }
}
