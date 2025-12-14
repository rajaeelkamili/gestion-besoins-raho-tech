<?php

/**
 * Fichier  : models/PieceJointe.php
 * Objet    : Classe PieceJointe - Gestion des fichiers liés aux demandes.
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/Database.php';

class PieceJointe
{
    /** @var PDO */
    private $conn;

    /** @var string Nom de la table des fichiers */
    private $table = 'fichiers';

    /**
     * Initialise la connexion PDO via Database.
     */
    public function __construct()
    {
        $db          = new Database();
        $this->conn  = $db->getConnection();
    }

    /**
     * Crée un enregistrement de pièce jointe.
     *
     * @param array $data
     * @return bool
     */
    public function create($data)
    {
        $sql  = "INSERT INTO {$this->table} (demande_id, chemin, nom_original) 
                 VALUES (:demande_id, :chemin, :nom_original)";
        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            ':demande_id'  => $data['demande_id'],
            ':chemin'      => $data['chemin'],
            ':nom_original' => $data['nom_original']
        ]);
    }

    /**
     * Récupère toutes les pièces jointes d'une demande.
     *
     * @param int $demande_id
     * @return array
     */
    public function getByDemande($demande_id)
    {
        $sql  = "SELECT * FROM {$this->table} WHERE demande_id = :demande_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':demande_id' => $demande_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
