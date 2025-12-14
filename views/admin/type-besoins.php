<?php

/**
 * Fichier  : views/admin/type-besoins.php
 * Objet    : Gestion des types de besoins (CRUD complet).
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/TypeBesoin.php';

AuthController::requireRole('admin');

$db = Database::getInstance()->getConnection();

// TRAITEMENT DES ACTIONS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create';

    try {
        switch ($action) {
            case 'create':
                // Créer un type
                $type              = new TypeBesoin();
                $type->libelle     = trim($_POST['libelle']);
                $type->description = trim($_POST['description'] ?? '');
                $type->icone       = trim($_POST['icone'] ?? 'box');
                $type->couleur     = trim($_POST['couleur'] ?? '#6c757d');
                $type->actif       = 1;

                if ($type->create()) {
                    $success = "✅ Type de besoin créé avec succès";
                } else {
                    $error = "❌ Erreur : Ce libellé existe déjà";
                }
                break;

            case 'update':
                // Modifier un type
                $type_id = (int)$_POST['type_id'];

                $stmt = $db->prepare("
                    UPDATE types_besoins 
                    SET libelle = ?, description = ?, icone = ?, couleur = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    trim($_POST['libelle']),
                    trim($_POST['description'] ?? ''),
                    trim($_POST['icone'] ?? 'box'),
                    trim($_POST['couleur'] ?? '#6c757d'),
                    $type_id,
                ]);

                $success = "✅ Type modifié avec succès";
                break;

            case 'delete':
                // Supprimer un type
                $type_id = (int)$_POST['type_id'];

                // Vérifier s'il est utilisé
                $stmt = $db->prepare("SELECT COUNT(*) FROM demandes WHERE type_besoin_id = ?");
                $stmt->execute([$type_id]);
                $count = $stmt->fetchColumn();

                if ($count > 0) {
                    $error = "❌ Impossible de supprimer : $count demande(s) utilisent ce type. Désactivez-le plutôt.";
                } else {
                    $stmt = $db->prepare("DELETE FROM types_besoins WHERE id = ?");
                    $stmt->execute([$type_id]);
                    $success = "✅ Type supprimé avec succès";
                }
                break;

            case 'toggle_status':
                // Activer/Désactiver
                $type_id = (int)$_POST['type_id'];

                $stmt = $db->prepare("SELECT actif FROM types_besoins WHERE id = ?");
                $stmt->execute([$type_id]);
                $current = $stmt->fetchColumn();

                $new_status = $current ? 0 : 1;

                $stmt = $db->prepare("UPDATE types_besoins SET actif = ? WHERE id = ?");
                $stmt->execute([$new_status, $type_id]);

                $success = $new_status ? "✅ Type activé" : "⚠️ Type désactivé";
                break;
        }
    } catch (Exception $e) {
        $error = "❌ Erreur : " . $e->getMessage();
    }
}

// Récupérer tous les types
$types     = TypeBesoin::getAll();
$pageTitle = "Types de Besoins";

require_once __DIR__ . '/../layouts/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-tags text-primary me-2"></i>Types de besoins</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCreateType">
        <i class="fas fa-plus me-2"></i>Nouveau type
    </button>
</div>

<!-- Messages -->
<?php if (isset($success)): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= $success ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?= $error ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Liste des types -->
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h5 class="mb-0">Liste des types (<?= count($types) ?>)</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="bg-light">
                    <tr>
                        <th>#</th>
                        <th>Aperçu</th>
                        <th>Libellé</th>
                        <th>Description</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($types as $t): ?>
                        <tr>
                            <td><?= $t->id ?></td>
                            <td>
                                <span class="badge fs-6" style="background-color: <?= $t->couleur ?>">
                                    <i class="fas fa-<?= $t->icone ?> me-1"></i>
                                    <?= htmlspecialchars($t->libelle) ?>
                                </span>
                            </td>
                            <td><strong><?= htmlspecialchars($t->libelle) ?></strong></td>
                            <td>
                                <small class="text-muted">
                                    <?= htmlspecialchars($t->description ?: 'Aucune description') ?>
                                </small>
                            </td>
                            <td>
                                <?php if ($t->actif): ?>
                                    <span class="badge bg-success">Actif</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Désactivé</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group" role="group">
                                    <!-- Modifier -->
                                    <button
                                        class="btn btn-sm btn-outline-primary"
                                        onclick="openEditTypeModal(<?= htmlspecialchars(json_encode([
                                                                        'id'          => $t->id,
                                                                        'libelle'     => $t->libelle,
                                                                        'description' => $t->description,
                                                                        'icone'       => $t->icone,
                                                                        'couleur'     => $t->couleur,
                                                                    ])) ?>)"
                                        title="Modifier">
                                        <i class="fas fa-edit"></i>
                                    </button>

                                    <!-- Activer/Désactiver -->
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Changer le statut ?')">
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="type_id" value="<?= $t->id ?>">
                                        <button type="submit"
                                            class="btn btn-sm btn-outline-warning"
                                            title="Activer/Désactiver">
                                            <i class="fas fa-<?= $t->actif ? 'ban' : 'check' ?>"></i>
                                        </button>
                                    </form>

                                    <!-- Supprimer -->
                                    <form method="POST" class="d-inline"
                                        onsubmit="return confirm('Supprimer définitivement ce type ?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="type_id" value="<?= $t->id ?>">
                                        <button type="submit"
                                            class="btn btn-sm btn-outline-danger"
                                            title="Supprimer">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL CRÉER -->
<div class="modal fade" id="modalCreateType" tabindex="-1" data-bs-backdrop="false">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Nouveau type de besoin</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">
                            Libellé <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                            name="libelle"
                            class="form-control"
                            required
                            placeholder="Ex: Matériel informatique">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description"
                            class="form-control"
                            rows="2"
                            placeholder="Description optionnelle"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label">Icône FontAwesome</label>
                            <input type="text"
                                name="icone"
                                class="form-control"
                                value="box"
                                placeholder="laptop, code, cloud...">
                            <small class="text-muted">
                                Voir
                                <a href="https://fontawesome.com/icons" target="_blank">fontawesome.com/icons</a>
                            </small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Couleur</label>
                            <input type="color"
                                name="couleur"
                                class="form-control form-control-color"
                                value="#3498db">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">
                        Annuler
                    </button>
                    <button type="submit" class="btn btn-primary">Créer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL MODIFIER -->
<div class="modal fade" id="modalEditType" tabindex="-1" data-bs-backdrop="false">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title">Modifier le type de besoin</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="type_id" id="edit_type_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Libellé</label>
                        <input type="text" name="libelle" id="edit_libelle" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description"
                            id="edit_description"
                            class="form-control"
                            rows="2"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label">Icône</label>
                            <input type="text" name="icone" id="edit_icone" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Couleur</label>
                            <input type="color"
                                name="couleur"
                                id="edit_couleur"
                                class="form-control form-control-color">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">
                        Annuler
                    </button>
                    <button type="submit" class="btn btn-warning">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openEditTypeModal(type) {
        document.getElementById('edit_type_id').value = type.id;
        document.getElementById('edit_libelle').value = type.libelle;
        document.getElementById('edit_description').value = type.description || '';
        document.getElementById('edit_icone').value = type.icone;
        document.getElementById('edit_couleur').value = type.couleur;

        new bootstrap.Modal(document.getElementById('modalEditType')).show();
    }
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>