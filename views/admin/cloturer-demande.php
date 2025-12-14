<?php

/**
 * Fichier  : views/admin/cloturer-demande.php
 * Objet    : Clôturer une demande validée (passage au statut "traitee").
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/Demande.php';

AuthController::requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id      = $_POST['id'];
    $demande = Demande::getById($id);

    if ($demande && $demande->statut === 'validee') {
        // L'admin passe le statut à "traitee"
        $demande->changerStatut(
            'traitee',
            "Demande traitée et clôturée par l'administrateur."
        );
    }
}

// Retour au dashboard admin
header('Location: dashboard.php');
exit;
