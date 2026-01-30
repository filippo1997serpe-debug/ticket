<?php
/**
 * Help Desk Aziendale - Aggiorna Ticket (POST handler)
 */

require_once __DIR__ . '/config/config.php';
require_once BASE_PATH . '/classes/Ticket.php';
require_once BASE_PATH . '/classes/Status.php';
require_once BASE_PATH . '/classes/Notification.php';

requireOperator();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('tickets.php');
}

$ticketId = intval($_POST['ticket_id'] ?? 0);
if (!$ticketId) {
    setFlash('error', 'Ticket non valido');
    redirect('tickets.php');
}

$ticketModel = new Ticket();
$ticket = $ticketModel->getById($ticketId);

if (!$ticket) {
    setFlash('error', 'Ticket non trovato');
    redirect('tickets.php');
}

// Prepara dati aggiornamento
$updateData = [];

if (isset($_POST['status_id']) && $_POST['status_id'] != $ticket['status_id']) {
    $updateData['status_id'] = intval($_POST['status_id']);
}

if (isset($_POST['priority_id']) && $_POST['priority_id'] != $ticket['priority_id']) {
    $updateData['priority_id'] = intval($_POST['priority_id']);
}

if (isset($_POST['assigned_to'])) {
    $newAssigned = $_POST['assigned_to'] === '' ? null : intval($_POST['assigned_to']);
    if ($newAssigned !== $ticket['assigned_to']) {
        $updateData['assigned_to'] = $newAssigned;
    }
}

if (empty($updateData)) {
    setFlash('info', 'Nessuna modifica effettuata');
    redirect('ticket-view.php?id=' . $ticketId);
}

$result = $ticketModel->update($ticketId, $updateData, $_SESSION['user_id']);

if ($result['success']) {
    // Notifiche
    $notification = new Notification();

    // Notifica cambio stato
    if (isset($updateData['status_id'])) {
        $statusModel = new Status();
        $newStatus = $statusModel->getById($updateData['status_id']);
        $notification->notifyStatusChange($ticket, $newStatus['name'], $ticket['user_id']);
    }

    setFlash('success', 'Ticket aggiornato con successo');
} else {
    setFlash('error', $result['error'] ?? 'Errore durante l\'aggiornamento');
}

redirect('ticket-view.php?id=' . $ticketId);
