<?php

/**
 * Page : Mon Profil
 * Accessible par : Tous les utilisateurs connectés
 * Auteurs   : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/User.php';

AuthController::requireLogin();

$user = AuthController::getCurrentUser();
$msg  = "";

// Mise à jour du téléphone uniquement
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $telephone      = trim($_POST['telephone'] ?? '');
    $user->telephone = $telephone;

    if ($user->update()) { // update() en BDD
        $msg = "<div class='alert alert-success'>✅ Informations mises à jour avec succès !</div>";
    } else {
        $msg = "<div class='alert alert-danger'>❌ Erreur lors de la mise à jour.</div>";
    }
}

$pageTitle = "Mon Profil";
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-primary">Mon Profil</h2>
        <a href="../../index.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Retour au tableau de bord
        </a>
    </div>

    <div class="row justify-content-center">
        <!-- Carte gauche -->
        <div class="col-md-4 mb-4">
            <div class="card border-0 shadow-lg text-center h-100">
                <div class="card-body py-5">
                    <div class="mb-4 position-relative d-inline-block">
                        <div class="rounded-circle bg-primary text-white d-flex align-items-center
                                    justify-content-center mx-auto shadow"
                            style="width: 120px; height: 120px; font-size: 3rem; font-weight: bold;">
                            <?= htmlspecialchars($user->getInitials()) ?>
                        </div>
                        <span class="position-absolute bottom-0 end-0 badge rounded-pill bg-success
                                     border border-white p-2">
                            <i class="fas fa-circle"></i> En ligne
                        </span>
                    </div>

                    <h4 class="fw-bold mb-1"><?= htmlspecialchars($user->getFullName()) ?></h4>
                    <p class="text-muted mb-3"><?= htmlspecialchars($user->email) ?></p>

                    <div class="d-flex justify-content-center gap-2 mb-4">
                        <span class="badge bg-primary px-3 py-2 text-uppercase">
                            <?= htmlspecialchars($user->role) ?>
                        </span>
                        <span class="badge bg-light text-dark border px-3 py-2">
                            <?= htmlspecialchars($user->service) ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Carte droite -->
        <div class="col-md-8">
            <div class="card border-0 shadow-lg">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="mb-0">
                        <i class="fas fa-user-edit me-2 text-primary"></i>Mes Informations
                    </h5>
                </div>
                <div class="card-body p-4">
                    <?= $msg ?>

                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label text-muted small fw-bold">Prénom</label>
                                <input type="text" class="form-control bg-light"
                                    value="<?= htmlspecialchars($user->prenom) ?>" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-muted small fw-bold">Nom</label>
                                <input type="text" class="form-control bg-light"
                                    value="<?= htmlspecialchars($user->nom) ?>" readonly>
                            </div>

                            <div class="col-12">
                                <label class="form-label text-muted small fw-bold">Email professionnel</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light">
                                        <i class="fas fa-envelope"></i>
                                    </span>
                                    <input type="text" class="form-control bg-light"
                                        value="<?= htmlspecialchars($user->email) ?>" readonly>
                                </div>
                                <small class="text-muted">
                                    <?php if ($user->role === 'admin'): ?>
                                        <i class="fas fa-info-circle me-1"></i>
                                        Ceci est votre identifiant de connexion principal.
                                    <?php else: ?>
                                        Contactez l'admin pour changer votre email.
                                    <?php endif; ?>
                                </small>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label text-muted small fw-bold">
                                    Service / Département
                                </label>
                                <input type="text" class="form-control bg-light"
                                    value="<?= htmlspecialchars($user->service) ?>" readonly>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label text-muted small fw-bold">Date d'embauche</label>
                                <input type="text" class="form-control bg-light"
                                    value="<?= date('d/m/Y', strtotime($user->dateEmbauche)) ?>" readonly>
                            </div>

                            <div class="col-12">
                                <hr>
                                <h6 class="text-primary mb-3">
                                    <i class="fas fa-pen me-2"></i>Informations modifiables
                                </h6>
                            </div>

                            <div class="col-md-12">
                                <label class="form-label fw-bold">Numéro de téléphone</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-phone"></i>
                                    </span>
                                    <input type="text"
                                        name="telephone"
                                        class="form-control"
                                        value="<?= htmlspecialchars($user->telephone) ?>"
                                        placeholder="06..."
                                        required>
                                </div>
                            </div>

                            <div class="col-12 mt-4 text-end">
                                <button type="submit" class="btn btn-primary px-4">
                                    <i class="fas fa-save me-2"></i>Enregistrer les modifications
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>