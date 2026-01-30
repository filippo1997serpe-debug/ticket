<?php
/**
 * Classe Department
 * Gestione dipartimenti (personalizzabile)
 */

class Department {
    private $pdo;

    public function __construct() {
        $this->pdo = getDbConnection();
    }

    public function create($data) {
        $stmt = $this->pdo->prepare("
            INSERT INTO departments (name, description, email, color, icon, is_active, sort_order)
            VALUES (:name, :description, :email, :color, :icon, :is_active, :sort_order)
        ");

        $result = $stmt->execute([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'email' => $data['email'] ?? null,
            'color' => $data['color'] ?? '#007bff',
            'icon' => $data['icon'] ?? 'fa-building',
            'is_active' => $data['is_active'] ?? 1,
            'sort_order' => $data['sort_order'] ?? 0
        ]);

        return $result ? ['success' => true, 'id' => $this->pdo->lastInsertId()] : ['success' => false];
    }

    public function update($id, $data) {
        $fields = [];
        $params = ['id' => $id];

        foreach (['name', 'description', 'email', 'color', 'icon', 'is_active', 'sort_order'] as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = :$field";
                $params[$field] = $data[$field];
            }
        }

        if (empty($fields)) return ['success' => false];

        $sql = "UPDATE departments SET " . implode(', ', $fields) . " WHERE id = :id";
        return $this->pdo->prepare($sql)->execute($params) ? ['success' => true] : ['success' => false];
    }

    public function delete($id) {
        // Verifica se ci sono ticket collegati
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM tickets WHERE department_id = :id");
        $stmt->execute(['id' => $id]);
        if ($stmt->fetchColumn() > 0) {
            return ['success' => false, 'error' => 'Impossibile eliminare: ci sono ticket collegati'];
        }

        return $this->pdo->prepare("DELETE FROM departments WHERE id = :id")->execute(['id' => $id])
            ? ['success' => true] : ['success' => false];
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM departments WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function getAll($activeOnly = false) {
        $sql = "SELECT * FROM departments";
        if ($activeOnly) $sql .= " WHERE is_active = 1";
        $sql .= " ORDER BY sort_order, name";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function getWithStats() {
        return $this->pdo->query("
            SELECT d.*,
                   COUNT(t.id) as ticket_count,
                   SUM(CASE WHEN s.is_closed = 0 THEN 1 ELSE 0 END) as open_tickets
            FROM departments d
            LEFT JOIN tickets t ON d.id = t.department_id
            LEFT JOIN statuses s ON t.status_id = s.id
            GROUP BY d.id
            ORDER BY d.sort_order, d.name
        ")->fetchAll();
    }
}
