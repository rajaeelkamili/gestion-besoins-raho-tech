<?php

/**
 * Fichier  : models/Historique.php
 * Objet    : Classe Historique - Suivi des actions sur les demandes.
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once 'Database.php';

class Historique
{
    /**
     * Ajoute une nouvelle entrée dans l'historique.
     *
     * @param int    $demandeId
     * @param int    $userId
     * @param string $action
     * @param string $details
     * @return void
     */
    public static function add($demandeId, $userId, $action, $details = "")
    {
        $db  = Database::getInstance();
        $sql = "INSERT INTO historique (demande_id, user_id, action, details) VALUES (?, ?, ?, ?)";
        $db->execute($sql, [$demandeId, $userId, $action, $details]);
    }

    /**
     * Récupère l'historique lié à une demande.
     *
     * @param int $demandeId
     * @return array
     */
    public static function getByDemande($demandeId)
    {
        $db  = Database::getInstance();
        $sql = "SELECT h.*, u.nom, u.prenom FROM historique h 
                JOIN users u ON h.user_id = u.id 
                WHERE h.demande_id = ? ORDER BY h.created_at DESC";
        return $db->fetchAll($sql, [$demandeId]);
    }
}
