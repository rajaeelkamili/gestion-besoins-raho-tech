<?php

/**
 * Fichier  : views/demandeur/modifier-demande.php
 * Objet    : Modifier une demande (statut encore modifiable) côté demandeur.
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/Demande.php';
require_once __DIR__ . '/../../models/TypeBesoin.php';

AuthController::requireLogin();
AuthController::requireRole('demandeur');

$error = '';

// Récupération de la demande
if (!isset($_GET['id'])) {
    $_SESSION['error'] = "ID de demande manquant";
    header('Location: dashboard.php');
    exit;
}

$demande      = Demande::getById($_GET['id']);
$currentUser  = AuthController::getCurrentUser();

// Sécurité : on ne modifie que SES demandes et seulement si modifiable
if (!$demande || $demande->userId !== $currentUser->id) {
    $_SESSION['error'] = "Demande introuvable ou accès non autorisé";
    header('Location: mes-demandes.php');
    exit;
}

if (!$demande->peutEtreModifiee()) {
    $_SESSION['error'] = "Cette demande ne peut plus être modifiée (statut : " . $demande->statut . ")";
    header('Location: detail-demande.php?id=' . $demande->id);
    exit;
}

// Traitement mise à jour
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre         = trim($_POST['titre'] ?? '');
    $description   = trim($_POST['description'] ?? '');
    $justification = trim($_POST['justification'] ?? '');

    // Validations
    if (empty($titre)) {
        $error = "Le titre est obligatoire";
    } elseif (empty($description) || strlen($description) < 20) {
        $error = "La description doit contenir au moins 20 caractères";
    } elseif (empty($justification)) {
        $error = "La justification est obligatoire";
    } else {
        $demande->titre         = htmlspecialchars($titre);
        $demande->typeBesoinId  = (int)($_POST['type_besoin_id']);
        $demande->description   = htmlspecialchars($description);
        $demande->urgence       = $_POST['urgence'];
        $demande->dateSouhaitee = $_POST['date_souhaitee'] ?: null;
        $demande->budgetEstime  = !empty($_POST['budget_estime']) ? (float)$_POST['budget_estime'] : null;
        $demande->justification = htmlspecialchars($justification);

        if ($demande->update()) {
            $_SESSION['success'] = "Demande modifiée avec succès !";
            header('Location: detail-demande.php?id=' . $demande->id);
            exit;
        } else {
            $error = "❌ Erreur lors de la modification";
        }
    }
}

$types     = TypeBesoin::getAllActifs();
$pageTitle = "Modifier demande " . $demande->id;

require_once __DIR__ . '/../layouts/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="dashboard.php">Accueil</a></li>
        <li class="breadcrumb-item"><a href="mes-demandes.php">Mes demandes</a></li>
        <li class="breadcrumb-item">
            <a href="detail-demande.php?id=<?= $demande->id ?>">Demande <?= $demande->id ?></a>
        </li>
        <li class="breadcrumb-item active">Modifier</li>
    </ol>
</nav>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-0 shadow-lg">
            <div class="card-header bg-gradient py-3 border-0"
                style="background: linear-gradient(135deg, #F59E0B, #D97706);">
                <h5 class="mb-0 text-white">
                    <i class="fas fa-edit me-2"></i>Modifier la demande <?= $demande->id ?>
                </h5>
            </div>
            <div class="card-body p-4">

                <div class="alert alert-warning border-0 mb-4">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Attention :</strong> Vous ne pourrez plus modifier cette demande après validation.
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" id="modifierForm">

                    <!-- Détails du besoin -->
                    <h6 class="text-muted text-uppercase small fw-bold mb-3 border-bottom pb-2">
                        <i class="fas fa-info-circle me-2"></i>Détails du besoin
                    </h6>

                    <div class="row g-3 mb-3">
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">
                                Titre <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                name="titre"
                                class="form-control"
                                required
                                value="<?= htmlspecialchars(html_entity_decode($demande->titre, ENT_QUOTES)) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">
                                Type <span class="text-danger">*</span>
                            </label>
                            <select name="type_besoin_id" class="form-select" required>
                                <?php foreach ($types as $t): ?>
                                    <option value="<?= $t->id ?>" <?= $t->id == $demande->typeBesoinId ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($t->libelle) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">
                            Description <span class="text-danger">*</span>
                        </label>
                        <textarea name="description"
                            class="form-control"
                            rows="4"
                            required
                            minlength="20"><?= htmlspecialchars(html_entity_decode($demande->description, ENT_QUOTES)) ?></textarea>
                        <small class="text-muted">Minimum 20 caractères</small>
                    </div>

                    <hr class="my-4">

                    <!-- Contraintes & budget -->
                    <h6 class="text-muted text-uppercase small fw-bold mb-3 border-bottom pb-2">
                        <i class="fas fa-sliders-h me-2"></i>Contraintes & Budget
                    </h6>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold d-block mb-2">
                                Urgence <span class="text-danger">*</span>
                            </label>
                            <div class="d-flex gap-3 mt-2">
                                <div class="form-check">
                                    <input class="form-check-input"
                                        type="radio"
                                        name="urgence"
                                        value="faible"
                                        id="urg1"
                                        <?= $demande->urgence === 'faible' ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="urg1">
                                        <span class="badge bg-secondary">⚪ Faible</span>
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input"
                                        type="radio"
                                        name="urgence"
                                        value="moyenne"
                                        id="urg2"
                                        <?= $demande->urgence === 'moyenne' ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="urg2">
                                        <span class="badge bg-warning text-dark">🟡 Moyenne</span>
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input"
                                        type="radio"
                                        name="urgence"
                                        value="urgente"
                                        id="urg3"
                                        <?= $demande->urgence === 'urgente' ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="urg3">
                                        <span class="badge bg-danger">🔴 Urgente</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Date souhaitée</label>
                            <input type="date"
                                name="date_souhaitee"
                                class="form-control"
                                min="<?= date('Y-m-d') ?>"
                                value="<?= $demande->dateSouhaitee ?>">
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Budget (DH)</label>
                            <div class="input-group">
                                <input type="number"
                                    name="budget_estime"
                                    class="form-control"
                                    placeholder="0.00"
                                    step="0.01"
                                    min="0"
                                    value="<?= $demande->budgetEstime ?>">
                                <span class="input-group-text">DH</span>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">
                                Justification <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                name="justification"
                                class="form-control"
                                required
                                value="<?= htmlspecialchars(html_entity_decode($demande->justification, ENT_QUOTES)) ?>">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <a href="detail-demande.php?id=<?= $demande->id ?>" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Annuler
                        </a>
                        <button type="submit" class="btn btn-warning text-white px-5">
                            <i class="fas fa-save me-2"></i>Enregistrer
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('modifierForm').addEventListener('submit', function(e) {
        const description = document.querySelector('[name="description"]').value;
        if (description.length < 20) {
            e.preventDefault();
            alert('❌ La description doit contenir au moins 20 caractères');
            return false;
        }
        if (!confirm('✅ Confirmer les modifications ?')) {
            e.preventDefault();
            return false;
        }
    });
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>