<?php

/**
 * Fichier  : views/admin/dashboard.php
 * Objet    : Tableau de bord administrateur (vue globale).
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/Demande.php';
require_once __DIR__ . '/../../models/User.php';

AuthController::requireLogin();
AuthController::requireRole('admin');

$currentUser  = AuthController::getCurrentUser();
$pageTitle    = "Administration";

// Récupérer toutes les demandes
$toutesDemandes = Demande::getAll([]);

// Statistiques globales
$totalDemandes = count($toutesDemandes);
$enAttente     = 0;
$validees      = 0;
$traitees      = 0;
$rejetees      = 0;

foreach ($toutesDemandes as $d) {
    switch ($d->statut) {
        case 'en_attente':
            $enAttente++;
            break;
        case 'validee':
            $validees++;
            break;
        case 'traitee':
            $traitees++;
            break;
        case 'rejetee':
            $rejetees++;
            break;
    }
}

// Nombre d'utilisateurs
$users      = User::getAll();
$totalUsers = count($users);

require_once __DIR__ . '/../layouts/header.php';
?>

<!-- En-tête -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0">
            Administration <span class="text-gradient">RaHo Tech</span>
        </h2>
        <p class="text-muted">Vue globale de l'activité de l'entreprise</p>
    </div>
    <div>
        <a href="users.php" class="btn btn-outline-primary me-2">
            <i class="fas fa-users me-2"></i>Utilisateurs
        </a>
        <a href="type-besoins.php" class="btn btn-outline-primary">
            <i class="fas fa-tags me-2"></i>Types de besoins
        </a>
    </div>
</div>

<!-- Messages -->
<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i>
        <?= $_SESSION['success'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>

<!-- Statistiques globales -->
<div class="row g-4 mb-5">
    <!-- Utilisateurs -->
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-dark">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted text-uppercase small fw-bold">Utilisateurs</h6>
                        <h2 class="mb-0"><?= $totalUsers ?></h2>
                        <small class="text-muted">Actifs dans le système</small>
                    </div>
                    <div class="bg-dark text-white rounded-circle p-3">
                        <i class="fas fa-users fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- À traiter (Validées) -->
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-success">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted text-uppercase small fw-bold">À traiter</h6>
                        <h2 class="mb-0 text-success"><?= $validees ?></h2>
                        <small class="text-muted">Validées par les chefs</small>
                    </div>
                    <div class="bg-success text-white rounded-circle p-3">
                        <i class="fas fa-check fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Terminées -->
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4 border-info">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted text-uppercase small fw-bold">Terminées</h6>
                        <h2 class="mb-0 text-info"><?= $traitees ?></h2>
                        <small class="text-muted">Clôturées</small>
                    </div>
                    <div class="bg-info text-white rounded-circle p-3">
                        <i class="fas fa-archive fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Total -->
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100 border-start border-4"
            style="border-color: linear-gradient(135deg, #2563EB, #7C3AED) !important;">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted text-uppercase small fw-bold">Total</h6>
                        <h2 class="mb-0 text-primary"><?= $totalDemandes ?></h2>
                        <small class="text-muted">Toutes demandes</small>
                    </div>
                    <div class="text-white rounded-circle p-3"
                        style="background: linear-gradient(135deg, #2563EB, #7C3AED);">
                        <i class="fas fa-chart-bar fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Alertes si actions nécessaires -->
<?php if ($validees > 0): ?>
    <div class="alert alert-success border-0 border-start border-success border-4 mb-4">
        <div class="d-flex align-items-center">
            <i class="fas fa-info-circle fa-2x me-3"></i>
            <div>
                <h5 class="alert-heading mb-1">📋 Demandes validées à traiter</h5>
                <p class="mb-0">
                    <strong><?= $validees ?> demande(s)</strong> ont été validées par les chefs et attendent votre traitement.
                </p>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php
// Calculs pour graphiques
$urgence_faible = 0;
$urgence_moyenne = 0;
$urgence_urgente = 0;

foreach ($toutesDemandes as $d) {
    switch ($d->urgence) {
        case 'faible':
            $urgence_faible++;
            break;
        case 'moyenne':
            $urgence_moyenne++;
            break;
        case 'urgente':
            $urgence_urgente++;
            break;
    }
}

$typesCount = [];
foreach ($toutesDemandes as $d) {
    $type = $d->typeBesoinLibelle ?? 'Non défini';
    if (!isset($typesCount[$type])) {
        $typesCount[$type] = 0;
    }
    $typesCount[$type]++;
}
?>

<!-- Graphiques -->
<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Répartition par Statut</h6>
            </div>
            <div class="card-body">
                <canvas id="chartStatut" style="max-height: 250px;"></canvas>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Niveau d'Urgence</h6>
            </div>
            <div class="card-body">
                <canvas id="chartUrgence" style="max-height: 250px;"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0"><i class="fas fa-tags me-2"></i>Types de Besoins</h6>
            </div>
            <div class="card-body" style="height: 300px;">
                <canvas id="chartTypes"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Tableau des demandes récentes -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-0 py-3">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="fas fa-globe me-2"></i>
                Flux de demandes (Toute l'entreprise)
            </h5>
            <div class="btn-group btn-group-sm">
                <a href="dashboard.php"
                    class="btn btn-outline-secondary <?= empty($_GET['statut']) ? 'active' : '' ?>">
                    Toutes
                </a>
                <a href="dashboard.php?statut=validee"
                    class="btn btn-outline-success <?= ($_GET['statut'] ?? '') === 'validee' ? 'active' : '' ?>">
                    Validées
                </a>
                <a href="dashboard.php?statut=traitee"
                    class="btn btn-outline-info <?= ($_GET['statut'] ?? '') === 'traitee' ? 'active' : '' ?>">
                    Traitées
                </a>
            </div>

        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($toutesDemandes)): ?>
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                <p class="text-muted">Aucune demande dans le système</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 admin-table">
                    <thead class="bg-light">
                        <tr>
                            <th width="5%">#</th>
                            <th width="20%">Employé</th>
                            <th width="25%">Titre</th>
                            <th width="10%">Type</th>
                            <th width="10%">Urgence</th>
                            <th width="10%">Statut</th>
                            <th width="10%">Date</th>
                            <th width="10%" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $filtreStatutDashboard = $_GET['statut'] ?? '';

                        if (!empty($filtreStatutDashboard)) {
                            // Filtre sur le tableau d’objets $toutesDemandes
                            $toutesDemandesFiltrees = array_filter($toutesDemandes, function ($d) use ($filtreStatutDashboard) {
                                return $d->statut === $filtreStatutDashboard;
                            });
                        } else {
                            $toutesDemandesFiltrees = $toutesDemandes;
                        }

                        // On ne garde que les 15 plus récentes
                        $latest = array_slice($toutesDemandesFiltrees, 0, 15);
                        ?>

                        <?php foreach ($latest as $demande): ?>

                            <tr>
                                <td><span class="text-muted">#<?= $demande->id ?></span></td>
                                <td>
                                    <div class="fw-bold"><?= htmlspecialchars($demande->demandeurPrenom . ' ' . $demande->demandeurNom) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($demande->demandeurEmail) ?></small>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($demande->titre) ?></strong><br>
                                    <small class="text-muted">
                                        <?= htmlspecialchars(substr($demande->description, 0, 40)) ?>...
                                    </small>
                                </td>
                                <td>
                                    <span class="badge" style="background-color: <?= $demande->typeBesoinCouleur ?>">
                                        <?= htmlspecialchars($demande->typeBesoinLibelle) ?>
                                    </span>
                                </td>
                                <td><?= $demande->getBadgeUrgence() ?></td>
                                <td><?= $demande->getBadgeStatut() ?>

                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?= date('d/m/Y', strtotime($demande->createdAt)) ?>
                                    </small>
                                </td>
                                <td class="text-end">
                                    <?php if ($demande->statut === 'validee'): ?>
                                        <a href="affecter-demande.php?id=<?= $demande->id ?>"
                                            class="btn btn-sm btn-success text-white">
                                            <i class="fas fa-share-square me-1"></i> Traiter
                                        </a>
                                    <?php endif; ?>
                                    <a href="../validateur/detail-demande.php?id=<?= $demande->id ?>"
                                        class="btn btn-sm btn-outline-secondary">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <?php if ($totalDemandes > 15): ?>
        <div class="card-footer bg-white border-0 text-center">
            <a href="toutes-demandes.php" class="btn btn-sm btn-outline-primary">
                Voir toutes les demandes (<?= $totalDemandes ?>)
                <i class="fas fa-arrow-right ms-1"></i>
            </a>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

<!-- SCRIPT GRAPHIQUES - APRÈS LE FOOTER -->
<script>
    (function() {
        'use strict';

        // Attendre 500ms pour être sûr que Chart.js est chargé
        setTimeout(function() {

            // Vérification
            if (typeof Chart === 'undefined') {
                console.error('❌ Chart.js non disponible');
                document.querySelectorAll('canvas').forEach(canvas => {
                    canvas.parentElement.innerHTML = '<p class="text-danger text-center">Graphique non disponible</p>';
                });
                return;
            }

            console.log('✅ Chart.js détecté, version:', Chart.version);

            try {
                // 1. Statut
                new Chart(document.getElementById('chartStatut'), {
                    type: 'doughnut',
                    data: {
                        labels: ['En attente', 'Validées', 'Traitées', 'Rejetées'],
                        datasets: [{
                            data: [<?= $enAttente ?>, <?= $validees ?>, <?= $traitees ?>, <?= $rejetees ?>],
                            backgroundColor: ['#6c757d', '#28a745', '#17a2b8', '#dc3545']
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        }
                    }
                });

                // 2. Urgence
                new Chart(document.getElementById('chartUrgence'), {
                    type: 'bar',
                    data: {
                        labels: ['Faible', 'Moyenne', 'Urgente'],
                        datasets: [{
                            label: 'Demandes',
                            data: [<?= $urgence_faible ?>, <?= $urgence_moyenne ?>, <?= $urgence_urgente ?>],
                            backgroundColor: ['#28a745', '#ffc107', '#dc3545']
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true
                            }
                        }
                    }
                });

                // 3. Types
                new Chart(document.getElementById('chartTypes'), {
                    type: 'bar',
                    data: {
                        labels: <?= json_encode(array_keys($typesCount)) ?>,
                        datasets: [{
                            label: 'Demandes',
                            data: <?= json_encode(array_values($typesCount)) ?>,
                            backgroundColor: '#2563eb'
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true
                            }
                        }
                    }
                });

                console.log('🎉 Graphiques créés !');

            } catch (error) {
                console.error('❌ Erreur création graphiques:', error);
            }

        }, 500);

    })();
</script>