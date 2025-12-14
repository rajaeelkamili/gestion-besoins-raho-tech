<?php

/**
 * Fichier  : views/auth/login.php
 * Objet    : Page de connexion principale RaHo Tech.
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';

if (AuthController::isLoggedIn()) {
    $role = $_SESSION['user_role'] ?? 'demandeur';

    if ($role === 'admin') {
        header('Location: ../admin/dashboard.php');
    } elseif ($role === 'validateur') {
        header('Location: ../validateur/dashboard.php');
    } else {
        header('Location: ../demandeur/dashboard.php');
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - RaHo Tech</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
        rel="stylesheet">
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../public/css/style.css">
</head>

<body class="login-page">

    <div id="tech-icons"></div>

    <div class="login-wrapper">

        <!-- Branding -->
        <div class="branding-panel">
            <div class="logo-large">
                <i class="fas fa-laptop-code"></i>
            </div>

            <div class="branding-text">
                <h1>RaHo TECH</h1>
                <p>Système de Gestion des Besoins</p>
                <p class="authors">Par Rajae & Houda</p>
            </div>

            <div class="features-list">
                <div class="feature-item">
                    <i class="fas fa-check"></i>
                    <span>Gestion centralisée des demandes</span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-check"></i>
                    <span>Validation hiérarchique automatisée</span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-check"></i>
                    <span>Suivi en temps réel</span>
                </div>
                <div class="feature-item">
                    <i class="fas fa-check"></i>
                    <span>Notifications intelligentes</span>
                </div>
            </div>
        </div>

        <!-- Formulaire -->
        <div class="form-panel">
            <div class="form-header">
                <h2>Connexion</h2>
                <p>Accédez à votre espace de gestion</p>
            </div>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?= htmlspecialchars($_SESSION['error']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <form action="../../controllers/AuthController.php?action=login"
                method="POST"
                id="loginForm">
                <div class="form-floating">
                    <input type="email"
                        class="form-control"
                        id="email"
                        name="email"
                        placeholder="exemple@rahotech.ma"
                        required
                        autofocus>
                    <label for="email">
                        <i class="fas fa-envelope me-2"></i>Adresse email
                    </label>
                </div>

                <div class="form-floating">
                    <input type="password"
                        class="form-control"
                        id="password"
                        name="password"
                        placeholder="Mot de passe"
                        required>
                    <label for="password">
                        <i class="fas fa-lock me-2"></i>Mot de passe
                    </label>
                </div>

                <div class="text-end mb-3 mt-1">
                    <a href="forgot-password.php"
                        class="small text-decoration-none text-primary">
                        Mot de passe oublié ?
                    </a>
                </div>

                <button type="submit" class="btn btn-login w-100">
                    <i class="fas fa-sign-in-alt me-2"></i>Se connecter
                </button>
            </form>

            <div class="divider">
                <span>Comptes de test disponibles</span>
            </div>

            <div class="demo-accounts">
                <div class="demo-account"
                    onclick="fillCredentials('a.mansouri@rahotech.ma', 'password')">
                    <span class="role-badge role-demandeur">
                        <i class="fas fa-user me-1"></i>Demandeur
                    </span>
                    <strong>a.mansouri@rahotech.ma</strong>
                    <small>Mot de passe : <code>password</code></small>
                </div>

                <div class="demo-account"
                    onclick="fillCredentials('m.tazi@rahotech.ma', 'password')">
                    <span class="role-badge role-validateur">
                        <i class="fas fa-user-check me-1"></i>Validateur
                    </span>
                    <strong>m.tazi@rahotech.ma</strong>
                    <small>Mot de passe : <code>password</code></small>
                </div>

                <div class="demo-account"
                    onclick="fillCredentials('k.alami@rahotech.ma', 'password')">
                    <span class="role-badge role-admin">
                        <i class="fas fa-user-shield me-1"></i>Administrateur
                    </span>
                    <strong>k.alami@rahotech.ma</strong>
                    <small>Mot de passe : <code>password</code></small>
                </div>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Configuration des icônes tech
        const techIcons = [
            'fa-laptop-code', 'fa-server', 'fa-database', 'fa-code',
            'fa-microchip', 'fa-network-wired', 'fa-cloud', 'fa-cogs',
            'fa-terminal', 'fa-code-branch', 'fa-cube', 'fa-layer-group',
            'fa-rocket', 'fa-lightbulb', 'fa-chart-line', 'fa-shield-alt',
            'fa-brain', 'fa-wifi', 'fa-lock', 'fa-sitemap'
        ];

        // Créer et animer les icônes tech flottantes
        function createTechIcons() {
            const container = document.getElementById('tech-icons');
            const iconCount = 25;

            for (let i = 0; i < iconCount; i++) {
                const icon = document.createElement('i');
                const randomIcon = techIcons[Math.floor(Math.random() * techIcons.length)];
                icon.className = `fas ${randomIcon} tech-icon`;

                // Position de départ aléatoire
                const startX = Math.random() * 100;
                const startY = 100 + Math.random() * 20;
                icon.style.left = startX + '%';
                icon.style.top = startY + '%';

                // Taille aléatoire
                const size = 1.5 + Math.random() * 1.5;
                icon.style.fontSize = size + 'rem';

                // Paramètres d'animation
                const duration = 15 + Math.random() * 25;
                const delay = Math.random() * 10;

                setTimeout(() => {
                    animateIcon(icon, duration);
                }, delay * 1000);

                container.appendChild(icon);
            }
        }

        // Animation d'une icône
        function animateIcon(icon, duration) {
            const startTime = Date.now();
            const startX = parseFloat(icon.style.left);

            function animate() {
                const elapsed = (Date.now() - startTime) / 1000;
                const progress = elapsed / duration;

                if (progress < 1) {
                    const currentY = 100 - (progress * 120);
                    const currentX = startX + Math.sin(progress * Math.PI * 4) * 5;
                    const opacity = Math.sin(progress * Math.PI) * 0.8;
                    const rotation = progress * 360;

                    icon.style.top = currentY + '%';
                    icon.style.left = currentX + '%';
                    icon.style.opacity = opacity;
                    icon.style.transform = `rotate(${rotation}deg)`;

                    requestAnimationFrame(animate);
                } else {
                    // Réinitialiser et recommencer
                    icon.style.top = (100 + Math.random() * 20) + '%';
                    icon.style.left = (Math.random() * 100) + '%';
                    icon.style.opacity = 0;

                    setTimeout(() => {
                        animateIcon(icon, duration);
                    }, Math.random() * 5000);
                }
            }

            animate();
        }

        // Initialiser les icônes au chargement
        createTechIcons();

        // Remplir les credentials automatiquement
        function fillCredentials(email, password) {
            const emailField = document.getElementById('email');
            const passwordField = document.getElementById('password');

            emailField.value = email;
            passwordField.value = password;

            // Animation de validation
            emailField.classList.add('is-valid');
            passwordField.classList.add('is-valid');

            setTimeout(() => {
                emailField.classList.remove('is-valid');
                passwordField.classList.remove('is-valid');
            }, 2000);

            // Focus sur le bouton
            document.querySelector('.btn-login').focus();
        }

        // Gestion du formulaire
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const button = this.querySelector('.btn-login');
            const originalHTML = button.innerHTML;

            button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Connexion en cours...';
            button.disabled = true;

        });
    </script>
</body>

</html>