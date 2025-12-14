<?php

/**
 * Fichier  : models/User.php
 * Objet    : Classe User - Gestion des utilisateurs (auth, CRUD, stats).
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/Database.php';

class User
{
    /** @var Database */
    private $db;

    public $id;
    public $nom;
    public $prenom;
    public $email;
    public $password;
    public $telephone;
    public $role;
    public $service;
    public $chefId;
    public $statut;
    public $photoProfil;
    public $dateEmbauche;
    public $createdAt;

    /**
     * Initialise la connexion via Database.
     */
    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Authentifie un utilisateur par email et mot de passe.
     *
     * @param string $email
     * @param string $password
     * @return User|false
     */
    public static function authenticate($email, $password)
    {
        $db      = Database::getInstance();
        $sql     = "SELECT * FROM users WHERE email = ? AND statut = 'actif'";
        $userData = $db->fetch($sql, [$email]);

        if ($userData && password_verify($password, $userData['password'])) {
            $user = new self();
            $user->hydrate($userData);
            return $user;
        }
        return false;
    }

    /**
     * Récupère un utilisateur par son identifiant.
     *
     * @param int $id
     * @return User|null
     */
    public static function getById($id)
    {
        $db      = Database::getInstance();
        $sql     = "SELECT * FROM users WHERE id = ?";
        $userData = $db->fetch($sql, [$id]);

        if ($userData) {
            $user = new self();
            $user->hydrate($userData);
            return $user;
        }
        return null;
    }

    /**
     * Récupère la liste des utilisateurs avec des filtres optionnels.
     *
     * @param array $filters
     * @return User[]
     */
    public static function getAll($filters = [])
    {
        $db   = Database::getInstance();
        $sql  = "SELECT * FROM users WHERE 1=1";
        $params = [];

        if (isset($filters['role'])) {
            $sql      .= " AND role = ?";
            $params[] = $filters['role'];
        }

        if (isset($filters['service'])) {
            $sql      .= " AND service = ?";
            $params[] = $filters['service'];
        }

        $sql     .= " ORDER BY nom, prenom";
        $results  = $db->fetchAll($sql, $params);

        $users = [];
        foreach ($results as $userData) {
            $user = new self();
            $user->hydrate($userData);
            $users[] = $user;
        }
        return $users;
    }

    /**
     * Crée un nouvel utilisateur.
     *
     * @return bool
     */
    public function create()
    {
        $sql = "INSERT INTO users (nom, prenom, email, password, telephone, role, service, chef_id, date_embauche) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $hashedPassword = password_hash($this->password, PASSWORD_DEFAULT);
        $params = [
            $this->nom,
            $this->prenom,
            $this->email,
            $hashedPassword,
            $this->telephone,
            $this->role,
            $this->service,
            $this->chefId,
            $this->dateEmbauche
        ];

        if ($this->db->execute($sql, $params)) {
            $this->id = $this->db->lastInsertId();
            return true;
        }
        return false;
    }

    /**
     * Met à jour les informations d'un utilisateur existant.
     *
     * @return bool
     */
    public function update()
    {
        $sql = "UPDATE users 
                SET nom = ?, prenom = ?, email = ?, telephone = ?, 
                    service = ?, chef_id = ?, statut = ?
                WHERE id = ?";

        $params = [
            $this->nom,
            $this->prenom,
            $this->email,
            $this->telephone,
            $this->service,
            $this->chefId,
            $this->statut,
            $this->id
        ];

        return $this->db->execute($sql, $params);
    }

    /**
     * Vérifie si l'utilisateur a un rôle donné.
     *
     * @param string $roleName
     * @return bool
     */
    public function hasRole($roleName)
    {
        return strtolower($this->role) === strtolower($roleName);
    }

    /**
     * Retourne le nom complet (Prénom Nom).
     *
     * @return string
     */
    public function getFullName()
    {
        return $this->prenom . ' ' . $this->nom;
    }

    /**
     * Retourne les initiales de l'utilisateur.
     *
     * @return string
     */
    public function getInitials()
    {
        return strtoupper(substr($this->prenom, 0, 1) . substr($this->nom, 0, 1));
    }

    /**
     * Hydrate l'objet User à partir d'un tableau associatif.
     *
     * @param array $data
     * @return void
     */
    private function hydrate($data)
    {
        $this->id          = $data['id'] ?? null;
        $this->nom         = $data['nom'] ?? null;
        $this->prenom      = $data['prenom'] ?? null;
        $this->email       = $data['email'] ?? null;
        $this->password    = $data['password'] ?? null;
        $this->telephone   = $data['telephone'] ?? null;
        $this->role        = $data['role'] ?? 'demandeur';
        $this->service     = $data['service'] ?? null;
        $this->chefId      = $data['chef_id'] ?? null;
        $this->statut      = $data['statut'] ?? 'actif';
        $this->photoProfil = $data['photo_profil'] ?? null;
        $this->dateEmbauche = $data['date_embauche'] ?? null;
        $this->createdAt   = $data['created_at'] ?? null;
    }

    /**
     * Compte le nombre de demandes associées à l'utilisateur.
     *
     * @return int
     */
    public function getNombreDemandes()
    {
        $sql = "SELECT COUNT(*) as total FROM demandes WHERE user_id = ?";
        return $this->db->fetch($sql, [$this->id])['total'] ?? 0;
    }

    /**
     * Récupère les employés rattachés à un chef donné.
     *
     * @param int $chefId
     * @return User[]
     */
    public static function getEmployesParChef($chefId)
    {
        $db      = Database::getInstance();
        $sql     = "SELECT * FROM users WHERE chef_id = ? AND statut = 'actif' ORDER BY nom";
        $results = $db->fetchAll($sql, [$chefId]);

        $users = [];
        foreach ($results as $userData) {
            $user = new self();
            $user->hydrate($userData);
            $users[] = $user;
        }
        return $users;
    }

    /**
     * Statistiques de validation pour un validateur (demandes validées/rejetées).
     *
     * @return array|false
     */
    public function getStatistiquesValidateur()
    {
        $sql = "SELECT 
                COUNT(DISTINCT d.id) as total_demandes,
                SUM(CASE WHEN v.action = 'validee' THEN 1 ELSE 0 END) as validees,
                SUM(CASE WHEN v.action = 'rejetee' THEN 1 ELSE 0 END) as rejetees
                FROM demandes d
                JOIN users u ON d.user_id = u.id
                LEFT JOIN validations v ON d.id = v.demande_id AND v.validateur_id = ?
                WHERE u.chef_id = ?";

        return $this->db->fetch($sql, [$this->id, $this->id]);
    }
}
