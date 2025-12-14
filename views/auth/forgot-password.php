<?php

/**
 * Fichier  : views/auth/forgot-password.php
 * Objet    : Simulation de réinitialisation de mot de passe.
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Database.php';

$message     = "";
$messageType = ""; // success ou danger

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);

    $db = Database::getInstance()->getConnection();

    // 1. Vérifier si l'email existe
    $stmt = $db->prepare("SELECT id, nom, prenom FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // 2. Générer un mot de passe temporaire (démo)
        $tempPassword   = "pass" . rand(1000, 9999);  // pour du vrai prod, préférer random_int
        $hashedPassword = password_hash($tempPassword, PASSWORD_DEFAULT);

        // 3. Mettre à jour la base
        $update = $db->prepare("UPDATE users SET password = ? WHERE id = ?");

        if ($update->execute([$hashedPassword, $user['id']])) {
            // 4. Simulation : afficher le mot de passe à l'écran
            $messageType = "success";
            $message = "
                <strong>Identité vérifiée !</strong><br>
                En environnement de production, un email serait envoyé.<br>
                Pour la démo, voici votre mot de passe temporaire : <br>
                <h2 class='mt-2'>{$tempPassword}</h2>
                <a href='login.php' class='btn btn-light btn-sm mt-2'>Se connecter maintenant</a>
            ";
        } else {
            $messageType = "danger";
            $message     = "Erreur technique lors de la réinitialisation.";
        }
    } else {
        $messageType = "danger";
        $message     = "Aucun compte trouvé avec cet email.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Récupération mot de passe - RaHo Tech</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../public/css/style.css">
</head>
<body class="login-page">


    <div class="login-wrapper" style="max-width: 500px; min-height: auto;">
       
        <div class="form-panel w-100">
            <div class="text-center mb-4">
                <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3"
                     style="width: 60px; height: 60px; font-size: 24px;">
                    <i class="fas fa-key"></i>
                </div>
                <h3>Mot de passe oublié ?</h3>
                <p class="text-muted">Entrez votre email pour réinitialiser votre accès.</p>
            </div>
           
            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType ?> text-center shadow-sm">
                    <?= $message ?>
                </div>
            <?php endif; ?>
           
            <?php if ($messageType !== 'success'): ?>
                <form method="POST">
                    <div class="form-floating mb-3">
                        <input type="email" class="form-control" id="email" name="email" placeholder="name@example.com" required>
                        <label for="email"><i class="fas fa-envelope me-2"></i>Votre Email</label>
                    </div>
                   
                    <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
                        <i class="fas fa-paper-plane me-2"></i>Réinitialiser
                    </button>
                </form>
            <?php endif; ?>
           
            <div class="text-center border-top pt-3">
                <a href="login.php" class="text-decoration-none text-secondary">
                    <i class="fas fa-arrow-left me-1"></i> Retour à la connexion
                </a>
            </div>
        </div>
       
    </div>


</body>
</html>