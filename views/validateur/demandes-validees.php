<?php

/**
 * Page : Historique des validations
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/Demande.php';

AuthController::requireLogin();
AuthController::requireRole('validateur');

$userId   = $_SESSION['user_id'];
$demandes = Demande::getByValidateur($userId, ['statut' => 'validee']);
$historique = array_filter($demandes, function ($d) {
    return $d->statut !== 'en_attente';
});

$pageTitle = 'Historique Validations';
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="fas fa-check-double text-success me-2"></i>Historique des validations
    </h2>
    <a href="dashboard.php" class="btn btn-outline-secondary">Retour</a>
</div>

<div class="row">
    <div class="card-body p-0">
        <?php if (empty($historique)): ?>
            <div class="col-12 text-center py-5">
                Aucune demande validée dans l'historique.
            </div>
        <?php else: ?>
            <?php foreach ($historique as $d): ?>
                <div class="col-md-6 mb-3">
                    <div class="card shadow-sm border-start border-4
                        <?= $d->statut === 'validee' ? 'border-success' : 'border-info' ?>">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <h5 class="card-title">
                                    <?= html_entity_decode($d->titre, ENT_QUOTES) ?>
                                </h5>
                                <?= $d->getBadgeStatut() ?>
                            </div>
                            <p class="text-muted small mb-2">
                                Demandé par :
                                <strong>
                                    <?= htmlspecialchars($d->demandeurPrenom . ' ' . $d->demandeurNom) ?>
                                </strong>
                            </p>
                            <p class="card-text">
                                <?= html_entity_decode(substr($d->description, 0, 100), ENT_QUOTES) ?>...
                            </p>
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <small class="text-muted">
                                    <i class="far fa-clock"></i>
                                    <?= date('d/m/Y', strtotime($d->createdAt)) ?>
                                </small>
                                <a href="detail-demande.php?id=<?= $d->id ?>"
                                    class="btn btn-sm btn-outline-primary">
                                    Voir détails
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>