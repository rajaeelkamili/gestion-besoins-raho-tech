<?php

/**
 * Dashboard Validateur (Chef hiérarchique)
 * Version finale : session + filtres + graphiques
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/Demande.php';
require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/TypeBesoin.php';

// Sécurité
AuthController::requireLogin();
AuthController::requireRole('validateur');

// Infos session
$userId      = $_SESSION['user_id'];
$fullName    = $_SESSION['user_name']    ?? 'Chef';
$serviceName = $_SESSION['user_service'] ?? 'Non défini';

$pageTitle = 'Espace Validation';

// Filtres GET
$filters = [
    'statut'    => $_GET['statut']    ?? '',
    'date'      => $_GET['date']      ?? '',
    'demandeur' => $_GET['demandeur'] ?? '',
    'type'      => $_GET['type']      ?? ''
];

// Données
$demandesEquipe = Demande::getByValidateur($userId, $filters);
$typesBesoin    = TypeBesoin::getAllActifs();
$allDemandes    = Demande::getByValidateur($userId, []);

// Stats globales
$nbEnAttente = 0;
$nbValidees  = 0;
$nbRejetees  = 0;

foreach ($allDemandes as $d) {
    if ($d->statut === 'en_attente') $nbEnAttente++;
    if ($d->statut === 'validee')    $nbValidees++;
    if ($d->statut === 'rejetee')    $nbRejetees++;
}

// Équipe
$equipe = User::getAll(['chef_id' => $userId]);

// Top 5 demandeurs pour le graphique
$demandeurs = [];
foreach ($allDemandes as $d) {
    $nom = $d->demandeurPrenom . ' ' . $d->demandeurNom;
    if (!isset($demandeurs[$nom])) {
        $demandeurs[$nom] = 0;
    }
    $demandeurs[$nom]++;
}
arsort($demandeurs);
$topDemandeurs = array_slice($demandeurs, 0, 5, true);

require_once __DIR__ . '/../layouts/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0">
            Bonjour Chef <?= htmlspecialchars($fullName) ?> ! 👔
        </h2>
        <p class="text-muted">
            Service : <strong><?= htmlspecialchars($serviceName) ?></strong> |
            Équipe : <strong><?= count($equipe) ?> personne(s)</strong>
        </p>
    </div>

    <?php if ($nbEnAttente > 0): ?>
        <span class="badge bg-warning text-dark fs-6 px-3 py-2 border border-warning shadow-sm">
            <i class="fas fa-bell me-2"></i><?= $nbEnAttente ?> à traiter
        </span>
    <?php endif; ?>
</div>

<!-- Filtres -->
<div class="card border-0 shadow-sm mb-4 bg-light">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-bold text-muted mb-1">Statut</label>
                <select name="statut" class="form-select form-select-sm">
                    <option value="">Tous</option>
                    <option value="en_attente" <?= $filters['statut'] === 'en_attente' ? 'selected' : '' ?>>En attente</option>
                    <option value="validee" <?= $filters['statut'] === 'validee'    ? 'selected' : '' ?>>Validées</option>
                    <option value="rejetee" <?= $filters['statut'] === 'rejetee'    ? 'selected' : '' ?>>Rejetées</option>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-bold text-muted mb-1">Employé</label>
                <input type="text"
                    name="demandeur"
                    class="form-control form-control-sm"
                    placeholder="Nom..."
                    value="<?= htmlspecialchars($filters['demandeur']) ?>">
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted mb-1">Date</label>
                <input type="date"
                    name="date"
                    class="form-control form-control-sm"
                    value="<?= htmlspecialchars($filters['date']) ?>">
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted mb-1">Type</label>
                <select name="type" class="form-select form-select-sm">
                    <option value="">Tous</option>
                    <?php foreach ($typesBesoin as $t): ?>
                        <option value="<?= $t->id ?>" <?= $filters['type'] == $t->id ? 'selected' : '' ?>>
                            <?= htmlspecialchars($t->libelle) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-filter me-1"></i>Filtrer
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Cartes stats -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="stat-card" style="background: linear-gradient(135deg, #f59e0b, #fbbf24);">
            <div class="d-flex align-items-center justify-content-between">
                <div style="position: relative; z-index: 2;">
                    <h6 class="text-white-50 text-uppercase small mb-2 fw-bold">En attente</h6>
                    <h2 class="stat-value mb-0"><?= $nbEnAttente ?></h2>
                    <p class="mb-0 small">Demandes à traiter</p>
                </div>
                <i class="fas fa-hourglass-half stat-icon"></i>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="stat-card" style="background: linear-gradient(135deg, #10b981, #34d399);">
            <div class="d-flex align-items-center justify-content-between">
                <div style="position: relative; z-index: 2;">
                    <h6 class="text-white-50 text-uppercase small mb-2 fw-bold">Validées</h6>
                    <h2 class="stat-value mb-0"><?= $nbValidees ?></h2>
                    <p class="mb-0 small">Demandes approuvées</p>
                </div>
                <i class="fas fa-check-circle stat-icon"></i>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="stat-card" style="background: linear-gradient(135deg, #ef4444, #f87171);">
            <div class="d-flex align-items-center justify-content-between">
                <div style="position: relative; z-index: 2;">
                    <h6 class="text-white-50 text-uppercase small mb-2 fw-bold">Rejetées</h6>
                    <h2 class="stat-value mb-0"><?= $nbRejetees ?></h2>
                    <p class="mb-0 small">Demandes refusées</p>
                </div>
                <i class="fas fa-times-circle stat-icon"></i>
            </div>
        </div>
    </div>
</div>

<!-- Graphiques -->
<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 py-3">
                <h6 class="mb-0 fw-bold">
                    <i class="fas fa-chart-pie me-2 text-primary"></i>
                    Performance de Validation
                </h6>
            </div>
            <div class="card-body d-flex justify-content-center">
                <div class="w-100" style="max-width: 500px;">
                    <canvas id="validationChart" height="250"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 py-3">
                <h6 class="mb-0 fw-bold">
                    <i class="fas fa-users me-2 text-success"></i>
                    Top 5 Demandeurs
                </h6>
            </div>
            <div class="card-body d-flex justify-content-center">
                <div class="w-100" style="max-width: 500px;">
                    <canvas id="equipeChart" height="250"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tableau des demandes -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-0 py-3">
        <h5 class="mb-0">
            <i class="fas fa-list-ul me-2"></i>Demandes (<?= count($demandesEquipe) ?>)
        </h5>
    </div>
    <div class="card-body p-0">
        <?php if (empty($demandesEquipe)): ?>
            <div class="text-center py-5">
                <i class="fas fa-search fa-3x text-muted mb-3 opacity-50"></i>
                <p class="text-muted">Aucune demande trouvée avec ces filtres.</p>
                <a href="dashboard.php" class="btn btn-sm btn-outline-secondary">Voir tout</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="bg-light">
                        <tr>
                            <th>Collaborateur</th>
                            <th>Titre du besoin</th>
                            <th>Date</th>
                            <th>Urgence</th>
                            <th>Statut</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($demandesEquipe as $demande): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2"
                                            style="width:35px; height:35px; font-size:12px;">
                                            <?= strtoupper(substr($demande->demandeurPrenom, 0, 1) . substr($demande->demandeurNom, 0, 1)) ?>
                                        </div>
                                        <div class="lh-1">
                                            <div class="fw-bold small">
                                                <?= htmlspecialchars($demande->demandeurPrenom . ' ' . $demande->demandeurNom) ?>
                                            </div>
                                            <small class="text-muted" style="font-size:0.75rem">
                                                <?= htmlspecialchars($demande->demandeurEmail) ?>
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong><?= html_entity_decode($demande->titre, ENT_QUOTES) ?></strong><br>
                                    <span class="badge bg-light text-dark border">
                                        <?= htmlspecialchars($demande->typeBesoinLibelle) ?>
                                    </span>
                                </td>
                                <td>
                                    <small><?= date('d/m/Y', strtotime($demande->createdAt)) // format jour/mois/année 
                                            ?></small>
                                </td>
                                <td><?= $demande->getBadgeUrgence() ?></td>
                                <td><?= $demande->getBadgeStatut() ?></td>
                                <td class="text-end">
                                    <?php if ($demande->statut === 'en_attente'): ?>
                                        <a href="traiter-demande.php?id=<?= $demande->id ?>"
                                            class="btn btn-sm btn-primary shadow-sm">
                                            Décider
                                        </a>
                                    <?php else: ?>
                                        <a href="detail-demande.php?id=<?= $demande->id ?>"
                                            class="btn btn-sm btn-light border">
                                            Voir
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof Chart === 'undefined') {
            console.error('Chart.js non chargé pour le dashboard validateur');
            return;
        }

        const validationData = {
            labels: ['En attente', 'Validées', 'Rejetées'],
            data: [<?= $nbEnAttente ?>, <?= $nbValidees ?>, <?= $nbRejetees ?>]
        };

        const equipeData = {
            labels: <?= json_encode(array_keys($topDemandeurs)) ?>,
            data: <?= json_encode(array_values($topDemandeurs)) ?> // json_encode pour JS propre
        };

        const ctxValidation = document.getElementById('validationChart');
        const ctxEquipe = document.getElementById('equipeChart');

        if (ctxValidation) {
            new Chart(ctxValidation.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: validationData.labels,
                    datasets: [{
                        data: validationData.data,
                        backgroundColor: [
                            'rgba(245, 158, 11, 0.8)',
                            'rgba(16, 185, 129, 0.8)',
                            'rgba(239, 68, 68, 0.8)'
                        ],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 15
                            }
                        }
                    }
                }
            });
        }

        if (ctxEquipe) {
            new Chart(ctxEquipe.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: equipeData.labels,
                    datasets: [{
                        label: 'Demandes',
                        data: equipeData.data,
                        backgroundColor: 'rgba(59, 130, 246, 0.7)',
                        borderRadius: 5
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });
        }
    });
</script>