<?php

/**
 * Fichier  : views/demandeur/detail-demande.php
 * Objet    : Détail d'une demande (infos, PJ, historique) côté demandeur.
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/Demande.php';

AuthController::requireLogin();
AuthController::requireRole('demandeur');

$demandeId = $_GET['id'] ?? 0;
$demande   = Demande::getById($demandeId);

if (!$demande || $demande->userId != $_SESSION['user_id']) {
    $_SESSION['error'] = "Demande introuvable";
    header('Location: mes-demandes.php');
    exit;
}

$pageTitle  = 'Détails de la demande ' . $demande->id;
$historique = $demande->getHistorique();

// Pièces jointes
$db   = Database::getInstance()->getConnection();
$stmt = $db->prepare("
    SELECT pj.*, u.nom, u.prenom
    FROM pieces_jointes pj
    LEFT JOIN users u ON pj.uploaded_by = u.id
    WHERE pj.demande_id = ?
    ORDER BY pj.created_at DESC
");
$stmt->execute([$demandeId]);
$piecesJointes = $stmt->fetchAll(PDO::FETCH_ASSOC);

function formatFileSize($bytes)
{
    if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024)    return number_format($bytes / 1024, 2) . ' KB';
    return $bytes . ' octets';
}

function getFileIcon($filename)
{
    $ext   = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $icons = [
        'pdf'  => 'file-pdf text-danger',
        'doc'  => 'file-word text-primary',
        'docx' => 'file-word text-primary',
        'xls'  => 'file-excel text-success',
        'xlsx' => 'file-excel text-success',
        'jpg'  => 'file-image text-info',
        'jpeg' => 'file-image text-info',
        'png'  => 'file-image text-info',
    ];
    return $icons[$ext] ?? 'file text-secondary';
}

require_once __DIR__ . '/../layouts/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="dashboard.php">Accueil</a></li>
        <li class="breadcrumb-item"><a href="mes-demandes.php">Mes demandes</a></li>
        <li class="breadcrumb-item active">Demande <?= $demande->id ?></li>
    </ol>
</nav>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2><i class="fas fa-file-alt me-2"></i>Demande #<?= $demande->id ?></h2>
        <p class="text-muted mb-0">
            Créée le <?= date('d/m/Y à H:i', strtotime($demande->createdAt)) ?>
        </p>
    </div>
    <div>
        <?php if ($demande->peutEtreModifiee()): ?>
            <a href="modifier-demande.php?id=<?= $demande->id ?>"
                class="btn btn-outline-secondary">
                <i class="fas fa-edit me-2"></i>Modifier
            </a>
        <?php endif; ?>
        <a href="mes-demandes.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left me-2"></i>Retour
        </a>
    </div>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i><?= $_SESSION['success'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-8">
        <!-- Infos principales -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-0 py-3">
                <h5 class="mb-0">
                    <i class="fas fa-info-circle me-2"></i>Informations de la demande
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-4">
                    <label class="text-muted mb-1">Titre</label>
                    <h4><?= html_entity_decode($demande->titre, ENT_QUOTES) ?></h4>
                </div>

                <div class="row mb-4">
                    <div class="col-md-6">
                        <label class="text-muted mb-1">Type de besoin</label>
                        <div>
                            <span class="badge fs-6"
                                style="background-color: <?= $demande->typeBesoinCouleur ?>">
                                <i class="fas fa-<?= $demande->typeBesoinIcone ?> me-2"></i>
                                <?= htmlspecialchars($demande->typeBesoinLibelle) ?>
                            </span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted mb-1">Urgence</label>
                        <div><?= $demande->getBadgeUrgence() ?></div>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="text-muted mb-1">Description</label>
                    <p class="border-start border-4 border-primary ps-3 py-2 bg-light">
                        <?= nl2br(html_entity_decode($demande->description, ENT_QUOTES)) ?>
                    </p>
                </div>

                <div class="mb-4">
                    <label class="text-muted mb-1">Justification</label>
                    <p class="border-start border-4 border-warning ps-3 py-2 bg-light">
                        <em class="text-muted">
                            "<?= html_entity_decode($demande->justification, ENT_QUOTES) ?>"
                        </em>
                    </p>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <label class="text-muted mb-1">Budget estimé</label>
                        <p class="fs-5 fw-bold text-success">
                            <?php if ($demande->budgetEstime): ?>
                                <?= number_format($demande->budgetEstime, 2, ',', ' ') ?> DH
                            <?php else: ?>
                                <span class="text-muted">Non spécifié</span>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted mb-1">Date souhaitée</label>
                        <p class="fs-5">
                            <?php if ($demande->dateSouhaitee): ?>
                                <?= date('d/m/Y', strtotime($demande->dateSouhaitee)) ?>
                            <?php else: ?>
                                <span class="text-muted">Non spécifiée</span>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pièces jointes -->
        <?php if (!empty($piecesJointes)): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="mb-0">
                        <i class="fas fa-paperclip me-2"></i>
                        Pièces jointes (<?= count($piecesJointes) ?>)
                    </h5>
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        <?php foreach ($piecesJointes as $piece): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-<?= getFileIcon($piece['nom_original']) ?> fs-3 me-3"></i>
                                    <div>
                                        <div class="fw-bold">
                                            <?= htmlspecialchars($piece['nom_original']) ?>
                                        </div>
                                        <small class="text-muted">
                                            <?= formatFileSize($piece['taille']) ?>
                                            • <?= date('d/m/Y H:i', strtotime($piece['created_at'])) ?>
                                        </small>
                                    </div>
                                </div>
                                <a href="../../traitements/download-fichier.php?id=<?= $piece['id'] ?>"
                                    class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-download"></i> Télécharger
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Historique -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 py-3">
                <h5 class="mb-0">
                    <i class="fas fa-history me-2"></i>Historique des actions
                </h5>
            </div>
            <div class="card-body">
                <div class="timeline">
                    <?php foreach ($historique as $entry): ?>
                        <div class="timeline-item mb-3">
                            <div class="d-flex">
                                <div class="me-3">
                                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center"
                                        style="width: 40px; height: 40px;">
                                        <i class="fas fa-circle-notch"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between">
                                        <strong>
                                            <?= htmlspecialchars($entry['prenom'] . ' ' . $entry['nom']) ?>
                                        </strong>
                                        <small class="text-muted">
                                            <?= date('d/m/Y à H:i', strtotime($entry['created_at'])) ?>
                                        </small>
                                    </div>
                                    <p class="mb-1"><?= htmlspecialchars($entry['action']) ?></p>
                                    <?php if ($entry['details']): ?>
                                        <small class="text-muted">
                                            <?= htmlspecialchars($entry['details']) ?>
                                        </small>
                                    <?php endif; ?>
                                    <?php if ($entry['ancien_statut'] && $entry['nouveau_statut']): ?>
                                        <div class="mt-1">
                                            <span class="badge bg-secondary">
                                                <?= $entry['ancien_statut'] ?>
                                            </span>
                                            <i class="fas fa-arrow-right mx-1"></i>
                                            <span class="badge bg-primary">
                                                <?= $entry['nouveau_statut'] ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body text-center">
                <h6 class="text-muted mb-2">Statut actuel</h6>
                <div class="fs-4"><?= $demande->getBadgeStatut() ?></div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h6 class="mb-3">
                    <i class="fas fa-user me-2"></i>Demandeur
                </h6>
                <p class="mb-1">
                    <strong>
                        <?= htmlspecialchars($demande->demandeurPrenom . ' ' . $demande->demandeurNom) ?>
                    </strong>
                </p>
                <p class="mb-1 text-muted">
                    <?= htmlspecialchars($demande->demandeurEmail) ?>
                </p>
            </div>
        </div>

        <?php if ($demande->serviceAffecte): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <h6 class="mb-2">
                        <i class="fas fa-briefcase me-2"></i>Service affecté
                    </h6>
                    <p class="mb-0 fw-bold text-primary">
                        <?= htmlspecialchars($demande->serviceAffecte) ?>
                    </p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($demande->peutEtreModifiee()): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="mb-3">
                        <i class="fas fa-cog me-2"></i>Actions
                    </h6>
                    <a href="modifier-demande.php?id=<?= $demande->id ?>"
                        class="btn btn-outline-primary w-100 mb-2">
                        <i class="fas fa-edit me-2"></i>Modifier la demande
                    </a>
                    <a href="../../traitements/annuler-demande.php?id=<?= $demande->id ?>"
                        class="btn btn-outline-danger w-100"
                        onclick="return confirm('Voulez-vous vraiment annuler cette demande ?')">
                        <i class="fas fa-times me-2"></i>Annuler la demande
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>