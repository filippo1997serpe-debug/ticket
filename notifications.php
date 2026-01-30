<?php
/**
 * Help Desk Aziendale - Notifiche
 */

require_once __DIR__ . '/config/config.php';
require_once BASE_PATH . '/classes/Notification.php';

requireLogin();

$pageTitle = 'Notifiche';

$notificationModel = new Notification();

// Segna come lette
if (isset($_GET['mark_read'])) {
    if ($_GET['mark_read'] === 'all') {
        $notificationModel->markAllAsRead($_SESSION['user_id']);
    } else {
        $notificationModel->markAsRead(intval($_GET['mark_read']), $_SESSION['user_id']);
    }
    redirect('notifications.php');
}

// Elimina
if (isset($_GET['delete'])) {
    $notificationModel->delete(intval($_GET['delete']), $_SESSION['user_id']);
    redirect('notifications.php');
}

$notifications = $notificationModel->getByUser($_SESSION['user_id'], false, 50);
$unreadCount = $notificationModel->countUnread($_SESSION['user_id']);

include BASE_PATH . '/templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">
        Notifiche
        <?php if ($unreadCount > 0): ?>
        <span class="badge bg-danger"><?= $unreadCount ?> non lette</span>
        <?php endif; ?>
    </h1>
    <?php if ($unreadCount > 0): ?>
    <a href="?mark_read=all" class="btn btn-outline-primary">
        <i class="fas fa-check-double me-2"></i>Segna tutte come lette
    </a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($notifications)): ?>
        <div class="text-center py-5">
            <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
            <p class="text-muted">Nessuna notifica</p>
        </div>
        <?php else: ?>
        <div class="list-group list-group-flush">
            <?php foreach ($notifications as $n):
                $isUnread = !$n['is_read'];
                $icon = 'fa-bell';
                switch ($n['type']) {
                    case 'new_ticket': $icon = 'fa-ticket-alt'; break;
                    case 'ticket_reply': $icon = 'fa-reply'; break;
                    case 'status_change': $icon = 'fa-exchange-alt'; break;
                    case 'assigned': $icon = 'fa-user-plus'; break;
                }
            ?>
            <div class="list-group-item d-flex align-items-start <?= $isUnread ? 'bg-light' : '' ?>">
                <div class="flex-shrink-0 me-3">
                    <span class="btn-icon bg-<?= $isUnread ? 'primary' : 'secondary' ?> text-white">
                        <i class="fas <?= $icon ?>"></i>
                    </span>
                </div>
                <div class="flex-grow-1">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h6 class="mb-1 <?= $isUnread ? 'fw-bold' : '' ?>">
                                <?= sanitize($n['title']) ?>
                            </h6>
                            <?php if ($n['message']): ?>
                            <p class="mb-1 text-muted"><?= sanitize($n['message']) ?></p>
                            <?php endif; ?>
                            <small class="text-muted">
                                <i class="fas fa-clock me-1"></i>
                                <?= date('d/m/Y H:i', strtotime($n['created_at'])) ?>
                                <?php if ($n['ticket_number']): ?>
                                &middot; Ticket #<?= sanitize($n['ticket_number']) ?>
                                <?php endif; ?>
                            </small>
                        </div>
                        <div class="ms-3">
                            <?php if ($n['ticket_id']): ?>
                            <a href="ticket-view.php?id=<?= $n['ticket_id'] ?>" class="btn btn-sm btn-outline-primary me-1">
                                <i class="fas fa-eye"></i>
                            </a>
                            <?php endif; ?>
                            <?php if ($isUnread): ?>
                            <a href="?mark_read=<?= $n['id'] ?>" class="btn btn-sm btn-outline-secondary me-1" title="Segna come letta">
                                <i class="fas fa-check"></i>
                            </a>
                            <?php endif; ?>
                            <a href="?delete=<?= $n['id'] ?>" class="btn btn-sm btn-outline-danger" title="Elimina"
                               data-confirm="Eliminare questa notifica?">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include BASE_PATH . '/templates/footer.php'; ?>
