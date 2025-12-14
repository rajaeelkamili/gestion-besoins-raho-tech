<?php

/**
 * Fichier  : traitements/annuler-demande.php
 * Objet    : Annuler une demande (espace demandeur uniquement).
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

session_start();
require_once '../config/database.php';

// Vérifier l'authentification et le rôle demandeur
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'demandeur') {
    $_SESSION['error'] = "Accès non autorisé";
    header('Location: ../views/auth/login.php');
    exit;
}

// Récupération et validation de l'identifiant de la demande
$demande_id = (int)($_GET['id'] ?? 0);
$user_id    = $_SESSION['user_id'];

if (!$demande_id) {
    $_SESSION['error'] = "Demande invalide";
    header('Location: ../views/demandeur/mes-demandes.php');
    exit;
}

try {
    $db = Database::getInstance()->getConnection();

    // Vérifier que la demande appartient au demandeur ET peut être annulée
    $stmt = $db->prepare("
        SELECT d.*, u.chef_id
        FROM demandes d
        LEFT JOIN users u ON d.user_id = u.id
        WHERE d.id = ? AND d.user_id = ? AND d.statut IN ('en_attente', 'en_cours_validation')
    ");
    $stmt->execute([$demande_id, $user_id]);
    $demande = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$demande) {
        $_SESSION['error'] = "Demande introuvable ou ne peut plus être annulée (statut: " . ($demande['statut'] ?? 'inconnu') . ")";
        header('Location: ../views/demandeur/mes-demandes.php');
        exit;
    }

    // Début de transaction : mise à jour + notifications + historique
    $db->beginTransaction();

    // Mettre à jour le statut de la demande
    $stmt = $db->prepare("UPDATE demandes SET statut = 'annulee' WHERE id = ?");
    $stmt->execute([$demande_id]);

    // Notifier le chef si la demande était suivie par un validateur
    if (!empty($demande['chef_id'])) {
        $stmt = $db->prepare("
            INSERT INTO notifications (user_id, demande_id, type, titre, message, url)
            VALUES (?, ?, 'commentaire', ?, ?, ?)
        ");
        $stmt->execute([
            $demande['chef_id'],
            $demande_id,
            'Demande annulée',
            "La demande #{$demande_id} a été annulée par le demandeur",
            "../views/validateur/detail-demande.php?id=$demande_id"
        ]);
    }

    // Enregistrer l'action dans l'historique
    $stmt = $db->prepare("
        INSERT INTO historique (demande_id, user_id, action, details, ancien_statut, nouveau_statut)
        VALUES (?, ?, 'annulation', ?, ?, 'annulee')
    ");
    $stmt->execute([
        $demande_id,
        $user_id,
        "Demande annulée par le demandeur",
        $demande['statut']
    ]);

    // Validation de la transaction
    $db->commit();

    $_SESSION['success'] = "✅ Demande #{$demande_id} annulée avec succès";
    header('Location: ../views/demandeur/mes-demandes.php');
    exit;
} catch (Exception $e) {
    // Annulation de la transaction en cas d'erreur
    if (isset($db)) {
        $db->rollBack();
    }
    error_log("Erreur annulation: " . $e->getMessage());
    $_SESSION['error'] = "❌ Erreur lors de l'annulation de la demande";
    header('Location: ../views/demandeur/mes-demandes.php');
    exit;
}
