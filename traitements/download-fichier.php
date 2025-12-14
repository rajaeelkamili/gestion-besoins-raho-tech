<?php

/**
 * Fichier  : traitements/download-fichier.php
 * Objet    : Téléchargement sécurisé de fichiers liés aux demandes.
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

session_start();
require_once __DIR__ . '/../config/database.php';   // configuration + constantes
require_once __DIR__ . '/../models/Database.php';   // classe Database (Singleton)

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    die("Accès non autorisé");
}

// Récupération sécurisée de l'identifiant de la pièce jointe
$piece_id = (int)($_GET['id'] ?? 0);

if (!$piece_id) {
    die("Fichier introuvable");
}

try {
    $db = Database::getInstance()->getConnection();

    // Récupérer le fichier + infos de la demande et du chef
    $stmt = $db->prepare("
        SELECT pj.*, d.user_id as demandeur_id, u.chef_id
        FROM pieces_jointes pj
        JOIN demandes d ON pj.demande_id = d.id
        LEFT JOIN users u ON d.user_id = u.id
        WHERE pj.id = ?
    ");
    $stmt->execute([$piece_id]);
    $piece = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$piece) {
        die("Fichier introuvable");
    }

    // CONTRÔLE D'ACCÈS
    $user_id   = $_SESSION['user_id'];
    $user_role = $_SESSION['user_role'];
    $has_access = false;

    // Admin a accès à tout
    if ($user_role === 'admin') {
        $has_access = true;
    }
    // Demandeur : uniquement ses propres demandes
    elseif ($user_role === 'demandeur' && $piece['demandeur_id'] == $user_id) {
        $has_access = true;
    }
    // Validateur : demandes de son équipe
    elseif ($user_role === 'validateur' && $piece['chef_id'] == $user_id) {
        $has_access = true;
    }

    if (!$has_access) {
        die("Vous n'avez pas accès à ce fichier");
    }

    // Construction du chemin physique du fichier sur le serveur
    $relativePath = ltrim($piece['chemin'], '/'); // enlève un éventuel / initial
    $filepath     = realpath(__DIR__ . '/../' . $relativePath);

    if (!$filepath || !file_exists($filepath)) {
        die("Fichier physique introuvable sur le serveur");
    }

    // Forcer le téléchargement avec les bons en-têtes
    header('Content-Type: ' . $piece['type_mime']);
    header('Content-Disposition: attachment; filename="' . $piece['nom_original'] . '"');
    header('Content-Length: ' . filesize($filepath));
    header('Cache-Control: must-revalidate');
    header('Pragma: public');

    // Lire et envoyer le fichier au navigateur
    readfile($filepath);
    exit;
} catch (Exception $e) {
    error_log("Erreur téléchargement: " . $e->getMessage());
    die("Erreur lors du téléchargement");
}
