<?php
$role = $_SESSION['user_role'] ?? 'demandeur';
$page = basename($_SERVER['PHP_SELF']);
?>
<div class="col-md-3 col-lg-2 d-md-block bg-white sidebar collapse shadow-sm"
    style="min-height: 100vh;">
    <div class="position-sticky pt-3">
        <div class="px-3 mb-4 text-center">
            <h5 class="fw-bold text-primary">RaHo Tech</h5>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?= $page === 'dashboard.php' ? 'active fw-bold' : '' ?>"
                    href="dashboard.php">
                    <i class="fas fa-home me-2"></i> Tableau de bord
                </a>
            </li>

            <?php if ($role === 'demandeur'): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $page === 'nouvelle-demande.php' ? 'active' : '' ?>"
                        href="nouvelle-demande.php">
                        <i class="fas fa-plus me-2"></i> Créer Demande
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $page === 'mes-demandes.php' ? 'active' : '' ?>"
                        href="mes-demandes.php">
                        <i class="fas fa-list me-2"></i> Mes Demandes
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($role === 'validateur'): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $page === 'demandes-attente.php' ? 'active' : '' ?>"
                        href="demandes-attente.php">
                        <i class="fas fa-clock me-2"></i> À Valider
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $page === 'demandes-validees.php' ? 'active' : '' ?>"
                        href="demandes-validees.php">
                        <i class="fas fa-history me-2"></i> Historique
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($role === 'admin'): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $page === 'users.php' ? 'active' : '' ?>"
                        href="users.php">
                        <i class="fas fa-users me-2"></i> Utilisateurs
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $page === 'toutes-demandes.php' ? 'active' : '' ?>"
                        href="toutes-demandes.php">
                        <i class="fas fa-globe me-2"></i> Toutes Demandes
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $page === 'type-besoins.php' ? 'active' : '' ?>"
                        href="type-besoins.php">
                        <i class="fas fa-tags me-2"></i> Types Besoins
                    </a>
                </li>
            <?php endif; ?>
        </ul>
        <hr>
        <div class="px-3">
            <a href="../../controllers/AuthController.php?action=logout"
                class="btn btn-outline-danger w-100 btn-sm">
                Déconnexion
            </a>
        </div>
    </div>
</div>