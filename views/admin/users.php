<?php

/**
 * Fichier  : views/admin/users.php
 * Objet    : Gestion des utilisateurs (CRUD complet).
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/User.php';

AuthController::requireRole('admin');

$db = Database::getInstance()->getConnection();

// TRAITEMENT DES ACTIONS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create';

    try {
        switch ($action) {
            case 'create':
                // Créer un utilisateur
                $user          = new User();
                $user->nom     = trim($_POST['nom']);
                $user->prenom  = trim($_POST['prenom']);
                $user->email   = trim($_POST['email']);
                $user->password = $_POST['password'];
                $user->role    = $_POST['role'];
                $user->service = trim($_POST['service']);
                $user->chefId  = !empty($_POST['chef_id']) ? (int)$_POST['chef_id'] : null;

                if ($user->create()) {
                    $success = "✅ Utilisateur créé avec succès";
                } else {
                    $error = "❌ Erreur : Email déjà utilisé ou données invalides";
                }
                break;

            case 'update':
                // Modifier un utilisateur
                $user_id = (int)$_POST['user_id'];

                $stmt = $db->prepare("
                    UPDATE users 
                    SET nom = ?, prenom = ?, email = ?, role = ?, service = ?, chef_id = ?, statut = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    trim($_POST['nom']),
                    trim($_POST['prenom']),
                    trim($_POST['email']),
                    $_POST['role'],
                    trim($_POST['service']),
                    !empty($_POST['chef_id']) ? (int)$_POST['chef_id'] : null,
                    $_POST['statut'],
                    $user_id,
                ]);

                // Si nouveau mot de passe
                if (!empty($_POST['new_password'])) {
                    $hashed = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
                    $stmt   = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt->execute([$hashed, $user_id]);
                }

                $success = "✅ Utilisateur modifié avec succès";
                break;

            case 'delete':
                // Supprimer ou désactiver
                $user_id = (int)$_POST['user_id'];

                $stmt = $db->prepare("SELECT COUNT(*) FROM demandes WHERE user_id = ?");
                $stmt->execute([$user_id]);
                $count = $stmt->fetchColumn();

                if ($count > 0) {
                    // Désactiver au lieu de supprimer
                    $stmt = $db->prepare("UPDATE users SET statut = 'inactif' WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $warning = "⚠️ Utilisateur désactivé (il a $count demande(s) liée(s))";
                } else {
                    // Suppression définitive
                    $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $success = "✅ Utilisateur supprimé avec succès";
                }
                break;

            case 'toggle_status':
                // Activer/Désactiver
                $user_id       = (int)$_POST['user_id'];
                $currentStatus = $_POST['current_status'];
                $new_status    = ($currentStatus === 'actif') ? 'inactif' : 'actif';

                $stmt = $db->prepare("UPDATE users SET statut = ? WHERE id = ?");
                $stmt->execute([$new_status, $user_id]);

                $success = "✅ Statut modifié : " . ucfirst($new_status);
                break;
        }
    } catch (Exception $e) {
        $error = "❌ Erreur : " . $e->getMessage();
    }
}

// Récupérer tous les utilisateurs
$users = User::getAll();

// Récupérer les chefs (admins + validateurs)
$stmt  = $db->query("
    SELECT id, nom, prenom
    FROM users
    WHERE role IN ('validateur', 'admin')
    ORDER BY nom
");
$chefs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Gestion Utilisateurs";

require_once __DIR__ . '/../layouts/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-users text-primary me-2"></i>Gestion des utilisateurs</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCreateUser">
        <i class="fas fa-user-plus me-2"></i>Nouvel utilisateur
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

<?php if (isset($warning)): ?>
    <div class="alert alert-warning alert-dismissible fade show">
        <?= $warning ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Liste des utilisateurs -->
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h5 class="mb-0">Liste du personnel (<?= count($users) ?>)</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="bg-light">
                    <tr>
                        <th>#</th>
                        <th>Nom complet</th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th>Service</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?= $u->id ?></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2"
                                        style="width: 35px; height: 35px;">
                                        <?= strtoupper(substr($u->prenom, 0, 1) . substr($u->nom, 0, 1)) ?>
                                    </div>
                                    <strong><?= htmlspecialchars($u->getFullName()) ?></strong>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($u->email) ?></td>
                            <td>
                                <?php
                                // match nécessite PHP 8+
                                $badge_role = match ($u->role) {
                                    'admin'      => 'danger',
                                    'validateur' => 'warning',
                                    'demandeur'  => 'info',
                                    default      => 'secondary',
                                };
                                ?>
                                <span class="badge bg-<?= $badge_role ?>"><?= ucfirst($u->role) ?></span>
                            </td>
                            <td><?= htmlspecialchars($u->service) ?></td>
                            <td>
                                <?php if ($u->statut === 'actif'): ?>
                                    <span class="badge bg-success">Actif</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactif</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group" role="group">
                                    <!-- Modifier -->
                                    <button
                                        class="btn btn-sm btn-outline-primary"
                                        onclick="openEditUserModal(<?= htmlspecialchars(json_encode([
                                                                        'id'      => $u->id,
                                                                        'nom'     => $u->nom,
                                                                        'prenom'  => $u->prenom,
                                                                        'email'   => $u->email,
                                                                        'role'    => $u->role,
                                                                        'service' => $u->service,
                                                                        'chef_id' => $u->chefId,
                                                                        'statut'  => $u->statut,
                                                                    ])) ?>)"
                                        title="Modifier">
                                        <i class="fas fa-edit"></i>
                                    </button>

                                    <!-- Activer/Désactiver -->
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Changer le statut ?')">
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="user_id" value="<?= $u->id ?>">
                                        <input type="hidden" name="current_status" value="<?= $u->statut ?>">
                                        <button type="submit"
                                            class="btn btn-sm btn-outline-warning"
                                            title="Activer/Désactiver">
                                            <i class="fas fa-<?= $u->statut === 'actif' ? 'ban' : 'check' ?>"></i>
                                        </button>
                                    </form>

                                    <!-- Supprimer (pas soi-même) -->
                                    <?php if ($u->id != $_SESSION['user_id']): ?>
                                        <form method="POST" class="d-inline"
                                            onsubmit="return confirm('Supprimer cet utilisateur ?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="user_id" value="<?= $u->id ?>">
                                            <button type="submit"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Supprimer">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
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
<div class="modal fade" id="modalCreateUser" tabindex="-1" data-bs-backdrop="false">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Nouvel utilisateur</h5>
                <button type="button"
                    class="btn-close btn-close-white"
                    data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nom <span class="text-danger">*</span></label>
                            <input type="text" name="nom" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Prénom <span class="text-danger">*</span></label>
                            <input type="text" name="prenom" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Mot de passe <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" required minlength="6">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Rôle <span class="text-danger">*</span></label>
                            <select name="role" class="form-select" required>
                                <option value="demandeur">Demandeur</option>
                                <option value="validateur">Validateur</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Service</label>
                            <input type="text" name="service" class="form-control" value="Général">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Chef hiérarchique (optionnel)</label>
                            <select name="chef_id" class="form-select">
                                <option value="">Aucun</option>
                                <?php foreach ($chefs as $chef): ?>
                                    <option value="<?= $chef['id'] ?>">
                                        <?= htmlspecialchars($chef['prenom'] . ' ' . $chef['nom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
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
<div class="modal fade" id="modalEditUser" tabindex="-1" data-bs-backdrop="false">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title">Modifier l'utilisateur</h5>
                <button type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="user_id" id="edit_user_id">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nom</label>
                            <input type="text" name="nom" id="edit_nom" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Prénom</label>
                            <input type="text" name="prenom" id="edit_prenom" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" id="edit_email" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Nouveau mot de passe (optionnel)</label>
                            <input type="password"
                                name="new_password"
                                class="form-control"
                                placeholder="Laisser vide pour ne pas changer">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Rôle</label>
                            <select name="role" id="edit_role" class="form-select">
                                <option value="demandeur">Demandeur</option>
                                <option value="validateur">Validateur</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Statut</label>
                            <select name="statut" id="edit_statut" class="form-select">
                                <option value="actif">Actif</option>
                                <option value="inactif">Inactif</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Service</label>
                            <input type="text" name="service" id="edit_service" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Chef hiérarchique</label>
                            <select name="chef_id" id="edit_chef_id" class="form-select">
                                <option value="">Aucun</option>
                                <?php foreach ($chefs as $chef): ?>
                                    <option value="<?= $chef['id'] ?>">
                                        <?= htmlspecialchars($chef['prenom'] . ' ' . $chef['nom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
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
    function openEditUserModal(user) {
        document.getElementById('edit_user_id').value = user.id;
        document.getElementById('edit_nom').value = user.nom;
        document.getElementById('edit_prenom').value = user.prenom;
        document.getElementById('edit_email').value = user.email;
        document.getElementById('edit_role').value = user.role;
        document.getElementById('edit_service').value = user.service;
        document.getElementById('edit_statut').value = user.statut;
        document.getElementById('edit_chef_id').value = user.chef_id || '';

        new bootstrap.Modal(document.getElementById('modalEditUser')).show();
    }
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>