<?php

/**
 * Fichier  : views/layouts/header.php
 * Objet    : Header global RaHo Tech (navbar + début de layout).
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../models/Notification.php';

$currentUser = $_SESSION['user_name'] ?? 'Utilisateur';
$currentRole = $_SESSION['user_role'] ?? 'demandeur';
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

$unreadNotifs = [];
if (isset($_SESSION['user_id'])) {
    $unreadNotifs = Notification::getUnread($_SESSION['user_id']);
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Gestion des Besoins' ?> - RaHo Tech</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- CSS personnalisé -->
    <link rel="stylesheet" href="../../public/css/style.css">

    <style>
        body {
            padding-top: 0 !important;
            background-color: #f8f9fa;
        }

        .logo-container {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.4);
            animation: logoFloat 3s ease-in-out infinite;
            transition: all 0.3s ease;
        }

        @keyframes logoFloat {

            0%,
            100% {
                transform: translateY(0) rotate(0deg);
            }

            50% {
                transform: translateY(-5px) rotate(5deg);
            }
        }

        .logo-container:hover {
            transform: scale(1.1) rotate(10deg);
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.6);
        }

        .logo-icon {
            font-size: 22px;
            color: #fff;
        }

        .brand-text {
            display: flex;
            flex-direction: column;
            line-height: 1.2;
        }

        .brand-title {
            font-size: 1.25rem;
            font-weight: 800;
            letter-spacing: 1px;
        }

        .brand-subtitle {
            font-size: 0.65rem;
            opacity: 0.85;
            color: #60a5fa;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.2);
            }
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom fixed-top">
        <div class="container-fluid">
            <!-- Logo -->
            <a class="navbar-brand" href="dashboard.php">
                <div class="logo-container me-2">
                    <i class="fas fa-clipboard-list logo-icon"></i>
                </div>
                <div class="brand-text">
                    <span class="brand-title">RaHo TECH</span>
                    <span class="brand-subtitle">Gestion des Besoins</span>
                </div>
            </a>

            <button class="navbar-toggler border-0"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <!-- Menu rôle -->
                <ul class="navbar-nav me-auto ms-lg-4">
                    <?php if ($currentRole === 'demandeur'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>"
                                href="../demandeur/dashboard.php">
                                <i class="fas fa-home me-2"></i>Tableau de bord
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'nouvelle-demande' ? 'active' : '' ?>"
                                href="../demandeur/nouvelle-demande.php">
                                <i class="fas fa-plus-circle me-2"></i>Nouvelle demande
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'mes-demandes' ? 'active' : '' ?>"
                                href="../demandeur/mes-demandes.php">
                                <i class="fas fa-list me-2"></i>Mes demandes
                            </a>
                        </li>

                    <?php elseif ($currentRole === 'validateur'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>"
                                href="../validateur/dashboard.php">
                                <i class="fas fa-home me-2"></i>Tableau de bord
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'demandes-attente' ? 'active' : '' ?>"
                                href="../validateur/demandes-attente.php">
                                <i class="fas fa-clock me-2"></i>En attente
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'demandes-validees' ? 'active' : '' ?>"
                                href="../validateur/demandes-validees.php">
                                <i class="fas fa-check-circle me-2"></i>Validées
                            </a>
                        </li>

                    <?php elseif ($currentRole === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>"
                                href="../admin/dashboard.php">
                                <i class="fas fa-home me-2"></i>Tableau de bord
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'toutes-demandes' ? 'active' : '' ?>"
                                href="../admin/toutes-demandes.php">
                                <i class="fas fa-list-ul me-2"></i>Toutes les demandes
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'users' ? 'active' : '' ?>"
                                href="../admin/users.php">
                                <i class="fas fa-users me-2"></i>Utilisateurs
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'type-besoins' ? 'active' : '' ?>"
                                href="../admin/type-besoins.php">
                                <i class="fas fa-tags me-2"></i>Types de besoins
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>

                <!-- Zone droite : notifications + profil -->
                <ul class="navbar-nav align-items-center">
                    <!-- Notifications -->
                    <li class="nav-item dropdown me-3">
                        <a class="nav-link position-relative"
                            href="#"
                            role="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false">
                            <i class="fas fa-bell fa-lg"></i>
                            <?php if (count($unreadNotifs) > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-badge">
                                    <?= count($unreadNotifs) ?>
                                    <span class="visually-hidden">notifications non lues</span>
                                </span>
                            <?php endif; ?>
                        </a>

                        <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0"
                            style="width: 350px; max-height: 450px; overflow-y: auto;">
                            <li class="px-3 py-2 bg-gradient text-white border-bottom">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h6 class="mb-0 fw-bold">
                                        <i class="fas fa-bell me-2"></i>Notifications
                                    </h6>
                                    <?php if (count($unreadNotifs) > 0): ?>
                                        <span class="badge bg-white text-primary">
                                            <?= count($unreadNotifs) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </li>

                            <?php if (empty($unreadNotifs)): ?>
                                <li class="p-4 text-center">
                                    <i class="fas fa-check-circle fa-3x text-success mb-3 opacity-50"></i>
                                    <p class="text-muted mb-0">Aucune nouvelle notification</p>
                                </li>
                            <?php else: ?>
                                <?php foreach ($unreadNotifs as $notif): ?>
                                    <li>
                                        <a class="dropdown-item py-3 border-bottom"
                                            href="../../controllers/NotificationController.php?action=read&id=<?= $notif['id'] ?>">
                                            <div class="d-flex align-items-start">
                                                <div class="me-3 mt-1">
                                                    <div class="bg-primary bg-opacity-10 rounded-circle p-2">
                                                        <i class="fas fa-info-circle text-primary"></i>
                                                    </div>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <strong class="d-block mb-1">
                                                        <?= htmlspecialchars($notif['titre']) ?>
                                                    </strong>
                                                    <small class="text-muted d-block mb-1" style="font-size: 0.85rem;">
                                                        <?= htmlspecialchars($notif['message']) ?>
                                                    </small>
                                                    <small class="text-secondary" style="font-size: 0.75rem;">
                                                        <i class="fas fa-clock me-1"></i>
                                                        <?= date('d/m/Y H:i', strtotime($notif['created_at'])) ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                <?php endforeach; ?>

                                <li class="border-top">
                                    <a class="dropdown-item text-center small text-primary py-2 fw-semibold"
                                        href="../../controllers/NotificationController.php?action=read_all">
                                        <i class="fas fa-check-double me-2"></i>Tout marquer comme lu
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </li>

                    <!-- Profil -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center"
                            href="#"
                            role="button"
                            data-bs-toggle="dropdown">
                            <div class="bg-gradient text-white rounded-circle d-flex align-items-center justify-content-center me-2"
                                style="width: 35px; height: 35px; font-size: 0.9rem; font-weight: 700;">
                                <?php
                                $nameParts = explode(' ', $currentUser);
                                echo strtoupper(substr($nameParts[0], 0, 1));
                                if (count($nameParts) > 1) {
                                    echo strtoupper(substr($nameParts[1], 0, 1));
                                }
                                ?>
                            </div>
                            <span class="d-none d-md-inline"><?= htmlspecialchars($currentUser) ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                            <li class="px-3 py-2 border-bottom">
                                <div class="small text-muted">Connecté en tant que</div>
                                <div class="fw-bold"><?= htmlspecialchars($currentUser) ?></div>
                                <div class="small">
                                    <span class="badge bg-primary mt-1"><?= ucfirst($currentRole) ?></span>
                                </div>
                            </li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li>
                                <a class="dropdown-item" href="../user/profile.php">
                                    <i class="fas fa-user me-2"></i>Mon profil
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="../user/settings.php">
                                    <i class="fas fa-cog me-2"></i>Paramètres
                                </a>
                            </li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li>
                                <a class="dropdown-item text-danger"
                                    href="../../controllers/AuthController.php?action=logout">
                                    <i class="fas fa-sign-out-alt me-2"></i>Déconnexion
                                </a>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Contenu principal -->
    <div class="container main-content">
        <div class="row">
            <div class="col-12 page-content">