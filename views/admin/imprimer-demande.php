<?php

/**
 * Fichier  : views/admin/imprimer-demande.php
 * Objet    : Génération de la fiche d'expression de besoin imprimable (A4).
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/Demande.php';

// 1. Sécurité
AuthController::requireLogin();
$currentUser = AuthController::getCurrentUser();

// 2. Récupération de la demande
if (!isset($_GET['id'])) {
    die("ID de demande manquant.");
}

$demande = Demande::getById($_GET['id']);

if (!$demande) {
    die("Demande introuvable.");
}

// 3. Vérification des droits
$canView = ($currentUser->role === 'admin')
    || ($currentUser->role === 'validateur')
    || ($currentUser->id === $demande->userId);

if (!$canView) {
    die("Accès refusé.");
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Demande <?= $demande->id ?> - Impression</title>
    <!-- Bootstrap 5 pour la mise en page -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        body {
            background-color: #f3f4f6;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* La feuille de papier A4 centrée */
        .sheet {
            background: white;
            width: 210mm;
            min-height: 297mm;
            margin: 30px auto;
            padding: 20mm;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        /* Style spécifique pour l'impression */
        @media print {
            body {
                background: white;
                margin: 0;
            }

            .sheet {
                width: 100%;
                margin: 0;
                box-shadow: none;
                padding: 10mm;
            }

            .no-print {
                display: none !important;
            }

            /* Force l'impression des couleurs de fond (badges, header tables) */
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }

        .header-logo {
            font-size: 24px;
            font-weight: bold;
            color: #1e3a8a;
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 10px;
            margin-bottom: 30px;
        }

        .box-info {
            background-color: #f8f9fa;
            border: 1px solid #e9ecef;
            padding: 15px;
            border-radius: 5px;
            height: 100%;
        }

        .section-title {
            background-color: #e2e8f0;
            padding: 8px 15px;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 0.9rem;
            margin-bottom: 15px;
            border-left: 5px solid #1e3a8a;
        }

        .signature-box {
            height: 120px;
            border: 1px dashed #ccc;
            margin-top: 10px;
            position: relative;
        }

        .stamp {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-15deg);
            font-size: 2rem;
            font-weight: bold;
            text-transform: uppercase;
            border: 3px solid;
            padding: 10px 20px;
            opacity: 0.8;
        }

        .stamp-validee {
            color: #10b981;
            border-color: #10b981;
        }

        .stamp-rejetee {
            color: #ef4444;
            border-color: #ef4444;
        }

        .stamp-attente {
            color: #f59e0b;
            border-color: #f59e0b;
        }
    </style>
</head>

<body>

    <!-- Barre d'outils (Cachée à l'impression) -->
    <div class="container mt-3 mb-3 no-print d-flex justify-content-center gap-3">
        <button onclick="window.print()" class="btn btn-primary btn-lg shadow">
            <i class="fas fa-print me-2"></i>Imprimer / Sauvegarder en PDF
        </button>
        <button onclick="window.close()" class="btn btn-secondary btn-lg shadow">
            Fermer
        </button>
    </div>

    <!-- Feuille A4 -->
    <div class="sheet">

        <!-- En-tête -->
        <div class="row header-logo align-items-center">
            <div class="col-6">
                <i class="fas fa-cube me-2"></i>RaHo Tech
            </div>
            <div class="col-6 text-end fs-6 text-muted fw-normal">
                Fiche d'Expression de Besoin<br>
                Réf: DEM-<?= date('Y') ?>-<?= str_pad($demande->id, 4, '0', STR_PAD_LEFT) ?>
            </div>
        </div>

        <!-- Informations Générales -->
        <div class="row mb-4">
            <div class="col-6">
                <div class="box-info">
                    <h6 class="fw-bold text-primary mb-3">DEMANDEUR</h6>
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted" width="80">Nom :</td>
                            <td class="fw-bold"><?= htmlspecialchars($demande->demandeurNom) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Prénom :</td>
                            <td class="fw-bold"><?= htmlspecialchars($demande->demandeurPrenom) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Email :</td>
                            <td><?= htmlspecialchars($demande->demandeurEmail) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Date :</td>
                            <td><?= date('d/m/Y', strtotime($demande->createdAt)) ?></td>
                        </tr>
                    </table>
                </div>
            </div>
            <div class="col-6">
                <div class="box-info">
                    <h6 class="fw-bold text-primary mb-3">CONTEXTE</h6>
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted" width="100">Type :</td>
                            <td><?= htmlspecialchars($demande->typeBesoinLibelle) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Urgence :</td>
                            <td><?= ucfirst($demande->urgence) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Pour le :</td>
                            <td><?= $demande->dateSouhaitee ? date('d/m/Y', strtotime($demande->dateSouhaitee)) : 'Non spécifié' ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Budget Est. :</td>
                            <td class="fw-bold"><?= number_format($demande->budgetEstime, 2) ?> DH</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Détails de la demande -->
        <div class="mb-4">
            <div class="section-title">Description du Besoin</div>
            <div class="p-3 border rounded mb-3">
                <h5 class="fw-bold mb-3"><?= html_entity_decode($demande->titre, ENT_QUOTES) ?></h5>
                <p style="white-space: pre-line; text-align: justify;">
                    <?= html_entity_decode($demande->description, ENT_QUOTES) ?>
                </p>
            </div>

            <div class="section-title">Justification</div>
            <div class="p-3 border rounded bg-light fst-italic">
                "<?= html_entity_decode($demande->justification, ENT_QUOTES) ?>"
            </div>
        </div>

        <!-- Cadre Réservé Administration -->
        <div class="mt-5">
            <div class="row">
                <!-- Signature Demandeur -->
                <div class="col-6">
                    <div class="text-center fw-bold mb-2">Signature du Demandeur</div>
                    <div class="signature-box d-flex align-items-end justify-content-center pb-2">
                        <small class="text-muted">Signé électroniquement le <?= date('d/m/Y', strtotime($demande->createdAt)) ?></small>
                    </div>
                </div>

                <!-- Décision Validateur -->
                <div class="col-6">
                    <div class="text-center fw-bold mb-2">Décision du Responsable</div>
                    <div class="signature-box bg-light">

                        <!-- Tampon Numérique -->
                        <?php if ($demande->statut == 'validee' || $demande->statut == 'traitee'): ?>
                            <div class="stamp stamp-validee">APPROUVÉ</div>
                        <?php elseif ($demande->statut == 'rejetee'): ?>
                            <div class="stamp stamp-rejetee">REFUSÉ</div>
                        <?php else: ?>
                            <div class="stamp stamp-attente">EN ATTENTE</div>
                        <?php endif; ?>

                        <!-- Détails validation -->
                        <?php if ($demande->statut != 'en_attente'): ?>
                            <div class="position-absolute bottom-0 w-100 text-center pb-2">
                                <small class="d-block text-muted">Traité le : <?= date('d/m/Y', strtotime($demande->updatedAt)) ?></small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer pied de page -->
        <div class="fixed-bottom position-absolute bottom-0 w-100 text-center text-muted small pb-4">
            Document généré automatiquement par le système RaHo Tech le <?= date('d/m/Y à H:i') ?>.<br>
            Merci de ne pas jeter sur la voie publique.
        </div>

    </div>

</body>

</html>