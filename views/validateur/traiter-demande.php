<?php
/**
 * Page : Traiter une demande (Validation/Rejet)
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/Demande.php';
require_once __DIR__ . '/../../models/Notification.php';
require_once __DIR__ . '/../../models/User.php';

AuthController::requireLogin();
AuthController::requireRole('validateur');

// CSRF
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // génération sécurisée 
}
// Vérification ID
if (empty($_GET['id'])) {
    header('Location: dashboard.php');
    exit;
}
$demande = Demande::getById($_GET['id']);

if (!$demande || $demande->statut !== 'en_attente') {
    $_SESSION['error'] = "Cette demande ne peut plus être traitée.";
    header('Location: dashboard.php');
    exit;
}

// Traitement POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Session expirée.";
    } else {
        $action      = $_POST['action'] ?? '';
        $commentaire = trim($_POST['commentaire'] ?? '');

        if (strlen($commentaire) < 5) {
            $error = "Le commentaire est obligatoire (min 5 caractères).";
        } else {
            $nouveauStatut = ($action === 'valider') ? 'validee' : 'rejetee';

            if ($demande->changerStatut($nouveauStatut, $commentaire)) {
                // Notification au demandeur
                $typeNotif   = ($action === 'valider') ? 'validation' : 'rejet';
                $titreNotif  = ($action === 'valider') ? 'Demande Validée ✅' : 'Demande Rejetée ❌';
                $messageNotif = "Votre demande " . $demande->id . " a été traitée par votre responsable.";

                Notification::create(
                    $demande->userId,
                    $demande->id,
                    $typeNotif,
                    $titreNotif,
                    $messageNotif,
                    "detail-demande.php?id=" . $demande->id
                );

                // Notification aux admins si validée
                if ($action === 'valider') {
                    $admins = User::getAll(['role' => 'admin']);

                    foreach ($admins as $admin) {
                        Notification::create(
                            $admin->id,
                            $demande->id,
                            'info',
                            'Action requise 💼',
                            "Une demande validée (#{$demande->id}) attend votre traitement final.",
                            "dashboard.php"
                        );
                    }
                }

                $_SESSION['success'] = ($action === 'valider')
                    ? "✅ Demande validée."
                    : "❌ Demande rejetée.";
                header('Location: dashboard.php');
                exit;
            } else {
                $error = "Erreur technique.";
            }
        }
    }
}

$pageTitle = "Traiter demande " . $demande->id;
require_once __DIR__ . '/../layouts/header.php';
?>

<style>
    .sticky-card {
        position: sticky;
        top: 20px;
        z-index: 90;
    }
    .bg-gradient-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: #fff;
    }
</style>

<div class="container pb-5">
    <div class="mb-4">
        <a href="dashboard.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Retour
        </a>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="row">
        <!-- Détails -->
        <div class="col-lg-7 mb-4">
            <div class="card border-0 shadow-lg h-100">
                <div class="card-header bg-gradient-header py-3 border-0">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-file-invoice me-2"></i>Détails
                        </h5>
                        <span class="badge bg-white text-dark">
                            Demande <?= $demande->id ?>
                        </span>
                    </div>
                </div>
                <div class="card-body p-4">
                    <div class="d-flex align-items-center mb-4 p-3 bg-light rounded border">
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3"
                             style="width:50px; height:50px; font-size:20px;">
                            <i class="fas fa-user"></i>
                        </div>
                        <div>
                            <h6 class="mb-0 fw-bold">
                                <?= htmlspecialchars($demande->demandeurPrenom . ' ' . $demande->demandeurNom) ?>
                            </h6>
                            <small class="text-muted">
                                <?= htmlspecialchars($demande->demandeurEmail) ?>
                            </small>
                        </div>
                    </div>

                    <h4 class="mb-3 text-primary">
                        <?= html_entity_decode($demande->titre, ENT_QUOTES) ?> 
                    </h4>

                    <span class="badge mb-3"
                          style="background-color: <?= $demande->typeBesoinCouleur ?>">
                        <?= htmlspecialchars($demande->typeBesoinLibelle) ?>
                    </span>

                    <div class="p-3 bg-light rounded border mt-2">
                        <?= nl2br(html_entity_decode($demande->description, ENT_QUOTES)) ?>
                    </div>

                    <div class="mt-3">
                        <small class="text-muted text-uppercase fw-bold">Justification</small>
                        <p class="fst-italic text-secondary">
                            "<?= html_entity_decode($demande->justification, ENT_QUOTES) ?>" 
                        </p>
                    </div>

                    <div class="row mt-4">
                        <div class="col-6">
                            <strong>Budget :</strong>
                            <?= number_format($demande->budgetEstime, 2) ?> DH
                        </div>
                        <div class="col-6">
                            <strong>Date :</strong>
                            <?= date('d/m/Y', strtotime($demande->dateSouhaitee)) ?> 
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Décision -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-lg sticky-card">
                <div class="card-header bg-dark text-white py-3">
                    <h5 class="mb-0">
                        <i class="fas fa-gavel me-2"></i>Décision
                    </h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" id="formTraitement">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="action" id="inputAction" value="">

                        <div class="mb-4">
                            <label class="form-label fw-bold">
                                Commentaire <span class="text-danger">*</span>
                            </label>
                            <textarea name="commentaire"
                                      id="commentaire"
                                      class="form-control"
                                      rows="5"
                                      required
                                      placeholder="Ex: Demande validée..."></textarea>
                        </div>

                        <div class="d-grid gap-3">
                            <button type="button"
                                    class="btn btn-success btn-lg"
                                    onclick="verifierEtOuvrirModal('valider')">
                                <i class="fas fa-check-circle me-2"></i>Valider
                            </button>
                            <button type="button"
                                    class="btn btn-outline-danger btn-lg"
                                    onclick="verifierEtOuvrirModal('rejeter')">
                                <i class="fas fa-times-circle me-2"></i>Rejeter
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal valider -->
<div class="modal fade" id="modalValider" tabindex="-1" data-bs-backdrop="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Confirmer la validation</h5>
                <button type="button" class="btn-close btn-close-white"
                        data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Êtes-vous sûr de vouloir <strong>valider</strong> cette demande ?</p>
            </div>
            <div class="modal-footer">
                <button type="button"
                        class="btn btn-light"
                        data-bs-dismiss="modal">Annuler</button>
                <button type="button"
                        class="btn btn-success"
                        onclick="submitForm('valider')">Oui, valider</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal rejeter -->
<div class="modal fade" id="modalRejeter" tabindex="-1" data-bs-backdrop="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Confirmer le rejet</h5>
                <button type="button" class="btn-close btn-close-white"
                        data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Êtes-vous sûr de vouloir <strong>rejeter</strong> cette demande ?</p>
            </div>
            <div class="modal-footer">
                <button type="button"
                        class="btn btn-light"
                        data-bs-dismiss="modal">Annuler</button>
                <button type="button"
                        class="btn btn-danger"
                        onclick="submitForm('rejeter')">Oui, rejeter</button>
            </div>
        </div>
    </div>
</div>

<script>
function verifierEtOuvrirModal(action) {
    const commentaire = document.getElementById('commentaire').value.trim();

    if (commentaire.length < 5) {
        alert("⚠️ Le commentaire est obligatoire (min 5 caractères) !");
        document.getElementById('commentaire').focus();
        return;
    }

    document.getElementById('inputAction').value = action;

    let modal;
    if (action === 'valider') {
        modal = new bootstrap.Modal(document.getElementById('modalValider'));
    } else {
        modal = new bootstrap.Modal(document.getElementById('modalRejeter'));
    }
    modal.show();
}

function submitForm(action) {
    document.getElementById('formTraitement').submit();
}
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>