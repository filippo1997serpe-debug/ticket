<?php
/**
 * Classe Status
 * Gestione stati ticket (personalizzabile)
 */

class Status {
    private $pdo;

    public function __construct() {
        $this->pdo = getDbConnection();
    }

    public function create($data) {
        $stmt = $this->pdo->prepare("
            INSERT INTO statuses (name, description, color, icon, is_default, is_closed, is_active, sort_order)
            VALUES (:name, :description, :color, :icon, :is_default, :is_closed, :is_active, :sort_order)
        ");

        // Se è default, rimuovi default dagli altri
        if (!empty($data['is_default'])) {
            $this->pdo->exec("UPDATE statuses SET is_default = 0");
        }

        $result = $stmt->execute([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'color' => $data['color'] ?? '#6c757d',
            'icon' => $data['icon'] ?? 'fa-circle',
            'is_default' => $data['is_default'] ?? 0,
            'is_closed' => $data['is_closed'] ?? 0,
            'is_active' => $data['is_active'] ?? 1,
            'sort_order' => $data['sort_order'] ?? 0
        ]);

        return $result ? ['success' => true, 'id' => $this->pdo->lastInsertId()] : ['success' => false];
    }

    public function update($id, $data) {
        $fields = [];
        $params = ['id' => $id];

        // Se è default, rimuovi default dagli altri
        if (!empty($data['is_default'])) {
            $this->pdo->exec("UPDATE statuses SET is_default = 0");
        }

        foreach (['name', 'description', 'color', 'icon', 'is_default', 'is_closed', 'is_active', 'sort_order'] as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = :$field";
                $params[$field] = $data[$field];
            }
        }

        if (empty($fields)) return ['success' => false];

        $sql = "UPDATE statuses SET " . implode(', ', $fields) . " WHERE id = :id";
        return $this->pdo->prepare($sql)->execute($params) ? ['success' => true] : ['success' => false];
    }

    public function delete($id) {
        // Verifica che non sia l'unico stato
        $count = $this->pdo->query("SELECT COUNT(*) FROM statuses")->fetchColumn();
        if ($count <= 1) {
            return ['success' => false, 'error' => 'Impossibile eliminare: deve esistere almeno uno stato'];
        }

        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM tickets WHERE status_id = :id");
        $stmt->execute(['id' => $id]);
        if ($stmt->fetchColumn() > 0) {
            return ['success' => false, 'error' => 'Impossibile eliminare: ci sono ticket collegati'];
        }

        return $this->pdo->prepare("DELETE FROM statuses WHERE id = :id")->execute(['id' => $id])
            ? ['success' => true] : ['success' => false];
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM statuses WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function getAll($activeOnly = false) {
        $sql = "SELECT * FROM statuses";
        if ($activeOnly) $sql .= " WHERE is_active = 1";
        $sql .= " ORDER BY sort_order, name";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function getDefault() {
        $stmt = $this->pdo->query("SELECT * FROM statuses WHERE is_default = 1 LIMIT 1");
        return $stmt->fetch();
    }

    public function getOpenStatuses() {
        return $this->pdo->query("SELECT * FROM statuses WHERE is_closed = 0 AND is_active = 1 ORDER BY sort_order")->fetchAll();
    }

    public function getClosedStatuses() {
        return $this->pdo->query("SELECT * FROM statuses WHERE is_closed = 1 AND is_active = 1 ORDER BY sort_order")->fetchAll();
    }
}
