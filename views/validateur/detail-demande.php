<?php

/**
 * Page : Détail demande (Vue seule)
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/Demande.php';

AuthController::requireLogin();

$currentUser = AuthController::getCurrentUser();

if (!isset($_GET['id'])) {
    header('Location: dashboard.php');
    exit;
}

$demande = Demande::getById($_GET['id']);
if (!$demande) {
    header('Location: dashboard.php');
    exit;
}

$pageTitle = "Détail : Demande " . $demande->id;
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="container">
    <a href="dashboard.php" class="btn btn-outline-secondary mb-3">
        <i class="fas fa-arrow-left"></i> Retour
    </a>

    <div class="card shadow-lg">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <h4 class="mb-0">
                <?= html_entity_decode($demande->titre, ENT_QUOTES) ?>
            </h4>
            <?= $demande->getBadgeStatut() ?>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <h6 class="text-muted">Description</h6>
                    <p class="lead fs-6">
                        <?= nl2br(html_entity_decode($demande->description, ENT_QUOTES)) ?>
                    </p>

                    <hr>
                    <div class="row mt-4">
                        <div class="col-6">
                            <strong>Demandeur :</strong><br>
                            <?= htmlspecialchars($demande->demandeurPrenom . ' ' . $demande->demandeurNom) ?>
                        </div>
                        <div class="col-6">
                            <strong>Date souhaitée :</strong><br>
                            <?= date('d/m/Y', strtotime($demande->dateSouhaitee)) ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 border-start">
                    <h6 class="text-muted">Info Budget</h6>
                    <h3 class="text-success">
                        <?= number_format($demande->budgetEstime, 2) ?> DH
                    </h3>
                    <p class="text-muted small">
                        Justification : <br>
                        <?= html_entity_decode($demande->justification, ENT_QUOTES) ?>
                    </p>
                </div>
            </div>
        </div>
        <div class="card-footer bg-white">
            <h6 class="small fw-bold">Historique</h6>
            <ul class="list-unstyled small text-muted">
                <li>
                    <i class="fas fa-circle text-primary me-2"></i>
                    Créée le <?= $demande->createdAt ?>
                </li>
            </ul>

            <a href="../admin/imprimer-demande.php?id=<?= $demande->id ?>"
                target="_blank"
                class="btn btn-dark">
                <i class="fas fa-print me-2"></i>Imprimer / Sauvegarder en PDF
            </a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>