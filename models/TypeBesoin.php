<?php

/**
 * Fichier  : models/TypeBesoin.php
 * Objet    : Classe TypeBesoin - Gestion des types de besoins (CRUD, listes).
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/Database.php';

class TypeBesoin
{
    /** @var Database */
    private $db;

    public $id;
    public $libelle;
    public $description;
    public $icone;
    public $couleur;
    public $actif;
    public $createdAt;

    /**
     * Initialise la connexion via Database.
     */
    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Récupère tous les types de besoins actifs (pour les formulaires).
     *
     * @return TypeBesoin[]
     */
    public static function getAllActifs()
    {
        $db      = Database::getInstance();
        $sql     = "SELECT * FROM types_besoins WHERE actif = 1 ORDER BY libelle";
        $results = $db->fetchAll($sql);

        $types = [];
        foreach ($results as $data) {
            $type = new self();
            $type->hydrate($data);
            $types[] = $type;
        }

        return $types;
    }

    /**
     * Récupère tous les types (vue admin).
     *
     * @return TypeBesoin[]
     */
    public static function getAll()
    {
        $db      = Database::getInstance();
        $sql     = "SELECT * FROM types_besoins ORDER BY libelle";
        $results = $db->fetchAll($sql);

        $types = [];
        foreach ($results as $data) {
            $type = new self();
            $type->hydrate($data);
            $types[] = $type;
        }

        return $types;
    }

    /**
     * Récupère un type de besoin par son identifiant.
     *
     * @param int $id
     * @return TypeBesoin|null
     */
    public static function getById($id)
    {
        $db  = Database::getInstance();
        $sql = "SELECT * FROM types_besoins WHERE id = ?";
        $data = $db->fetch($sql, [$id]);

        if ($data) {
            $type = new self();
            $type->hydrate($data);
            return $type;
        }
        return null;
    }

    /**
     * Crée un nouveau type de besoin.
     *
     * @return bool
     */
    public function create()
    {
        $sql = "INSERT INTO types_besoins (libelle, description, icone, couleur, actif) 
                VALUES (?, ?, ?, ?, ?)";

        $params = [
            $this->libelle,
            $this->description,
            $this->icone,
            $this->couleur,
            $this->actif ? 1 : 0
        ];

        if ($this->db->execute($sql, $params)) {
            $this->id = $this->db->lastInsertId();
            return true;
        }
        return false;
    }

    /**
     * Met à jour un type de besoin existant.
     *
     * @return bool
     */
    public function update()
    {
        $sql = "UPDATE types_besoins 
                SET libelle = ?, description = ?, icone = ?, couleur = ?, actif = ?
                WHERE id = ?";

        $params = [
            $this->libelle,
            $this->description,
            $this->icone,
            $this->couleur,
            $this->actif ? 1 : 0,
            $this->id
        ];

        return $this->db->execute($sql, $params);
    }

    /**
     * Supprime un type si aucune demande n'y est rattachée.
     *
     * @return bool
     */
    public function delete()
    {
        // Vérifie la présence de demandes associées
        $sql    = "SELECT COUNT(*) as count FROM demandes WHERE type_besoin_id = ?";
        $result = $this->db->fetch($sql, [$this->id]);

        if ($result['count'] > 0) {
            // On ne supprime pas si des demandes existent
            return false;
        }

        $sql = "DELETE FROM types_besoins WHERE id = ?";
        return $this->db->execute($sql, [$this->id]);
    }

    /**
     * Hydrate l'objet à partir d'un tableau associatif.
     *
     * @param array $data
     * @return void
     */
    private function hydrate($data)
    {
        $this->id          = $data['id'] ?? null;
        $this->libelle     = $data['libelle'] ?? null;
        $this->description = $data['description'] ?? null;
        $this->icone       = $data['icone'] ?? 'box';
        $this->couleur     = $data['couleur'] ?? '#6B7280';
        $this->actif       = $data['actif'] ?? true;
        $this->createdAt   = $data['created_at'] ?? null;
    }
}
