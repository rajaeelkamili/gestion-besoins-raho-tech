<?php

/**
 * Fichier  : models/Database.php
 * Objet    : Classe Database - Gestion de la connexion PDO (pattern Singleton).
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../config/database.php';

class Database
{
    private $host     = DB_HOST;
    private $db_name  = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    private $charset  = DB_CHARSET;

    /** @var PDO|null */
    private $conn = null;

    /** @var Database|null Instance unique (Singleton) */
    private static $instance = null;

    /**
     * Constructeur privé : initialise immédiatement la connexion PDO.
     */
    private function __construct()
    {
        $this->connect();
    }

    /**
     * Retourne l'instance unique de Database (Singleton).
     *
     * @return Database
     */
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialise la connexion PDO avec les options de base.
     */
    private function connect()
    {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset={$this->charset}";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false
            ];

            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $e) {
            // Journalise l’erreur détaillée, mais affiche un message générique à l’utilisateur
            error_log("Erreur DB : " . $e->getMessage());
            die("Erreur de connexion à la base de données.");
        }
    }

    /**
     * Retourne l'instance PDO brute (à utiliser avec précaution).
     *
     * @return PDO|null
     */
    public function getConnection()
    {
        return $this->conn;
    }

    /**
     * Exécute une requête préparée (INSERT/UPDATE/DELETE).
     *
     * @param string $sql
     * @param array  $params
     * @return bool
     */
    public function execute($sql, $params = [])
    {
        try {
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Erreur SQL : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Récupère une seule ligne de résultat.
     *
     * @param string $sql
     * @param array  $params
     * @return array|false
     */
    public function fetch($sql, $params = [])
    {
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Erreur SQL : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Récupère toutes les lignes de résultat.
     *
     * @param string $sql
     * @param array  $params
     * @return array
     */
    public function fetchAll($sql, $params = [])
    {
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur SQL : " . $e->getMessage());
            return [];
        }
    }

    /**
     * Retourne l'identifiant de la dernière insertion.
     *
     * @return string
     */
    public function lastInsertId()
    {
        return $this->conn->lastInsertId();
    }

    /**
     * Empêche le clonage du Singleton.
     */
    private function __clone() {}

    /**
     * Empêche la désérialisation du Singleton.
     *
     * @throws Exception
     */
    public function __wakeup()
    {
        throw new Exception("Impossible de désérialiser un singleton.");
    }
}
