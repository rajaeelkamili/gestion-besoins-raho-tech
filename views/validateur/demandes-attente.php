<?php

/**
 * Page : Demandes en attente de validation
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/Demande.php';

AuthController::requireLogin();
AuthController::requireRole('validateur');

$userId   = $_SESSION['user_id'];
$demandes = Demande::getByValidateur($userId, ['statut' => 'en_attente']);

$pageTitle = 'Demandes à valider';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="fas fa-clock text-warning me-2"></i>Demandes en attente
    </h2>
    <span class="badge bg-warning text-dark fs-6">
        <?= count($demandes) ?> demande(s)
    </span>
</div>

<?php if (empty($demandes)): ?>
    <div class="card shadow-sm border-0 text-center py-5">
        <div class="card-body">
            <div class="mb-3">
                <i class="fas fa-check-circle fa-4x text-success opacity-50"></i>
            </div>
            <h4>Tout est à jour !</h4>
            <p class="text-muted">
                Vous n'avez aucune demande en attente de validation pour le moment.
            </p>
            <a href="dashboard.php" class="btn btn-outline-primary mt-2">
                Retour au tableau de bord
            </a>
        </div>
    </div>
<?php else: ?>
    <div class="row">
        <?php foreach ($demandes as $demande): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100 shadow-sm border-0 border-top border-4 border-warning fade-in-up">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-3">
                            <span class="badge"
                                style="background-color: <?= $demande->typeBesoinCouleur ?>">
                                <i class="fas fa-<?= $demande->typeBesoinIcone ?> me-1"></i>
                                <?= htmlspecialchars($demande->typeBesoinLibelle) ?>
                            </span>
                            <small class="text-muted">
                                <?= date('d/m/Y', strtotime($demande->createdAt)) ?>
                            </small>
                        </div>

                        <h5 class="card-title text-truncate"
                            title="<?= html_entity_decode($demande->titre, ENT_QUOTES) ?>">
                            <?= html_entity_decode($demande->titre, ENT_QUOTES) ?>
                        </h5>

                        <div class="d-flex align-items-center mb-3">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2"
                                style="width:30px; height:30px; font-size:12px;">
                                <?= strtoupper(substr($demande->demandeurPrenom, 0, 1) . substr($demande->demandeurNom, 0, 1)) ?>
                            </div>
                            <small class="text-muted">
                                <?= htmlspecialchars($demande->demandeurPrenom . ' ' . $demande->demandeurNom) ?>
                            </small>
                        </div>

                        <p class="card-text text-muted small">
                            <?= html_entity_decode(substr($demande->description, 0, 80), ENT_QUOTES) ?>...
                        </p>
                    </div>
                    <div class="card-footer bg-white border-0 pt-0 pb-3">
                        <div class="d-grid gap-2">
                            <a href="traiter-demande.php?id=<?= $demande->id ?>"
                                class="btn btn-primary">
                                <i class="fas fa-gavel me-2"></i>Traiter la demande
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>