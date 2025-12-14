<?php

/**
 * Fichier  : views/components/notifications-badge.php
 * Objet    : Icône cloche + dropdown notifications non lues.
 * Auteurs  : Rajae Elkamili , Houda Riad
 */

require_once __DIR__ . '/../../models/Notification.php';
require_once __DIR__ . '/../../utils/DateHelper.php';

$userId = $_SESSION['user_id'] ?? 0;
$notifs = Notification::getUnread($userId);
$count  = count($notifs);
?>
<li class="nav-item dropdown">
    <a class="nav-link position-relative"
        href="#"
        role="button"
        data-bs-toggle="dropdown">
        <i class="fas fa-bell fa-lg"></i>
        <?php if ($count > 0): ?>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                <?= $count > 9 ? '9+' : $count ?>
            </span>
        <?php endif; ?>
    </a>
    <ul class="dropdown-menu dropdown-menu-end shadow-lg"
        style="width: 320px; max-height: 400px; overflow-y: auto;">
        <li class="dropdown-header bg-light fw-bold d-flex justify-content-between align-items-center">
            <span>Notifications (<?= $count ?>)</span>
            <?php if ($count > 0): ?>
                <a href="<?= BASE_URL ?>controllers/NotificationController.php?action=read_all"
                    class="btn btn-sm btn-link text-decoration-none p-0"
                    style="font-size: 0.75rem;">
                    Tout marquer lu
                </a>
            <?php endif; ?>
        </li>

        <?php if ($count === 0): ?>
            <li class="p-3 text-center text-muted small">
                <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                Aucune nouvelle notification
            </li>
        <?php else: ?>
            <?php foreach ($notifs as $n): ?>
                <li>
                    <a class="dropdown-item p-3 border-bottom hover-bg-light"
                        href="<?= BASE_URL ?>controllers/NotificationController.php?action=read&id=<?= $n['id'] ?>"
                        style="transition: background-color 0.2s;">
                        <div class="d-flex">
                            <div class="me-2 mt-1">
                                <?php
                                $icons = [
                                    'validation'       => '<i class="fas fa-check-circle text-success"></i>',
                                    'rejet'            => '<i class="fas fa-times-circle text-danger"></i>',
                                    'nouvelle_demande' => '<i class="fas fa-file-alt text-primary"></i>',
                                    'traitement'       => '<i class="fas fa-cog text-warning"></i>',
                                    'commentaire'      => '<i class="fas fa-comment text-info"></i>',
                                ];
                                echo $icons[$n['type']] ?? '<i class="fas fa-bell text-secondary"></i>';
                                ?>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-1 small fw-bold">
                                    <?= htmlspecialchars($n['titre']) ?>
                                </h6>
                                <p class="mb-1 small text-muted text-wrap" style="font-size: 0.8rem;">
                                    <?= htmlspecialchars(substr($n['message'], 0, 80)) ?>
                                    <?= strlen($n['message']) > 80 ? '...' : '' ?>
                                </p>
                                <small class="text-secondary" style="font-size: 0.7rem;">
                                    <i class="far fa-clock"></i>
                                    <?= DateHelper::timeAgo($n['created_at']) ?>
                                </small>
                            </div>
                        </div>
                    </a>
                </li>
            <?php endforeach; ?>

            <li class="border-top">
                <a class="dropdown-item text-center small text-primary py-2 fw-bold"
                    href="<?= BASE_URL ?>views/user/notifications.php">
                    <i class="fas fa-list"></i> Voir toutes les notifications
                </a>
            </li>
        <?php endif; ?>
    </ul>
</li>

<style>
    .hover-bg-light:hover {
        background-color: #f8f9fa !important;
    }
</style>