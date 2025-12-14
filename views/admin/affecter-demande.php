<?php

/**
 * Fichier  : views/admin/affecter-demande.php
 * Objet    : Affectation d'une demande validée à un service (DSI, RH, Achats...).
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/Demande.php';
require_once __DIR__ . '/../../models/Notification.php';

AuthController::requireLogin();
AuthController::requireRole('admin');

if (!isset($_GET['id'])) {
    header('Location: dashboard.php');
    exit;
}

$demande = Demande::getById($_GET['id']);

// On ne traite que les demandes validées par le chef
if (!$demande || $demande->statut !== 'validee') {
    $_SESSION['error'] = "Seules les demandes validées peuvent être affectées.";
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $service     = $_POST['service'] ?? '';
    $commentaire = trim($_POST['commentaire'] ?? '');

    if (empty($service)) {
        $error = "Veuillez choisir un service.";
    } else {
        // Mise à jour : statut + service affecté
        $db  = Database::getInstance();
        $sql = "UPDATE demandes SET statut = 'traitee', service_affecte = ? WHERE id = ?";
        $db->execute($sql, [$service, $demande->id]);

        // Notification à l'employé
        Notification::create(
            $demande->userId,
            $demande->id,
            'success',
            'Demande Traitée 🎉',
            "Votre demande {$demande->id} a été transmise au service $service pour achat/exécution.",
            "detail-demande.php?id=" . $demande->id
        );

        $_SESSION['success'] = "Demande affectée au service $service avec succès.";
        header('Location: dashboard.php');
        exit;
    }
}

require_once __DIR__ . '/../layouts/header.php';
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-lg">
                <div class="card-header bg-dark text-white py-3">
                    <h5 class="mb-0">
                        <i class="fas fa-tasks me-2"></i>Traitement Final & Affectation
                    </h5>
                </div>
                <div class="card-body p-4">

                    <div class="resume-demande border mb-4 p-3 bg-light rounded">
                        <h5 class="h6 fw-bold">Résumé de la demande</h5>
                        <p class="mb-1">
                            <strong>Titre :</strong>
                            <?= html_entity_decode($demande->titre, ENT_QUOTES) ?>
                        </p>
                        <p class="mb-1">
                            <strong>Employé :</strong>
                            <?= htmlspecialchars($demande->demandeurPrenom . ' ' . $demande->demandeurNom) ?>
                        </p>
                        <p class="mb-0">
                            <strong>Budget :</strong>
                            <?= number_format($demande->budgetEstime, 2) ?> DH
                        </p>
                    </div>

                    <form method="POST">
                        <div class="mb-4">
                            <label class="form-label fw-bold">
                                1. Affecter au service compétent <span class="text-danger">*</span>
                            </label>
                            <select name="service" class="form-select form-select-lg" required>
                                <option value="">-- Choisir le service --</option>
                                <option value="Service Achats">🛒 Service Achats (Matériel, Fournitures)</option>
                                <option value="DSI">💻 DSI (Logiciels, Réseau, PC)</option>
                                <option value="RH">👥 Ressources Humaines (Formation)</option>
                                <option value="Moyens Généraux">🏢 Moyens Généraux (Mobilier, Travaux)</option>
                                <option value="Comptabilité">💰 Comptabilité / Finance</option>
                            </select>
                            <div class="form-text">Ce service recevra l'ordre d'exécution.</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">2. Note de clôture (Optionnel)</label>
                            <textarea name="commentaire" class="form-control" rows="3"
                                placeholder="Ex: Matériel commandé chez le fournisseur, livraison sous 48h."></textarea>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="fas fa-check-double me-2"></i>Confirmer le traitement
                            </button>
                            <a href="dashboard.php" class="btn btn-outline-secondary">Annuler</a>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>