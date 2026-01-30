<?php
/**
 * Classe Notification
 * Gestione notifiche
 */

class Notification {
    private $pdo;

    public function __construct() {
        $this->pdo = getDbConnection();
    }

    /**
     * Crea notifica
     */
    public function create($userId, $type, $title, $message = null, $ticketId = null) {
        $stmt = $this->pdo->prepare("
            INSERT INTO notifications (user_id, ticket_id, type, title, message)
            VALUES (:user_id, :ticket_id, :type, :title, :message)
        ");

        return $stmt->execute([
            'user_id' => $userId,
            'ticket_id' => $ticketId,
            'type' => $type,
            'title' => $title,
            'message' => $message
        ]) ? ['success' => true, 'id' => $this->pdo->lastInsertId()] : ['success' => false];
    }

    /**
     * Segna come letta
     */
    public function markAsRead($id, $userId) {
        $stmt = $this->pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :user_id");
        return $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }

    /**
     * Segna tutte come lette
     */
    public function markAllAsRead($userId) {
        $stmt = $this->pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = :user_id");
        return $stmt->execute(['user_id' => $userId]);
    }

    /**
     * Ottieni notifiche utente
     */
    public function getByUser($userId, $unreadOnly = false, $limit = 20) {
        $sql = "
            SELECT n.*, t.ticket_number, t.subject
            FROM notifications n
            LEFT JOIN tickets t ON n.ticket_id = t.id
            WHERE n.user_id = :user_id
        ";

        if ($unreadOnly) {
            $sql .= " AND n.is_read = 0";
        }

        $sql .= " ORDER BY n.created_at DESC LIMIT $limit";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Conta notifiche non lette
     */
    public function countUnread($userId) {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0");
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchColumn();
    }

    /**
     * Elimina notifica
     */
    public function delete($id, $userId) {
        $stmt = $this->pdo->prepare("DELETE FROM notifications WHERE id = :id AND user_id = :user_id");
        return $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }

    /**
     * Elimina notifiche vecchie
     */
    public function deleteOld($days = 30) {
        $stmt = $this->pdo->prepare("DELETE FROM notifications WHERE created_at < DATE_SUB(NOW(), INTERVAL :days DAY)");
        return $stmt->execute(['days' => $days]);
    }

    /**
     * Notifica per nuovo ticket
     */
    public function notifyNewTicket($ticket, $operators = []) {
        foreach ($operators as $operator) {
            $this->create(
                $operator['id'],
                'new_ticket',
                'Nuovo Ticket #' . $ticket['ticket_number'],
                $ticket['subject'],
                $ticket['id']
            );
        }
    }

    /**
     * Notifica per risposta ticket
     */
    public function notifyReply($ticket, $userId, $excludeUserId = null) {
        if ($userId != $excludeUserId) {
            $this->create(
                $userId,
                'ticket_reply',
                'Nuova risposta al Ticket #' . $ticket['ticket_number'],
                'È stata aggiunta una risposta al tuo ticket',
                $ticket['id']
            );
        }
    }

    /**
     * Notifica per cambio stato
     */
    public function notifyStatusChange($ticket, $newStatus, $userId) {
        $this->create(
            $userId,
            'status_change',
            'Ticket #' . $ticket['ticket_number'] . ' - Stato aggiornato',
            'Nuovo stato: ' . $newStatus,
            $ticket['id']
        );
    }
}
