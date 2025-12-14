<?php

/**
 * Fichier  : views/admin/toutes-demandes.php
 * Objet    : Vue globale de toutes les demandes (filtres + stats).
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/Demande.php';
require_once __DIR__ . '/../../models/TypeBesoin.php';

AuthController::requireRole('admin');

// Filtres
$filtre_statut  = $_GET['statut']   ?? '';
$filtre_urgence = $_GET['urgence']  ?? '';
$recherche      = $_GET['recherche'] ?? '';

// Connexion PDO
$db = Database::getInstance()->getConnection();

// Construction de la requête principale
$sql = "
    SELECT d.*, 
           u.nom    AS demandeur_nom, 
           u.prenom AS demandeur_prenom, 
           u.email  AS demandeur_email,
           tb.libelle AS type_besoin_libelle, 
           tb.icone   AS type_besoin_icone, 
           tb.couleur AS type_besoin_couleur
    FROM demandes d
    JOIN users u ON d.user_id = u.id
    JOIN types_besoins tb ON d.type_besoin_id = tb.id
    WHERE 1=1
";

$params = [];

// Filtres dynamiques
if (!empty($filtre_statut)) {
    $sql       .= " AND d.statut = ?";
    $params[]   = $filtre_statut;
}

if (!empty($filtre_urgence)) {
    $sql       .= " AND d.urgence = ?";
    $params[]   = $filtre_urgence;
}

if (!empty($recherche)) {
    $sql .= " AND (d.titre LIKE ? OR d.description LIKE ? OR u.nom LIKE ? OR u.prenom LIKE ?)";
    $search_term = "%{$recherche}%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$sql .= " ORDER BY d.created_at DESC";

$stmt     = $db->prepare($sql);
$stmt->execute($params);
$demandes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques globales
$stats_sql = "
    SELECT 
        COUNT(*)                                           AS total,
        SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) AS en_attente,
        SUM(CASE WHEN statut = 'validee'    THEN 1 ELSE 0 END) AS validees,
        SUM(CASE WHEN statut = 'rejetee'    THEN 1 ELSE 0 END) AS rejetees,
        SUM(CASE WHEN statut = 'traitee'    THEN 1 ELSE 0 END) AS traitees
    FROM demandes
";

$stats = $db->query($stats_sql)->fetch(PDO::FETCH_ASSOC);

$pageTitle = "Toutes les demandes";

require_once __DIR__ . '/../layouts/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="fas fa-list-ul text-primary me-2"></i>
        Toutes les demandes
    </h2>
    <a href="dashboard.php" class="btn btn-outline-secondary">Retour Dashboard</a>
</div>

<!-- Statistiques -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-center shadow-sm">
            <div class="card-body">
                <h3 class="text-primary mb-0"><?= $stats['total'] ?></h3>
                <small class="text-muted">Total</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center shadow-sm">
            <div class="card-body">
                <h3 class="text-warning mb-0"><?= $stats['en_attente'] ?></h3>
                <small class="text-muted">En attente</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center shadow-sm">
            <div class="card-body">
                <h3 class="text-success mb-0"><?= $stats['validees'] ?></h3>
                <small class="text-muted">Validées</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center shadow-sm">
            <div class="card-body">
                <h3 class="text-info mb-0"><?= $stats['traitees'] ?></h3>
                <small class="text-muted">Traitées</small>
            </div>
        </div>
    </div>
</div>

<!-- Filtres -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label small text-muted">Statut</label>
                <select name="statut" class="form-select" onchange="this.form.submit()">
                    <option value="">-- Tous les statuts --</option>
                    <option value="en_attente" <?= $filtre_statut === 'en_attente' ? 'selected' : '' ?>>En attente</option>
                    <option value="en_cours_validation" <?= $filtre_statut === 'en_cours_validation' ? 'selected' : '' ?>>En cours</option>
                    <option value="validee" <?= $filtre_statut === 'validee' ? 'selected' : '' ?>>Validée</option>
                    <option value="rejetee" <?= $filtre_statut === 'rejetee' ? 'selected' : '' ?>>Rejetée</option>
                    <option value="traitee" <?= $filtre_statut === 'traitee' ? 'selected' : '' ?>>Traitée</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">Urgence</label>
                <select name="urgence" class="form-select" onchange="this.form.submit()">
                    <option value="">-- Toutes --</option>
                    <option value="urgente" <?= $filtre_urgence === 'urgente' ? 'selected' : '' ?>>Urgente</option>
                    <option value="moyenne" <?= $filtre_urgence === 'moyenne' ? 'selected' : '' ?>>Moyenne</option>
                    <option value="faible" <?= $filtre_urgence === 'faible'  ? 'selected' : '' ?>>Faible</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small text-muted">Recherche</label>
                <input type="text"
                    name="recherche"
                    class="form-control"
                    placeholder="Titre, description, nom, prénom..."
                    value="<?= htmlspecialchars($recherche) ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search"></i> Filtrer
                </button>
            </div>
        </form>

        <?php if (!empty($filtre_statut) || !empty($filtre_urgence) || !empty($recherche)): ?>
            <div class="mt-3">
                <a href="toutes-demandes.php" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-times"></i> Réinitialiser les filtres
                </a>
                <span class="text-muted ms-3">
                    <i class="fas fa-filter"></i> <?= count($demandes) ?> résultat(s) trouvé(s)
                </span>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Table des demandes -->
<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th>#</th>
                        <th>Demandeur</th>
                        <th>Titre</th>
                        <th>Type</th>
                        <th>Urgence</th>
                        <th>Statut</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($demandes)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <i class="fas fa-inbox fs-1 text-muted mb-3 d-block"></i>
                                <p class="text-muted">Aucune demande trouvée avec ces critères</p>
                                <a href="toutes-demandes.php" class="btn btn-sm btn-outline-primary">
                                    Voir toutes les demandes
                                </a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($demandes as $d): ?>
                            <?php
                            // Badges urgence (PHP 8+ pour match)
                            $badge_urgence = match ($d['urgence']) {
                                'urgente' => '<span class="badge bg-danger">🔴 Urgente</span>',
                                'moyenne' => '<span class="badge bg-warning text-dark">🟡 Moyenne</span>',
                                'faible'  => '<span class="badge bg-secondary">⚪ Faible</span>',
                                default   => '<span class="badge bg-secondary">-</span>',
                            };

                            // Badges statut
                            $badge_statut = match ($d['statut']) {
                                'en_attente'          => '<span class="badge bg-warning">En attente</span>',
                                'en_cours_validation' => '<span class="badge bg-info">En cours</span>',
                                'validee'             => '<span class="badge bg-success">Validée</span>',
                                'rejetee'             => '<span class="badge bg-danger">Rejetée</span>',
                                'traitee'             => '<span class="badge bg-primary">Traitée</span>',
                                default               => '<span class="badge bg-secondary">-</span>',
                            };
                            ?>
                            <tr>
                                <td class="fw-bold">#<?= $d['id'] ?></td>
                                <td>
                                    <div class="fw-bold">
                                        <?= htmlspecialchars($d['demandeur_prenom'] . ' ' . $d['demandeur_nom']) ?>
                                    </div>
                                    <small class="text-muted">
                                        <?= htmlspecialchars($d['demandeur_email']) ?>
                                    </small>
                                </td>
                                <td><?= htmlspecialchars(html_entity_decode($d['titre'], ENT_QUOTES)) ?></td>
                                <td>
                                    <span class="badge" style="background-color: <?= $d['type_besoin_couleur'] ?>">
                                        <i class="fas fa-<?= $d['type_besoin_icone'] ?>"></i>
                                        <?= htmlspecialchars($d['type_besoin_libelle']) ?>
                                    </span>
                                </td>
                                <td><?= $badge_urgence ?></td>
                                <td><?= $badge_statut ?></td>
                                <td><?= date('d/m/Y', strtotime($d['created_at'])) ?></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="detail-demande.php?id=<?= $d['id'] ?>"
                                            class="btn btn-sm btn-outline-primary"
                                            title="Voir détails">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="imprimer-demande.php?id=<?= $d['id'] ?>"
                                            target="_blank"
                                            class="btn btn-sm btn-outline-dark"
                                            title="Imprimer PDF">
                                            <i class="fas fa-print"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>