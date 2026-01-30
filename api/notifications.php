<?php
/**
 * Help Desk Aziendale - API Notifiche
 */

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/classes/Notification.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Non autorizzato']);
    exit;
}

$notificationModel = new Notification();
$notifications = $notificationModel->getByUser($_SESSION['user_id'], false, 10);

// Formatta per output
$output = [];
foreach ($notifications as $n) {
    $timeAgo = timeAgo($n['created_at']);
    $url = $n['ticket_id'] ? 'ticket-view.php?id=' . $n['ticket_id'] : '#';

    $output[] = [
        'id' => $n['id'],
        'type' => $n['type'],
        'title' => $n['title'],
        'message' => $n['message'],
        'is_read' => $n['is_read'],
        'ticket_number' => $n['ticket_number'],
        'time_ago' => $timeAgo,
        'url' => $url
    ];
}

echo json_encode($output);

/**
 * Helper: calcola tempo trascorso
 */
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;

    if ($diff < 60) {
        return 'Adesso';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' min fa';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' or' . ($hours > 1 ? 'e' : 'a') . ' fa';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' giorn' . ($days > 1 ? 'i' : 'o') . ' fa';
    } else {
        return date('d/m/Y', $time);
    }
}
