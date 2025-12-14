<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/Notification.php';

AuthController::requireLogin();

$pageTitle     = "Mes Notifications";
$userId        = $_SESSION['user_id'];
$notifications = Notification::getAll($userId);
$unreadCount   = Notification::countUnread($userId);

include __DIR__ . '/../layouts/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include __DIR__ . '/../layouts/sidebar.php'; ?>

        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center
                        pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="bi bi-bell"></i> Mes Notifications
                    <?php if ($unreadCount > 0): ?>
                        <span class="badge bg-danger"><?= $unreadCount ?></span>
                    <?php endif; ?>
                </h1>

                <div class="btn-toolbar">
                    <?php if ($unreadCount > 0): ?>
                        <a href="../../controllers/NotificationController.php?action=read_all"
                           class="btn btn-sm btn-outline-primary me-2">
                            <i class="bi bi-check-all"></i> Tout marquer comme lu
                        </a>
                    <?php endif; ?>

                    <a href="../../controllers/NotificationController.php?action=delete_all_read"
                       class="btn btn-sm btn-outline-danger"
                       onclick="return confirm('Supprimer toutes les notifications lues ?')">
                        <i class="bi bi-trash"></i> Nettoyer
                    </a>
                </div>
            </div>

            <?php if (empty($notifications)): ?>
                <div class="alert alert-info text-center">
                    <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                    <p class="mt-3">Aucune notification pour le moment</p>
                </div>
            <?php else: ?>
                <div class="list-group">
                    <?php foreach ($notifications as $notif): ?>
                        <a href="../../controllers/NotificationController.php?action=read&id=<?= $notif['id'] ?>"
                           class="list-group-item list-group-item-action
                                  <?= $notif['lu'] == 0 ? 'list-group-item-primary' : '' ?>">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">
                                    <?php
                                    $icon = match ($notif['type']) {
                                        'nouvelle_demande' => '📩',
                                        'validation'       => '✅',
                                        'rejet'            => '❌',
                                        'traitement'       => '🔄',
                                        'commentaire'      => '💬',
                                        default            => '🔔'
                                    };
                                    echo $icon . ' ' . htmlspecialchars($notif['titre']);?> // échappement XSS
                                </h6>
                                <small class="text-muted">
                                    <?php
                                    $date = new DateTime($notif['created_at']);
                                    echo $date->format('d/m/Y à H:i'); // formatage DateTime
                                    ?>
                                </small>
                            </div>

                            <p class="mb-1">
                                <?= nl2br(htmlspecialchars($notif['message'])) // échappement + sauts de ligne ?>
                            </p>

                            <?php if (!empty($notif['demande_titre'])): ?>
                                <small class="text-muted">
                                    <i class="bi bi-file-text"></i>
                                    <?= htmlspecialchars($notif['demande_titre']) ?>
                                </small>
                            <?php endif; ?>

                            <?php if ($notif['lu'] == 0): ?>
                                <span class="badge bg-primary">Nouveau</span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>