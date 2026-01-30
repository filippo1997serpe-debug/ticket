<?php
/**
 * Classe Priority
 * Gestione priorità (personalizzabile)
 */

class Priority {
    private $pdo;

    public function __construct() {
        $this->pdo = getDbConnection();
    }

    public function create($data) {
        $stmt = $this->pdo->prepare("
            INSERT INTO priorities (name, description, color, icon, level, sla_hours, is_active, sort_order)
            VALUES (:name, :description, :color, :icon, :level, :sla_hours, :is_active, :sort_order)
        ");

        $result = $stmt->execute([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'color' => $data['color'] ?? '#ffc107',
            'icon' => $data['icon'] ?? 'fa-flag',
            'level' => $data['level'] ?? 1,
            'sla_hours' => $data['sla_hours'] ?? 24,
            'is_active' => $data['is_active'] ?? 1,
            'sort_order' => $data['sort_order'] ?? 0
        ]);

        return $result ? ['success' => true, 'id' => $this->pdo->lastInsertId()] : ['success' => false];
    }

    public function update($id, $data) {
        $fields = [];
        $params = ['id' => $id];

        foreach (['name', 'description', 'color', 'icon', 'level', 'sla_hours', 'is_active', 'sort_order'] as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = :$field";
                $params[$field] = $data[$field];
            }
        }

        if (empty($fields)) return ['success' => false];

        $sql = "UPDATE priorities SET " . implode(', ', $fields) . " WHERE id = :id";
        return $this->pdo->prepare($sql)->execute($params) ? ['success' => true] : ['success' => false];
    }

    public function delete($id) {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM tickets WHERE priority_id = :id");
        $stmt->execute(['id' => $id]);
        if ($stmt->fetchColumn() > 0) {
            return ['success' => false, 'error' => 'Impossibile eliminare: ci sono ticket collegati'];
        }

        return $this->pdo->prepare("DELETE FROM priorities WHERE id = :id")->execute(['id' => $id])
            ? ['success' => true] : ['success' => false];
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM priorities WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function getAll($activeOnly = false) {
        $sql = "SELECT * FROM priorities";
        if ($activeOnly) $sql .= " WHERE is_active = 1";
        $sql .= " ORDER BY sort_order, level";
        return $this->pdo->query($sql)->fetchAll();
    }
}
