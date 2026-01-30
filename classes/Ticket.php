<?php
/**
 * Classe Ticket
 * Gestione ticket
 */

class Ticket {
    private $pdo;

    public function __construct() {
        $this->pdo = getDbConnection();
    }

    /**
     * Genera numero ticket unico
     */
    private function generateTicketNumber() {
        $prefix = date('Ymd');
        $stmt = $this->pdo->query("SELECT MAX(CAST(SUBSTRING(ticket_number, 9) AS UNSIGNED)) as max_num FROM tickets WHERE ticket_number LIKE '$prefix%'");
        $result = $stmt->fetch();
        $nextNum = ($result['max_num'] ?? 0) + 1;
        return $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Crea nuovo ticket
     */
    public function create($data) {
        $ticketNumber = $this->generateTicketNumber();

        // Calcola data scadenza basata su SLA
        $dueDate = null;
        if (!empty($data['priority_id'])) {
            $stmt = $this->pdo->prepare("SELECT sla_hours FROM priorities WHERE id = :id");
            $stmt->execute(['id' => $data['priority_id']]);
            $priority = $stmt->fetch();
            if ($priority) {
                $dueDate = date('Y-m-d H:i:s', strtotime("+{$priority['sla_hours']} hours"));
            }
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO tickets (ticket_number, user_id, department_id, category_id, priority_id, status_id, subject, description, due_date)
            VALUES (:ticket_number, :user_id, :department_id, :category_id, :priority_id, :status_id, :subject, :description, :due_date)
        ");

        $defaultStatus = getSetting('default_status', 1);
        $defaultPriority = getSetting('default_priority', 2);

        $result = $stmt->execute([
            'ticket_number' => $ticketNumber,
            'user_id' => $data['user_id'],
            'department_id' => $data['department_id'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'priority_id' => $data['priority_id'] ?? $defaultPriority,
            'status_id' => $data['status_id'] ?? $defaultStatus,
            'subject' => $data['subject'],
            'description' => $data['description'],
            'due_date' => $dueDate
        ]);

        if ($result) {
            $ticketId = $this->pdo->lastInsertId();

            // Log creazione
            $this->logHistory($ticketId, $data['user_id'], 'created', null, 'Ticket creato');

            // Auto-assegnazione se abilitata
            if (getSetting('auto_assign', 0)) {
                $this->autoAssign($ticketId, $data['department_id'] ?? null);
            }

            return ['success' => true, 'id' => $ticketId, 'ticket_number' => $ticketNumber];
        }

        return ['success' => false, 'error' => 'Errore durante la creazione del ticket'];
    }

    /**
     * Aggiorna ticket
     */
    public function update($id, $data, $userId) {
        $ticket = $this->getById($id);
        if (!$ticket) {
            return ['success' => false, 'error' => 'Ticket non trovato'];
        }

        $fields = [];
        $params = ['id' => $id];

        $allowedFields = ['department_id', 'category_id', 'priority_id', 'status_id', 'subject', 'description', 'assigned_to', 'due_date'];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = :$field";
                $params[$field] = $data[$field];

                // Log cambio stato
                if ($field === 'status_id' && $data[$field] != $ticket['status_id']) {
                    $this->logHistory($id, $userId, 'status_changed', $ticket['status_id'], $data[$field]);

                    // Se lo stato è chiuso, imposta closed_at
                    $statusStmt = $this->pdo->prepare("SELECT is_closed FROM statuses WHERE id = :id");
                    $statusStmt->execute(['id' => $data[$field]]);
                    $status = $statusStmt->fetch();
                    if ($status && $status['is_closed']) {
                        $fields[] = "closed_at = NOW()";
                    }
                }

                // Log cambio assegnazione
                if ($field === 'assigned_to' && $data[$field] != $ticket['assigned_to']) {
                    $this->logHistory($id, $userId, 'assigned', $ticket['assigned_to'], $data[$field]);
                }

                // Log cambio priorità
                if ($field === 'priority_id' && $data[$field] != $ticket['priority_id']) {
                    $this->logHistory($id, $userId, 'priority_changed', $ticket['priority_id'], $data[$field]);
                }
            }
        }

        if (empty($fields)) {
            return ['success' => false, 'error' => 'Nessun campo da aggiornare'];
        }

        $sql = "UPDATE tickets SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);

        if ($stmt->execute($params)) {
            return ['success' => true];
        }

        return ['success' => false, 'error' => 'Errore durante l\'aggiornamento'];
    }

    /**
     * Elimina ticket
     */
    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM tickets WHERE id = :id");

        if ($stmt->execute(['id' => $id])) {
            return ['success' => true];
        }

        return ['success' => false, 'error' => 'Errore durante l\'eliminazione'];
    }

    /**
     * Ottieni ticket per ID
     */
    public function getById($id) {
        $stmt = $this->pdo->prepare("
            SELECT t.*,
                   u.first_name as user_first_name, u.last_name as user_last_name, u.email as user_email,
                   a.first_name as assigned_first_name, a.last_name as assigned_last_name,
                   d.name as department_name, d.color as department_color,
                   c.name as category_name, c.color as category_color,
                   p.name as priority_name, p.color as priority_color, p.icon as priority_icon,
                   s.name as status_name, s.color as status_color, s.icon as status_icon, s.is_closed
            FROM tickets t
            LEFT JOIN users u ON t.user_id = u.id
            LEFT JOIN users a ON t.assigned_to = a.id
            LEFT JOIN departments d ON t.department_id = d.id
            LEFT JOIN categories c ON t.category_id = c.id
            LEFT JOIN priorities p ON t.priority_id = p.id
            LEFT JOIN statuses s ON t.status_id = s.id
            WHERE t.id = :id
        ");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Ottieni ticket per numero
     */
    public function getByNumber($ticketNumber) {
        $stmt = $this->pdo->prepare("
            SELECT t.*,
                   u.first_name as user_first_name, u.last_name as user_last_name, u.email as user_email,
                   a.first_name as assigned_first_name, a.last_name as assigned_last_name,
                   d.name as department_name, d.color as department_color,
                   c.name as category_name, c.color as category_color,
                   p.name as priority_name, p.color as priority_color, p.icon as priority_icon,
                   s.name as status_name, s.color as status_color, s.icon as status_icon, s.is_closed
            FROM tickets t
            LEFT JOIN users u ON t.user_id = u.id
            LEFT JOIN users a ON t.assigned_to = a.id
            LEFT JOIN departments d ON t.department_id = d.id
            LEFT JOIN categories c ON t.category_id = c.id
            LEFT JOIN priorities p ON t.priority_id = p.id
            LEFT JOIN statuses s ON t.status_id = s.id
            WHERE t.ticket_number = :ticket_number
        ");
        $stmt->execute(['ticket_number' => $ticketNumber]);
        return $stmt->fetch();
    }

    /**
     * Ottieni tutti i ticket con filtri e paginazione
     */
    public function getAll($filters = [], $page = 1, $perPage = 10) {
        $where = [];
        $params = [];

        // Filtro per utente (non operatori vedono solo i propri)
        if (!empty($filters['user_id']) && empty($filters['show_all'])) {
            $where[] = "t.user_id = :user_id";
            $params['user_id'] = $filters['user_id'];
        }

        // Filtro per operatore assegnato
        if (!empty($filters['assigned_to'])) {
            $where[] = "t.assigned_to = :assigned_to";
            $params['assigned_to'] = $filters['assigned_to'];
        }

        // Filtro per stato
        if (!empty($filters['status_id'])) {
            $where[] = "t.status_id = :status_id";
            $params['status_id'] = $filters['status_id'];
        }

        // Filtro per priorità
        if (!empty($filters['priority_id'])) {
            $where[] = "t.priority_id = :priority_id";
            $params['priority_id'] = $filters['priority_id'];
        }

        // Filtro per dipartimento
        if (!empty($filters['department_id'])) {
            $where[] = "t.department_id = :department_id";
            $params['department_id'] = $filters['department_id'];
        }

        // Filtro per categoria
        if (!empty($filters['category_id'])) {
            $where[] = "t.category_id = :category_id";
            $params['category_id'] = $filters['category_id'];
        }

        // Ricerca testuale
        if (!empty($filters['search'])) {
            $where[] = "(t.ticket_number LIKE :search OR t.subject LIKE :search OR t.description LIKE :search)";
            $params['search'] = '%' . $filters['search'] . '%';
        }

        // Filtro per data
        if (!empty($filters['date_from'])) {
            $where[] = "t.created_at >= :date_from";
            $params['date_from'] = $filters['date_from'] . ' 00:00:00';
        }

        if (!empty($filters['date_to'])) {
            $where[] = "t.created_at <= :date_to";
            $params['date_to'] = $filters['date_to'] . ' 23:59:59';
        }

        // Filtro ticket aperti/chiusi
        if (isset($filters['is_open'])) {
            if ($filters['is_open']) {
                $where[] = "s.is_closed = 0";
            } else {
                $where[] = "s.is_closed = 1";
            }
        }

        $whereClause = !empty($where) ? "WHERE " . implode(' AND ', $where) : '';

        // Count totale
        $countSql = "
            SELECT COUNT(*)
            FROM tickets t
            LEFT JOIN statuses s ON t.status_id = s.id
            $whereClause
        ";
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = $countStmt->fetchColumn();

        // Ordinamento
        $orderBy = "t.created_at DESC";
        if (!empty($filters['order_by'])) {
            $allowedOrders = ['created_at', 'updated_at', 'priority_id', 'status_id', 'due_date'];
            if (in_array($filters['order_by'], $allowedOrders)) {
                $direction = (!empty($filters['order_dir']) && strtoupper($filters['order_dir']) === 'ASC') ? 'ASC' : 'DESC';
                $orderBy = "t.{$filters['order_by']} $direction";
            }
        }

        // Query paginata
        $offset = ($page - 1) * $perPage;
        $sql = "
            SELECT t.*,
                   u.first_name as user_first_name, u.last_name as user_last_name,
                   a.first_name as assigned_first_name, a.last_name as assigned_last_name,
                   d.name as department_name, d.color as department_color,
                   c.name as category_name, c.color as category_color,
                   p.name as priority_name, p.color as priority_color, p.icon as priority_icon,
                   s.name as status_name, s.color as status_color, s.icon as status_icon, s.is_closed
            FROM tickets t
            LEFT JOIN users u ON t.user_id = u.id
            LEFT JOIN users a ON t.assigned_to = a.id
            LEFT JOIN departments d ON t.department_id = d.id
            LEFT JOIN categories c ON t.category_id = c.id
            LEFT JOIN priorities p ON t.priority_id = p.id
            LEFT JOIN statuses s ON t.status_id = s.id
            $whereClause
            ORDER BY $orderBy
            LIMIT $perPage OFFSET $offset
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return [
            'data' => $stmt->fetchAll(),
            'total' => $total,
            'pages' => ceil($total / $perPage),
            'current_page' => $page
        ];
    }

    /**
     * Aggiungi risposta al ticket
     */
    public function addReply($ticketId, $userId, $message, $isInternal = false) {
        $stmt = $this->pdo->prepare("
            INSERT INTO ticket_replies (ticket_id, user_id, message, is_internal)
            VALUES (:ticket_id, :user_id, :message, :is_internal)
        ");

        $result = $stmt->execute([
            'ticket_id' => $ticketId,
            'user_id' => $userId,
            'message' => $message,
            'is_internal' => $isInternal ? 1 : 0
        ]);

        if ($result) {
            $replyId = $this->pdo->lastInsertId();

            // Aggiorna timestamp ticket
            $this->pdo->prepare("UPDATE tickets SET updated_at = NOW() WHERE id = :id")->execute(['id' => $ticketId]);

            // Log risposta
            $this->logHistory($ticketId, $userId, $isInternal ? 'internal_note' : 'replied', null, 'Risposta aggiunta');

            return ['success' => true, 'id' => $replyId];
        }

        return ['success' => false, 'error' => 'Errore durante l\'aggiunta della risposta'];
    }

    /**
     * Ottieni risposte ticket
     */
    public function getReplies($ticketId, $includeInternal = false) {
        $sql = "
            SELECT r.*, u.first_name, u.last_name, u.role, u.avatar
            FROM ticket_replies r
            LEFT JOIN users u ON r.user_id = u.id
            WHERE r.ticket_id = :ticket_id
        ";

        if (!$includeInternal) {
            $sql .= " AND r.is_internal = 0";
        }

        $sql .= " ORDER BY r.created_at ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['ticket_id' => $ticketId]);
        return $stmt->fetchAll();
    }

    /**
     * Ottieni storico ticket
     */
    public function getHistory($ticketId) {
        $stmt = $this->pdo->prepare("
            SELECT h.*, u.first_name, u.last_name
            FROM ticket_history h
            LEFT JOIN users u ON h.user_id = u.id
            WHERE h.ticket_id = :ticket_id
            ORDER BY h.created_at DESC
        ");
        $stmt->execute(['ticket_id' => $ticketId]);
        return $stmt->fetchAll();
    }

    /**
     * Log storico ticket
     */
    private function logHistory($ticketId, $userId, $action, $oldValue = null, $newValue = null) {
        $stmt = $this->pdo->prepare("
            INSERT INTO ticket_history (ticket_id, user_id, action, old_value, new_value)
            VALUES (:ticket_id, :user_id, :action, :old_value, :new_value)
        ");
        $stmt->execute([
            'ticket_id' => $ticketId,
            'user_id' => $userId,
            'action' => $action,
            'old_value' => $oldValue,
            'new_value' => $newValue
        ]);
    }

    /**
     * Auto-assegnazione ticket
     */
    private function autoAssign($ticketId, $departmentId) {
        // Trova l'operatore con meno ticket aperti nel dipartimento
        $sql = "
            SELECT u.id, COUNT(t.id) as ticket_count
            FROM users u
            LEFT JOIN tickets t ON u.id = t.assigned_to AND t.status_id IN (SELECT id FROM statuses WHERE is_closed = 0)
            WHERE u.role IN ('admin', 'operator') AND u.is_active = 1
        ";

        if ($departmentId) {
            $sql .= " AND (u.department_id = :department_id OR u.department_id IS NULL)";
        }

        $sql .= " GROUP BY u.id ORDER BY ticket_count ASC LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        if ($departmentId) {
            $stmt->execute(['department_id' => $departmentId]);
        } else {
            $stmt->execute();
        }

        $operator = $stmt->fetch();
        if ($operator) {
            $this->pdo->prepare("UPDATE tickets SET assigned_to = :assigned_to WHERE id = :id")
                ->execute(['assigned_to' => $operator['id'], 'id' => $ticketId]);
        }
    }

    /**
     * Statistiche ticket
     */
    public function getStats($filters = []) {
        $where = [];
        $params = [];

        if (!empty($filters['user_id'])) {
            $where[] = "t.user_id = :user_id";
            $params['user_id'] = $filters['user_id'];
        }

        if (!empty($filters['assigned_to'])) {
            $where[] = "t.assigned_to = :assigned_to";
            $params['assigned_to'] = $filters['assigned_to'];
        }

        if (!empty($filters['department_id'])) {
            $where[] = "t.department_id = :department_id";
            $params['department_id'] = $filters['department_id'];
        }

        $whereClause = !empty($where) ? "WHERE " . implode(' AND ', $where) : '';

        // Totali
        $stmt = $this->pdo->prepare("
            SELECT
                COUNT(*) as total,
                SUM(CASE WHEN s.is_closed = 0 THEN 1 ELSE 0 END) as open,
                SUM(CASE WHEN s.is_closed = 1 THEN 1 ELSE 0 END) as closed,
                SUM(CASE WHEN t.due_date < NOW() AND s.is_closed = 0 THEN 1 ELSE 0 END) as overdue
            FROM tickets t
            LEFT JOIN statuses s ON t.status_id = s.id
            $whereClause
        ");
        $stmt->execute($params);
        $totals = $stmt->fetch();

        // Per stato
        $stmt = $this->pdo->prepare("
            SELECT s.name, s.color, COUNT(t.id) as count
            FROM statuses s
            LEFT JOIN tickets t ON s.id = t.status_id " . (!empty($where) ? "AND " . implode(' AND ', $where) : '') . "
            WHERE s.is_active = 1
            GROUP BY s.id
            ORDER BY s.sort_order
        ");
        $stmt->execute($params);
        $byStatus = $stmt->fetchAll();

        // Per priorità
        $stmt = $this->pdo->prepare("
            SELECT p.name, p.color, COUNT(t.id) as count
            FROM priorities p
            LEFT JOIN tickets t ON p.id = t.priority_id " . (!empty($where) ? "AND " . implode(' AND ', $where) : '') . "
            WHERE p.is_active = 1
            GROUP BY p.id
            ORDER BY p.sort_order
        ");
        $stmt->execute($params);
        $byPriority = $stmt->fetchAll();

        // Per dipartimento
        $stmt = $this->pdo->prepare("
            SELECT d.name, d.color, COUNT(t.id) as count
            FROM departments d
            LEFT JOIN tickets t ON d.id = t.department_id " . (!empty($where) ? "AND " . implode(' AND ', $where) : '') . "
            WHERE d.is_active = 1
            GROUP BY d.id
            ORDER BY d.sort_order
        ");
        $stmt->execute($params);
        $byDepartment = $stmt->fetchAll();

        // Trend ultimi 30 giorni
        $stmt = $this->pdo->prepare("
            SELECT DATE(t.created_at) as date, COUNT(*) as count
            FROM tickets t
            $whereClause
            " . (!empty($where) ? "AND" : "WHERE") . " t.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY DATE(t.created_at)
            ORDER BY date
        ");
        $stmt->execute($params);
        $trend = $stmt->fetchAll();

        return [
            'totals' => $totals,
            'by_status' => $byStatus,
            'by_priority' => $byPriority,
            'by_department' => $byDepartment,
            'trend' => $trend
        ];
    }

    /**
     * Ticket recenti
     */
    public function getRecent($limit = 5, $userId = null) {
        $sql = "
            SELECT t.*, s.name as status_name, s.color as status_color, p.name as priority_name, p.color as priority_color
            FROM tickets t
            LEFT JOIN statuses s ON t.status_id = s.id
            LEFT JOIN priorities p ON t.priority_id = p.id
        ";

        $params = [];
        if ($userId) {
            $sql .= " WHERE t.user_id = :user_id";
            $params['user_id'] = $userId;
        }

        $sql .= " ORDER BY t.created_at DESC LIMIT $limit";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
