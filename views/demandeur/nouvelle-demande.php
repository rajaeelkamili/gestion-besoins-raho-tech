<?php

/**
 * Fichier  : views/demandeur/nouvelle-demande.php
 * Objet    : Création d'une nouvelle demande (avec upload de pièces jointes).
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/TypeBesoin.php';
require_once __DIR__ . '/../../models/Demande.php';

AuthController::requireLogin();
AuthController::requireRole('demandeur');

$error   = '';
$success = '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $titre         = trim($_POST['titre'] ?? '');
    $typeBesoinId  = (int)($_POST['type_besoin_id'] ?? 0);
    $description   = trim($_POST['description'] ?? '');
    $urgence       = $_POST['urgence'] ?? 'moyenne';
    $dateSouhaitee = $_POST['date_souhaitee'] ?? null;
    $budgetEstime  = !empty($_POST['budget_estime']) ? (float)$_POST['budget_estime'] : null;
    $justification = trim($_POST['justification'] ?? '');

    if (empty($titre)) {
        $error = "Le titre est obligatoire";
    } elseif (empty($typeBesoinId)) {
        $error = "Le type de besoin est obligatoire";
    } elseif (empty($description) || strlen($description) < 20) {
        $error = "La description doit contenir au moins 20 caractères";
    } elseif (empty($justification)) {
        $error = "La justification est obligatoire";
    } else {
        $demande               = new Demande();
        $demande->userId       = $_SESSION['user_id'];
        $demande->titre        = htmlspecialchars($titre);
        $demande->typeBesoinId = $typeBesoinId;
        $demande->description  = htmlspecialchars($description);
        $demande->urgence      = $urgence;
        $demande->dateSouhaitee = $dateSouhaitee ?: null;
        $demande->budgetEstime  = $budgetEstime;
        $demande->justification = htmlspecialchars($justification);

        if ($demande->create()) {

            if (isset($_FILES['fichiers']) && $_FILES['fichiers']['error'][0] != UPLOAD_ERR_NO_FILE) {
                $uploadResult = uploadFichiers($demande->id, $_FILES['fichiers']);
                if (!empty($uploadResult['errors'])) {
                    $_SESSION['warning'] =
                        "Demande créée mais certains fichiers ont été rejetés : " .
                        implode(', ', $uploadResult['errors']);
                }
            }

            notifierValidateur($demande->id);

            $db  = Database::getInstance();
            $sql = "INSERT INTO historique (demande_id, user_id, action, details, nouveau_statut)
                    VALUES (?, ?, 'creation', ?, 'en_attente')";
            $db->execute($sql, [
                $demande->id,
                $_SESSION['user_id'],
                "Création de la demande: $titre"
            ]);

            $_SESSION['success'] = "✅ Demande Numéro: " . $demande->id . " créée avec succès !";
            header('Location: mes-demandes.php');
            exit;
        } else {
            $error = "❌ Erreur lors de l'enregistrement de la demande";
        }
    }
}

// Types de besoins
$typesBesoins = TypeBesoin::getAllActifs();

$pageTitle = "Nouvelle demande";

require_once __DIR__ . '/../layouts/header.php';

/**
 * Upload des fichiers avec validation stricte.
 */
function uploadFichiers($demandeId, $files)
{
    $uploadDir = __DIR__ . '/../../public/uploads/demandes/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $MAX_FILE_SIZE      = 5 * 1024 * 1024; // 5 MB
    $ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'];
    $ALLOWED_MIMES      = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/jpg',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
    ];

    $db           = Database::getInstance();
    $totalFiles   = count($files['name']);
    $uploadedCount = 0;
    $errors        = [];

    for ($i = 0; $i < $totalFiles; $i++) {
        if ($files['error'][$i] == UPLOAD_ERR_OK) {
            $fileName = $files['name'][$i];
            $fileTmp  = $files['tmp_name'][$i];
            $fileSize = $files['size'][$i];
            $fileType = $files['type'][$i];

            $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            if (!in_array($extension, $ALLOWED_EXTENSIONS)) {
                $errors[] = "$fileName rejeté (extension $extension non autorisée)";
                continue;
            }

            if (!in_array($fileType, $ALLOWED_MIMES)) {
                $errors[] = "$fileName rejeté (type MIME non autorisé)";
                continue;
            }

            if ($fileSize > $MAX_FILE_SIZE) {
                $sizeMB  = round($fileSize / 1024 / 1024, 2);
                $errors[] = "$fileName rejeté (taille $sizeMB MB > 5 MB)";
                continue;
            }

            $uniqueName  = uniqid() . '_' . time() . '.' . $extension;
            $destination = $uploadDir . $uniqueName;

            if (move_uploaded_file($fileTmp, $destination)) {
                $sql = "INSERT INTO pieces_jointes
                        (demande_id, nom_fichier, nom_original, type_mime, taille, chemin, uploaded_by)
                        VALUES (?, ?, ?, ?, ?, ?, ?)";
                $db->execute($sql, [
                    $demandeId,
                    $uniqueName,
                    $fileName,
                    $fileType,
                    $fileSize,
                    'public/uploads/demandes/' . $uniqueName,
                    $_SESSION['user_id']
                ]);
                $uploadedCount++;
            } else {
                $errors[] = "$fileName : erreur de téléversement";
            }
        }
    }

    return [
        'uploaded' => $uploadedCount,
        'errors'   => $errors
    ];
}

/**
 * Notification du validateur hiérarchique.
 */
function notifierValidateur($demandeId)
{
    $db          = Database::getInstance();
    $currentUser = AuthController::getCurrentUser();

    if ($currentUser->chefId) {
        $sql     = "INSERT INTO notifications (user_id, demande_id, type, titre, message, url)
                    VALUES (?, ?, 'nouvelle_demande', ?, ?, ?)";
        $titre   = "Nouvelle demande à valider";
        $message = $currentUser->getFullName() . " a soumis une nouvelle demande";
        $url     = "../validateur/detail-demande.php?id=$demandeId";
        $db->execute($sql, [$currentUser->chefId, $demandeId, $titre, $message, $url]);
    }
}
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-0 shadow-lg mb-5">
            <div class="card-header bg-gradient py-3 border-0"
                style="background: linear-gradient(135deg, #2563EB, #7C3AED);">
                <h5 class="mb-0 text-white">
                    <i class="fas fa-plus-circle me-2"></i>Créer une nouvelle demande
                </h5>
            </div>
            <div class="card-body p-4">

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?= $_SESSION['success'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['warning'])): ?>
                    <div class="alert alert-warning alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle me-2"></i><?= $_SESSION['warning'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['warning']); ?>
                <?php endif; ?>

                <form action="" method="POST" enctype="multipart/form-data" id="demandeForm">

                    <!-- Détails du besoin -->
                    <h6 class="text-muted text-uppercase small fw-bold mb-3 border-bottom pb-2">
                        <i class="fas fa-info-circle me-2"></i>Détails du besoin
                    </h6>

                    <div class="row g-3 mb-3">
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">
                                <i class="fas fa-heading me-2 text-primary"></i>
                                Titre de la demande <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                name="titre"
                                class="form-control"
                                required
                                placeholder="Ex: MacBook Pro M3 pour développement"
                                value="<?= htmlspecialchars($_POST['titre'] ?? '') ?>">
                            <small class="text-muted">Soyez concis et précis</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">
                                <i class="fas fa-tag me-2 text-primary"></i>
                                Type de besoin <span class="text-danger">*</span>
                            </label>
                            <select name="type_besoin_id" class="form-select" required>
                                <option value="">-- Sélectionnez un type --</option>
                                <?php foreach ($typesBesoins as $type): ?>
                                    <option value="<?= $type->id ?>"
                                        <?= (isset($_POST['type_besoin_id'])
                                            && $_POST['type_besoin_id'] == $type->id) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($type->libelle) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">
                            <i class="fas fa-align-left me-2 text-primary"></i>
                            Description détaillée <span class="text-danger">*</span>
                        </label>
                        <textarea name="description"
                            class="form-control"
                            rows="4"
                            required
                            minlength="20"
                            placeholder="Décrivez votre besoin avec précision (référence, quantité, contexte, caractéristiques techniques...)"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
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
                                <i class="fas fa-exclamation-circle me-2 text-primary"></i>
                                Niveau d'urgence <span class="text-danger">*</span>
                            </label>
                            <div class="d-flex gap-3 mt-2">
                                <div class="form-check">
                                    <input class="form-check-input"
                                        type="radio"
                                        name="urgence"
                                        value="faible"
                                        id="urg1"
                                        <?= (isset($_POST['urgence']) && $_POST['urgence'] === 'faible') ? 'checked' : '' ?>>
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
                                        <?= (!isset($_POST['urgence']) || $_POST['urgence'] === 'moyenne') ? 'checked' : '' ?>>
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
                                        <?= (isset($_POST['urgence']) && $_POST['urgence'] === 'urgente') ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="urg3">
                                        <span class="badge bg-danger">🔴 Urgente</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">
                                <i class="fas fa-calendar me-2 text-primary"></i>Date souhaitée
                            </label>
                            <input type="date"
                                name="date_souhaitee"
                                class="form-control"
                                min="<?= date('Y-m-d') ?>"
                                value="<?= htmlspecialchars($_POST['date_souhaitee'] ?? '') ?>">
                            <small class="text-muted">Optionnel</small>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">
                                <i class="fas fa-coins me-2 text-primary"></i>Budget estimé
                            </label>
                            <div class="input-group">
                                <input type="number"
                                    name="budget_estime"
                                    class="form-control"
                                    placeholder="0.00"
                                    step="0.01"
                                    min="0"
                                    value="<?= htmlspecialchars($_POST['budget_estime'] ?? '') ?>">
                                <span class="input-group-text">DH</span>
                            </div>
                            <small class="text-muted">Optionnel</small>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">
                                <i class="fas fa-comment-dots me-2 text-primary"></i>
                                Justification <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                name="justification"
                                class="form-control"
                                required
                                placeholder="Pourquoi ce besoin est-il nécessaire maintenant ?"
                                value="<?= htmlspecialchars($_POST['justification'] ?? '') ?>">
                            <small class="text-muted">Cette information aide à la validation</small>
                        </div>
                    </div>

                    <!-- Pièces jointes -->
                    <div class="mb-4">
                        <label class="form-label fw-semibold">
                            <i class="fas fa-paperclip me-2 text-primary"></i>Pièces jointes
                        </label>
                        <input type="file"
                            class="form-control"
                            name="fichiers[]"
                            multiple
                            accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.xls,.xlsx"
                            id="fichiers">
                        <small class="text-muted d-block mt-1">
                            <i class="fas fa-info-circle me-1"></i>
                            <strong>Formats autorisés :</strong> PDF, Word, Excel, Images (JPG, PNG)
                        </small>
                        <small class="text-danger d-block">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            <strong>Taille maximale :</strong> 5 MB par fichier
                        </small>
                    </div>

                    <div class="alert alert-info border-0">
                        <i class="fas fa-lightbulb me-2"></i>
                        <strong>À savoir :</strong> Votre demande sera envoyée à votre responsable hiérarchique pour validation.
                        Vous recevrez une notification dès qu'une action sera effectuée.
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <a href="dashboard.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Annuler
                        </a>
                        <button type="submit" class="btn btn-primary px-5">
                            <i class="fas fa-paper-plane me-2"></i>Envoyer la demande
                        </button>
                    </div>

                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h6 class="card-title">
                    <i class="fas fa-lightbulb text-warning me-2"></i>Conseils pour une demande efficace
                </h6>
                <ul class="mb-0 small">
                    <li>Soyez <strong>précis</strong> dans le titre (modèle, référence si possible).</li>
                    <li>Justifiez <strong>clairement</strong> votre besoin.</li>
                    <li>Joignez un <strong>devis</strong> ou une fiche technique si disponible.</li>
                    <li>Indiquez l'urgence <strong>réelle</strong> pour prioriser les validations.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('demandeForm').addEventListener('submit', function(e) {
        const description = document.querySelector('[name="description"]').value;
        const justification = document.querySelector('[name="justification"]').value;

        if (description.length < 20) {
            e.preventDefault();
            alert('❌ La description doit contenir au moins 20 caractères');
            return false;
        }

        if (justification.length < 10) {
            e.preventDefault();
            alert('❌ La justification doit contenir au moins 10 caractères');
            return false;
        }

        const fichiers = document.getElementById('fichiers').files;
        const maxSize = 5 * 1024 * 1024;

        for (let i = 0; i < fichiers.length; i++) {
            if (fichiers[i].size > maxSize) {
                e.preventDefault();
                const sizeMB = (fichiers[i].size / 1024 / 1024).toFixed(2);
                alert(`❌ Le fichier "${fichiers[i].name}" est trop volumineux (${sizeMB} MB).\n\nTaille maximale autorisée : 5 MB`);
                return false;
            }

            const allowedExt = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'xls', 'xlsx'];
            const fileName = fichiers[i].name;
            const ext = fileName.split('.').pop().toLowerCase();

            if (!allowedExt.includes(ext)) {
                e.preventDefault();
                alert(`❌ Le fichier "${fileName}" n'est pas autorisé.\n\nFormats acceptés : PDF, Word, Excel, Images`);
                return false;
            }
        }

        const urgence = document.querySelector('[name="urgence"]:checked').value;
        if (urgence === 'urgente') {
            if (!confirm('⚠️ Vous avez marqué cette demande comme URGENTE. Confirmez-vous ?')) {
                e.preventDefault();
                return false;
            }
        }
    });
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>