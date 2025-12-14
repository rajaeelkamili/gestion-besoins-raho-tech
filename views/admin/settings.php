<?php

/**
 * Fichier  : views/admin/settings.php
 * Objet    : Changement de mot de passe de l'utilisateur connecté.
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/User.php';

AuthController::requireLogin();

$user = AuthController::getCurrentUser();
$msg  = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass = $_POST['password'] ?? '';
    $conf = $_POST['confirm']  ?? '';

    if ($pass === $conf && strlen($pass) >= 4) {
        $db   = Database::getInstance();
        $hash = password_hash($pass, PASSWORD_DEFAULT);

        $db->execute(
            "UPDATE users SET password = ? WHERE id = ?",
            [$hash, $user->id]
        );

        $msg = "<div class='alert alert-success'>Mot de passe mis à jour !</div>";
    } else {
        $msg = "<div class='alert alert-danger'>Erreur : Mots de passe différents ou trop courts.</div>";
    }
}

require_once __DIR__ . '/../layouts/header.php';
?>

<div class="container mt-4" style="max-width:500px">
    <h3>
        <i class="fas fa-cog text-secondary"></i> Paramètres
    </h3>
    <?= $msg ?>
    <div class="card p-4 shadow-sm mt-3">
        <form method="POST">
            <div class="mb-3">
                <label>Nouveau mot de passe</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Confirmer</label>
                <input type="password" name="confirm" class="form-control" required>
            </div>
            <button class="btn btn-primary w-100">Enregistrer</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>