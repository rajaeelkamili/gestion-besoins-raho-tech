<?php

/**
 * Fichier  : views/demandeur/dashboard.php
 * Objet    : Tableau de bord du demandeur (statistiques + graphique + dernières demandes).
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/Demande.php';

AuthController::requireLogin();
AuthController::requireRole('demandeur');

$userId   = $_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'Utilisateur';

$pageTitle = 'Tableau de bord';

// Statistiques utilisateur
$stats = Demande::getStatistiquesUtilisateur($userId);

// Dernières demandes (5)
$dernieres_demandes = Demande::getAll(['user_id' => $userId]);
$dernieres_demandes = array_slice($dernieres_demandes, 0, 5);

require_once __DIR__ . '/../layouts/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0">Bienvenue, <?= htmlspecialchars($userName) ?> ! 👋</h2>
        <p class="text-muted">Voici un aperçu de vos demandes</p>
    </div>
    <a href="nouvelle-demande.php" class="btn btn-primary">
        <i class="fas fa-plus-circle me-2"></i>Nouvelle demande
    </a>
</div>

<div class="row g-4 mb-4">
    <!-- Total -->
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <div class="bg-primary bg-opacity-10 rounded p-3">
                            <i class="fas fa-folder-open fa-2x text-primary"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="text-muted mb-1">Total demandes</h6>
                        <h3 class="mb-0"><?= $stats['total'] ?? 0 ?></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- En attente -->
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <div class="bg-warning bg-opacity-10 rounded p-3">
                            <i class="fas fa-clock fa-2x text-warning"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="text-muted mb-1">En attente</h6>
                        <h3 class="mb-0"><?= $stats['en_attente'] ?? 0 ?></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Validées -->
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <div class="bg-success bg-opacity-10 rounded p-3">
                            <i class="fas fa-check-circle fa-2x text-success"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="text-muted mb-1">Validées</h6>
                        <h3 class="mb-0"><?= $stats['validees'] ?? 0 ?></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Traitées -->
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <div class="bg-info bg-opacity-10 rounded p-3">
                            <i class="fas fa-flag-checkered fa-2x text-info"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="text-muted mb-1">Traitées</h6>
                        <h3 class="mb-0"><?= $stats['traitees'] ?? 0 ?></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Graphique -->
<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 py-3">
                <h6 class="mb-0 fw-bold">
                    <i class="fas fa-chart-area me-2 text-primary"></i>
                    Vue d'ensemble de mes demandes
                </h6>
            </div>
            <div class="card-body d-flex justify-content-center">
                <div class="w-100" style="max-width: 600px;">
                    <canvas id="mesDemandesChart" height="80"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Dernières demandes -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-0 py-3">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="fas fa-history me-2"></i>Dernières demandes
            </h5>
            <a href="mes-demandes.php" class="btn btn-sm btn-outline-primary">
                Voir tout <i class="fas fa-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($dernieres_demandes)): ?>
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                <p class="text-muted">Vous n'avez pas encore de demandes</p>
                <a href="nouvelle-demande.php" class="btn btn-primary">
                    <i class="fas fa-plus-circle me-2"></i>Créer ma première demande
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>Titre</th>
                            <th>Type</th>
                            <th>Urgence</th>
                            <th>Statut</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dernieres_demandes as $demande): ?>
                            <tr>
                                <td>
                                    <strong><?= html_entity_decode($demande->titre, ENT_QUOTES) ?></strong>
                                </td>
                                <td>
                                    <span class="badge"
                                        style="background-color: <?= htmlspecialchars($demande->typeBesoinCouleur) ?>">
                                        <i class="fas fa-<?= htmlspecialchars($demande->typeBesoinIcone) ?> me-1"></i>
                                        <?= htmlspecialchars($demande->typeBesoinLibelle) ?>
                                    </span>
                                </td>
                                <td><?= $demande->getBadgeUrgence() ?></td>
                                <td><?= $demande->getBadgeStatut() ?></td>
                                <td>
                                    <small class="text-muted">
                                        <?= date('d/m/Y', strtotime($demande->createdAt)) ?>
                                    </small>
                                </td>
                                <td>
                                    <a href="detail-demande.php?id=<?= $demande->id ?>"
                                        class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if ($demande->peutEtreModifiee()): ?>
                                        <a href="modifier-demande.php?id=<?= $demande->id ?>"
                                            class="btn btn-sm btn-outline-secondary">
                                            <i class="fas fa-edit"></i>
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
            console.error('Chart.js non chargé pour le dashboard demandeur');
            return;
        }

        const canvas = document.getElementById('mesDemandesChart');
        if (!canvas) {
            console.error('Canvas mesDemandesChart introuvable');
            return;
        }

        new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: ['En attente', 'Validées', 'Traitées', 'Rejetées'],
                datasets: [{
                    label: 'Mes demandes',
                    data: [
                        <?= $stats['en_attente'] ?? 0 ?>,
                        <?= $stats['validees']   ?? 0 ?>,
                        <?= $stats['traitees']   ?? 0 ?>,
                        <?= $stats['rejetees']   ?? 0 ?>
                    ],
                    backgroundColor: [
                        'rgba(251, 191, 36, 0.7)',
                        'rgba(34, 197, 94, 0.7)',
                        'rgba(59, 130, 246, 0.7)',
                        'rgba(239, 68, 68, 0.7)'
                    ],
                    borderRadius: 8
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
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    });
</script>