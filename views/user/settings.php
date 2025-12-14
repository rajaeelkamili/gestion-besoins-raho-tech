<?php

/**
 * Page : Paramètres (Changement mot de passe)
 * Accessible par : Tous les utilisateurs connectés
 * Auteurs   : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/User.php';

AuthController::requireLogin();

$user = AuthController::getCurrentUser();
$msg  = "";

// Changement de mot de passe
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_pass = $_POST['current_password'] ?? '';
    $new_pass     = $_POST['new_password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';

    if (password_verify($current_pass, $user->password)) { // vérification hash
        if ($new_pass === $confirm_pass) {
            if (strlen($new_pass) >= 4) {
                $db       = Database::getInstance();
                $new_hash = password_hash($new_pass, PASSWORD_DEFAULT); // hachage sécurisé

                $sql = "UPDATE users SET password = ? WHERE id = ?";
                if ($db->execute($sql, [$new_hash, $user->id])) {
                    $msg            = "<div class='alert alert-success'>✅ Mot de passe modifié avec succès !</div>";
                    $user->password = $new_hash;
                } else {
                    $msg = "<div class='alert alert-danger'>❌ Erreur technique.</div>";
                }
            } else {
                $msg = "<div class='alert alert-warning'>⚠️ Le mot de passe est trop court (min 4 caractères).</div>";
            }
        } else {
            $msg = "<div class='alert alert-danger'>❌ Les nouveaux mots de passe ne correspondent pas.</div>";
        }
    } else {
        $msg = "<div class='alert alert-danger'>❌ L'ancien mot de passe est incorrect.</div>";
    }
}

$pageTitle = "Paramètres de sécurité";
require_once __DIR__ . '/../layouts/header.php';
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-danger">
            <i class="fas fa-cog me-2"></i>Paramètres
        </h2>
        <a href="../../index.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Retour au tableau de bord
        </a>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card border-0 shadow-lg">
                <div class="card-header bg-danger text-white py-3">
                    <h5 class="mb-0">
                        <i class="fas fa-shield-alt me-2"></i>Sécurité du compte
                    </h5>
                </div>
                <div class="card-body p-4">
                    <?= $msg ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Mot de passe actuel</label>
                            <input type="password"
                                name="current_password"
                                class="form-control"
                                required
                                placeholder="••••••••">
                        </div>

                        <hr class="my-4">

                        <div class="mb-3">
                            <label class="form-label fw-bold text-primary">Nouveau mot de passe</label>
                            <input type="password"
                                name="new_password"
                                class="form-control"
                                required
                                placeholder="••••••••">
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-primary">Confirmer le nouveau</label>
                            <input type="password"
                                name="confirm_password"
                                class="form-control"
                                required
                                placeholder="••••••••">
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-danger py-2">
                                <i class="fas fa-key me-2"></i>Mettre à jour le mot de passe
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="text-center mt-3">
                <a href="profile.php" class="text-muted text-decoration-none small">
                    <i class="fas fa-arrow-left me-1"></i> Retour à mon profil
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>