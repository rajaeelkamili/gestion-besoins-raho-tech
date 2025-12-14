<?php

/**
 * Fichier  : views/demandeur/mes-demandes.php
 * Objet    : Liste filtrable de toutes les demandes de l'utilisateur.
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/Demande.php';
require_once __DIR__ . '/../../models/TypeBesoin.php';

AuthController::requireLogin();
AuthController::requireRole('demandeur');

$pageTitle   = 'Mes demandes';
$currentUser = AuthController::getCurrentUser();

// Filtres
$filtreStatut  = $_GET['statut']  ?? '';
$filtreUrgence = $_GET['urgence'] ?? '';
$filtreType    = $_GET['type']    ?? '';

// Construction du filtre pour Demande::getAll
$filters = ['user_id' => $currentUser->id];
if ($filtreStatut)  $filters['statut']         = $filtreStatut;
if ($filtreUrgence) $filters['urgence']        = $filtreUrgence;
if ($filtreType)    $filters['type_besoin_id'] = $filtreType;

$demandes    = Demande::getAll($filters);
$typesBesoin = TypeBesoin::getAllActifs();

require_once __DIR__ . '/../layouts/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2><i class="fas fa-list me-2"></i>Mes demandes</h2>
        <p class="text-muted mb-0">
            Vous avez <?= count($demandes) ?> demande(s)
        </p>
    </div>
    <a href="nouvelle-demande.php" class="btn btn-primary">
        <i class="fas fa-plus-circle me-2"></i>Nouvelle demande
    </a>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i>
        <?= $_SESSION['success'] ?>
        <button type="button"
            class="btn-close"
            data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle me-2"></i>
        <?= $_SESSION['error'] ?>
        <button type="button"
            class="btn-close"
            data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['error']); ?>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">
                    <i class="fas fa-filter me-1"></i>Statut
                </label>
                <select class="form-select" name="statut" onchange="this.form.submit()">
                    <option value="">Tous les statuts</option>
                    <option value="en_attente" <?= $filtreStatut === 'en_attente' ? 'selected' : '' ?>>En attente</option>
                    <option value="en_cours_validation" <?= $filtreStatut === 'en_cours_validation' ? 'selected' : '' ?>>En cours</option>
                    <option value="validee" <?= $filtreStatut === 'validee' ? 'selected' : '' ?>>Validée</option>
                    <option value="rejetee" <?= $filtreStatut === 'rejetee' ? 'selected' : '' ?>>Rejetée</option>
                    <option value="traitee" <?= $filtreStatut === 'traitee' ? 'selected' : '' ?>>Traitée</option>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label">
                    <i class="fas fa-exclamation-circle me-1"></i>Urgence
                </label>
                <select class="form-select" name="urgence" onchange="this.form.submit()">
                    <option value="">Toutes les urgences</option>
                    <option value="faible" <?= $filtreUrgence === 'faible'  ? 'selected' : '' ?>>Faible</option>
                    <option value="moyenne" <?= $filtreUrgence === 'moyenne' ? 'selected' : '' ?>>Moyenne</option>
                    <option value="urgente" <?= $filtreUrgence === 'urgente' ? 'selected' : '' ?>>Urgente</option>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label">
                    <i class="fas fa-tag me-1"></i>Type
                </label>
                <select class="form-select" name="type" onchange="this.form.submit()">
                    <option value="">Tous les types</option>
                    <?php foreach ($typesBesoin as $type): ?>
                        <option value="<?= $type->id ?>" <?= $filtreType == $type->id ? 'selected' : '' ?>>
                            <?= htmlspecialchars($type->libelle) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label">&nbsp;</label>
                <a href="mes-demandes.php" class="btn btn-outline-secondary w-100">
                    <i class="fas fa-redo me-2"></i>Réinitialiser
                </a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <?php if (empty($demandes)): ?>
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                <h5 class="text-muted">Aucune demande trouvée</h5>
                <p class="text-muted">
                    <?php if ($filtreStatut || $filtreUrgence || $filtreType): ?>
                        Essayez de modifier vos filtres
                    <?php else: ?>
                        Commencez par créer votre première demande
                    <?php endif; ?>
                </p>
                <a href="nouvelle-demande.php" class="btn btn-primary">
                    <i class="fas fa-plus-circle me-2"></i>Créer une demande
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th width="5%">#</th>
                            <th width="25%">Titre</th>
                            <th width="15%">Type</th>
                            <th width="10%">Urgence</th>
                            <th width="15%">Statut</th>
                            <th width="10%">Budget</th>
                            <th width="10%">Date</th>
                            <th width="10%">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($demandes as $demande): ?>
                            <tr>
                                <td><strong>#<?= $demande->id ?></strong></td>
                                <td>
                                    <strong><?= html_entity_decode($demande->titre, ENT_QUOTES) ?></strong><br>
                                    <small class="text-muted">
                                        <?= html_entity_decode(substr($demande->description, 0, 50), ENT_QUOTES) ?>...
                                    </small>
                                </td>
                                <td>
                                    <span class="badge"
                                        style="background-color: <?= $demande->typeBesoinCouleur ?>">
                                        <i class="fas fa-<?= $demande->typeBesoinIcone ?> me-1"></i>
                                        <?= htmlspecialchars($demande->typeBesoinLibelle) ?>
                                    </span>
                                </td>
                                <td><?= $demande->getBadgeUrgence() ?></td>
                                <td><?= $demande->getBadgeStatut() ?></td>
                                <td>
                                    <?php if ($demande->budgetEstime): ?>
                                        <strong>
                                            <?= number_format($demande->budgetEstime, 0, ',', ' ') ?> DH
                                        </strong>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?= date('d/m/Y', strtotime($demande->createdAt)) ?>
                                    </small>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="detail-demande.php?id=<?= $demande->id ?>"
                                            class="btn btn-outline-primary"
                                            title="Voir détails">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if ($demande->peutEtreModifiee()): ?>
                                            <a href="modifier-demande.php?id=<?= $demande->id ?>"
                                                class="btn btn-outline-secondary"
                                                title="Modifier">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="../../controllers/DemandeController.php?action=cancel&id=<?= $demande->id ?>"
                                                class="btn btn-outline-danger"
                                                title="Annuler"
                                                onclick="return confirm('Voulez-vous vraiment annuler cette demande ?')">
                                                <i class="fas fa-times"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card border-0 shadow-sm mt-4">
    <div class="card-body">
        <h6 class="mb-3">
            <i class="fas fa-info-circle me-2"></i>Légende des statuts
        </h6>
        <div class="row">
            <div class="col-md-4">
                <span class="badge bg-secondary">En attente</span> = Demande créée, en attente de validation
            </div>
            <div class="col-md-4">
                <span class="badge bg-warning">En cours</span> = En cours de validation par votre responsable
            </div>
            <div class="col-md-4">
                <span class="badge bg-success">Validée</span> = Demande approuvée, en attente de traitement
            </div>
            <div class="col-md-4 mt-2">
                <span class="badge bg-danger">Rejetée</span> = Demande refusée
            </div>
            <div class="col-md-4 mt-2">
                <span class="badge bg-info">Traitée</span> = Demande finalisée
            </div>
            <div class="col-md-4 mt-2">
                <span class="badge bg-dark">Annulée</span> = Demande annulée par vous
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>