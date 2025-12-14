<?php

/**
 * Fichier  : models/Demande.php
 * Objet    : Classe Demande - Gestion des demandes (CRUD, filtres, statistiques).
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/Database.php';

class Demande
{
    /** @var Database */
    private $db;

    // Champs principaux
    public $id;
    public $userId;
    public $typeBesoinId;
    public $titre;
    public $description;
    public $urgence;
    public $statut;
    public $serviceAffecte;
    public $dateSouhaitee;
    public $budgetEstime;
    public $justification;
    public $createdAt;
    public $updatedAt;

    // Propriétés étendues (résultant des jointures)
    public $demandeurNom;
    public $demandeurPrenom;
    public $demandeurEmail;
    public $typeBesoinLibelle;
    public $typeBesoinCouleur;
    public $typeBesoinIcone;

    /**
     * Initialise la connexion via le singleton Database.
     */
    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Crée une nouvelle demande en base et ajoute une entrée d'historique.
     *
     * @return bool
     */
    public function create()
    {
        $sql = "INSERT INTO demandes (user_id, type_besoin_id, titre, description, urgence, 
                date_souhaitee, budget_estime, justification, statut) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'en_attente')";

        $params = [
            $this->userId,
            $this->typeBesoinId,
            $this->titre,
            $this->description,
            $this->urgence,
            $this->dateSouhaitee,
            $this->budgetEstime,
            $this->justification
        ];

        if ($this->db->execute($sql, $params)) {
            $this->id = $this->db->lastInsertId();

            // Créer l'historique de création
            $this->ajouterHistorique('Creation', 'Création de la demande', null, 'en_attente');

            return true;
        }
        return false;
    }

    /**
     * Récupère une demande par son identifiant.
     *
     * @param int $id
     * @return Demande|null
     */
    public static function getById($id)
    {
        $db = Database::getInstance();

        $sql = "SELECT d.*, 
                u.nom as demandeur_nom, u.prenom as demandeur_prenom, u.email as demandeur_email,
                tb.libelle as type_besoin_libelle, tb.couleur as type_besoin_couleur, tb.icone as type_besoin_icone
                FROM demandes d
                JOIN users u ON d.user_id = u.id
                JOIN types_besoins tb ON d.type_besoin_id = tb.id
                WHERE d.id = ?";

        $data = $db->fetch($sql, [$id]);

        if ($data) {
            $demande = new self();
            $demande->hydrate($data);
            return $demande;
        }
        return null;
    }

    /**
     * Récupère toutes les demandes avec filtres possibles (user, statut, urgence, type).
     *
     * @param array $filters
     * @return Demande[]
     */
    public static function getAll($filters = [])
    {
        $db = Database::getInstance();

        $sql = "SELECT d.*, 
                u.nom as demandeur_nom, u.prenom as demandeur_prenom, u.email as demandeur_email,
                tb.libelle as type_besoin_libelle, tb.couleur as type_besoin_couleur, tb.icone as type_besoin_icone
                FROM demandes d
                JOIN users u ON d.user_id = u.id
                JOIN types_besoins tb ON d.type_besoin_id = tb.id
                WHERE 1=1";

        $params = [];

        // Filtre par utilisateur
        if (isset($filters['user_id'])) {
            $sql      .= " AND d.user_id = ?";
            $params[] = $filters['user_id'];
        }

        // Filtre par statut
        if (isset($filters['statut'])) {
            $sql      .= " AND d.statut = ?";
            $params[] = $filters['statut'];
        }

        // Filtre par urgence
        if (isset($filters['urgence'])) {
            $sql      .= " AND d.urgence = ?";
            $params[] = $filters['urgence'];
        }

        // Filtre par type
        if (isset($filters['type_besoin_id'])) {
            $sql      .= " AND d.type_besoin_id = ?";
            $params[] = $filters['type_besoin_id'];
        }

        $sql .= " ORDER BY d.created_at DESC";

        $results  = $db->fetchAll($sql, $params);
        $demandes = [];

        foreach ($results as $data) {
            $demande = new self();
            $demande->hydrate($data);
            $demandes[] = $demande;
        }

        return $demandes;
    }

    /**
     * Récupère les demandes d'un validateur avec plusieurs filtres (statut, date, type, demandeur).
     *
     * @param int   $validateurId
     * @param array $filters
     * @return Demande[]
     */
    public static function getByValidateur($validateurId, $filters = [])
    {
        $db = Database::getInstance();

        $sql = "SELECT d.*, 
                u.nom as demandeur_nom, u.prenom as demandeur_prenom, u.email as demandeur_email,
                tb.libelle as type_besoin_libelle, tb.couleur as type_besoin_couleur, tb.icone as type_besoin_icone
                FROM demandes d
                JOIN users u ON d.user_id = u.id
                JOIN types_besoins tb ON d.type_besoin_id = tb.id
                WHERE u.chef_id = ?";

        $params = [$validateurId];

        // 1. Filtre STATUT
        if (!empty($filters['statut'])) {
            $sql      .= " AND d.statut = ?";
            $params[] = $filters['statut'];
        }

        // 2. Filtre DATE
        if (!empty($filters['date'])) {
            $sql      .= " AND DATE(d.created_at) = ?";
            $params[] = $filters['date'];
        }

        // 3. Filtre TYPE
        if (!empty($filters['type'])) {
            $sql      .= " AND d.type_besoin_id = ?";
            $params[] = $filters['type'];
        }

        $sql .= " ORDER BY d.created_at DESC";

        $results  = $db->fetchAll($sql, $params);
        $demandes = [];

        foreach ($results as $data) {
            $demande = new self();
            $demande->hydrate($data);

            // 4. Filtre DEMANDEUR (recherche nom/prénom côté PHP)
            if (!empty($filters['demandeur'])) {
                $search   = strtolower($filters['demandeur']);
                $fullName = strtolower($demande->demandeurNom . ' ' . $demande->demandeurPrenom);

                // Si le nom ne contient pas la recherche, on ignore cette demande
                if (strpos($fullName, $search) === false) {
                    continue;
                }
            }

            $demandes[] = $demande;
        }

        return $demandes;
    }

    /**
     * Met à jour une demande encore en attente et ajoute une entrée d'historique.
     *
     * @return bool
     */
    public function update()
    {
        $sql = "UPDATE demandes 
                SET type_besoin_id = ?, titre = ?, description = ?, urgence = ?,
                    date_souhaitee = ?, budget_estime = ?, justification = ?
                WHERE id = ? AND statut = 'en_attente'";

        $params = [
            $this->typeBesoinId,
            $this->titre,
            $this->description,
            $this->urgence,
            $this->dateSouhaitee,
            $this->budgetEstime,
            $this->justification,
            $this->id
        ];

        if ($this->db->execute($sql, $params)) {
            $this->ajouterHistorique('Modification', 'Modification de la demande');
            return true;
        }
        return false;
    }

    /**
     * Change le statut d'une demande et journalise l'action dans l'historique.
     *
     * @param string      $nouveauStatut
     * @param string|null $commentaire
     * @return bool
     */
    public function changerStatut($nouveauStatut, $commentaire = null)
    {
        $ancienStatut = $this->statut;

        $sql = "UPDATE demandes SET statut = ? WHERE id = ?";

        if ($this->db->execute($sql, [$nouveauStatut, $this->id])) {
            $this->statut = $nouveauStatut;
            $this->ajouterHistorique('changement_statut', $commentaire, $ancienStatut, $nouveauStatut);
            return true;
        }
        return false;
    }

    /**
     * Vérifie si la demande est encore dans un état modifiable.
     *
     * @return bool
     */
    public function peutEtreModifiee()
    {
        return $this->statut === 'en_attente';
    }

    /**
     * Retourne les statistiques de demandes pour un utilisateur donné.
     *
     * @param int $userId
     * @return array|false
     */
    public static function getStatistiquesUtilisateur($userId)
    {
        $db = Database::getInstance();

        $sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) as en_attente,
                SUM(CASE WHEN statut = 'validee' THEN 1 ELSE 0 END) as validees,
                SUM(CASE WHEN statut = 'rejetee' THEN 1 ELSE 0 END) as rejetees,
                SUM(CASE WHEN statut = 'traitee' THEN 1 ELSE 0 END) as traitees
                FROM demandes 
                WHERE user_id = ?";

        return $db->fetch($sql, [$userId]);
    }

    /**
     * Ajoute une entrée dans l'historique de la demande.
     *
     * @param string      $action
     * @param string|null $details
     * @param string|null $ancienStatut
     * @param string|null $nouveauStatut
     * @return void
     */
    private function ajouterHistorique($action, $details = null, $ancienStatut = null, $nouveauStatut = null)
    {
        $sql = "INSERT INTO historique (demande_id, user_id, action, details, ancien_statut, nouveau_statut)
                VALUES (?, ?, ?, ?, ?, ?)";

        $params = [
            $this->id,
            $this->userId,
            $action,
            $details,
            $ancienStatut,
            $nouveauStatut
        ];

        $this->db->execute($sql, $params);
    }

    /**
     * Récupère l'historique complet de la demande.
     *
     * @return array
     */
    public function getHistorique()
    {
        $sql = "SELECT h.*, u.nom, u.prenom 
                FROM historique h
                JOIN users u ON h.user_id = u.id
                WHERE h.demande_id = ?
                ORDER BY h.created_at DESC";

        return $this->db->fetchAll($sql, [$this->id]);
    }

    /**
     * Hydrate l'objet Demande à partir d'un tableau associatif.
     *
     * @param array $data
     * @return void
     */
    private function hydrate($data)
    {
        $this->id             = $data['id'] ?? null;
        $this->userId         = $data['user_id'] ?? null;
        $this->typeBesoinId   = $data['type_besoin_id'] ?? null;
        $this->titre          = $data['titre'] ?? null;
        $this->description    = $data['description'] ?? null;
        $this->urgence        = $data['urgence'] ?? 'moyenne';
        $this->statut         = $data['statut'] ?? 'en_attente';
        $this->serviceAffecte = $data['service_affecte'] ?? null;
        $this->dateSouhaitee  = $data['date_souhaitee'] ?? null;
        $this->budgetEstime   = $data['budget_estime'] ?? null;
        $this->justification  = $data['justification'] ?? null;
        $this->createdAt      = $data['created_at'] ?? null;
        $this->updatedAt      = $data['updated_at'] ?? null;

        // Propriétés étendues (jointures)
        $this->demandeurNom       = $data['demandeur_nom'] ?? null;
        $this->demandeurPrenom    = $data['demandeur_prenom'] ?? null;
        $this->demandeurEmail     = $data['demandeur_email'] ?? null;
        $this->typeBesoinLibelle  = $data['type_besoin_libelle'] ?? null;
        $this->typeBesoinCouleur  = $data['type_besoin_couleur'] ?? null;
        $this->typeBesoinIcone    = $data['type_besoin_icone'] ?? null;
    }

    /**
     * Retourne le badge HTML correspondant au statut actuel.
     *
     * @return string
     */
    public function getBadgeStatut()
    {
        $badges = [
            'en_attente'         => '<span class="badge bg-secondary">En attente</span>',
            'en_cours_validation' => '<span class="badge bg-warning">En cours</span>',
            'validee'            => '<span class="badge bg-success">Validée</span>',
            'rejetee'            => '<span class="badge bg-danger">Rejetée</span>',
            'traitee'            => '<span class="badge bg-info">Traitée</span>',
            'annulee'            => '<span class="badge bg-dark">Annulée</span>'
        ];

        return $badges[$this->statut] ?? $this->statut;
    }

    /**
     * Retourne le badge HTML correspondant au niveau d'urgence.
     *
     * @return string
     */
    public function getBadgeUrgence()
    {
        $badges = [
            'faible'  => '<span class="badge badge-faible">Faible</span>',
            'moyenne' => '<span class="badge badge-moyenne">Moyenne</span>',
            'urgente' => '<span class="badge badge-urgent">Urgente</span>'
        ];

        return $badges[$this->urgence] ?? $this->urgence;
    }

    /**
     * Statistiques globales pour l'admin (totaux, par statut, par urgence, etc.).
     *
     * @return array
     */
    public static function getStatistiquesGlobales()
    {
        $db    = Database::getInstance();
        $stats = [];

        // Total demandes
        $sql            = "SELECT COUNT(*) as total FROM demandes";
        $stats['total'] = $db->fetch($sql)['total'];

        // Par statut
        $sql                 = "SELECT statut, COUNT(*) as count FROM demandes GROUP BY statut";
        $stats['par_statut'] = $db->fetchAll($sql);

        // Par urgence
        $sql                  = "SELECT urgence, COUNT(*) as count FROM demandes GROUP BY urgence";
        $stats['par_urgence'] = $db->fetchAll($sql);

        // Ce mois
        $sql              = "SELECT COUNT(*) as count FROM demandes 
                             WHERE MONTH(created_at) = MONTH(CURRENT_DATE())";
        $stats['ce_mois'] = $db->fetch($sql)['count'];

        // Budget total pour les demandes validées ou traitées
        $sql                    = "SELECT SUM(budget_estime) as total FROM demandes 
                                   WHERE statut IN ('validee', 'traitee')";
        $stats['budget_total']  = $db->fetch($sql)['total'] ?? 0;

        return $stats;
    }

    /**
     * Recherche globale de demandes avec filtres éventuels.
     *
     * @param string $terme
     * @param array  $filters
     * @return Demande[]
     */
    public static function rechercher($terme, $filters = [])
    {
        $db = Database::getInstance();

        $sql = "SELECT d.*, 
                u.nom as demandeur_nom, u.prenom as demandeur_prenom,
                tb.libelle as type_besoin_libelle, tb.couleur as type_besoin_couleur
                FROM demandes d
                JOIN users u ON d.user_id = u.id
                JOIN types_besoins tb ON d.type_besoin_id = tb.id
                WHERE (d.titre LIKE ? OR d.description LIKE ? OR u.nom LIKE ? OR u.prenom LIKE ?)";

        $params = ["%$terme%", "%$terme%", "%$terme%", "%$terme%"];

        if (!empty($filters['statut'])) {
            $sql      .= " AND d.statut = ?";
            $params[] = $filters['statut'];
        }

        if (!empty($filters['urgence'])) {
            $sql      .= " AND d.urgence = ?";
            $params[] = $filters['urgence'];
        }

        $sql .= " ORDER BY d.created_at DESC LIMIT 50";

        $results  = $db->fetchAll($sql, $params);
        $demandes = [];

        foreach ($results as $data) {
            $demande = new self();
            $demande->hydrate($data);
            $demandes[] = $demande;
        }

        return $demandes;
    }

    /**
     * Récupère les demandes récentes (par défaut sur 7 jours).
     *
     * @param int $limit
     * @return Demande[]
     */
    public static function getRecentes($limit = 10)
    {
        $db = Database::getInstance();

        $sql = "SELECT d.*, 
                u.nom as demandeur_nom, u.prenom as demandeur_prenom,
                tb.libelle as type_besoin_libelle, tb.couleur as type_besoin_couleur
                FROM demandes d
                JOIN users u ON d.user_id = u.id
                JOIN types_besoins tb ON d.type_besoin_id = tb.id
                WHERE d.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                ORDER BY d.created_at DESC
                LIMIT ?";

        $results  = $db->fetchAll($sql, [$limit]);
        $demandes = [];

        foreach ($results as $data) {
            $demande = new self();
            $demande->hydrate($data);
            $demandes[] = $demande;
        }

        return $demandes;
    }
}
