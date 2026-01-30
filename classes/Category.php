<?php
/**
 * Classe Category
 * Gestione categorie (personalizzabile)
 */

class Category {
    private $pdo;

    public function __construct() {
        $this->pdo = getDbConnection();
    }

    public function create($data) {
        $stmt = $this->pdo->prepare("
            INSERT INTO categories (department_id, name, description, color, icon, is_active, sort_order)
            VALUES (:department_id, :name, :description, :color, :icon, :is_active, :sort_order)
        ");

        $result = $stmt->execute([
            'department_id' => $data['department_id'] ?? null,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'color' => $data['color'] ?? '#28a745',
            'icon' => $data['icon'] ?? 'fa-tag',
            'is_active' => $data['is_active'] ?? 1,
            'sort_order' => $data['sort_order'] ?? 0
        ]);

        return $result ? ['success' => true, 'id' => $this->pdo->lastInsertId()] : ['success' => false];
    }

    public function update($id, $data) {
        $fields = [];
        $params = ['id' => $id];

        foreach (['department_id', 'name', 'description', 'color', 'icon', 'is_active', 'sort_order'] as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = :$field";
                $params[$field] = $data[$field];
            }
        }

        if (empty($fields)) return ['success' => false];

        $sql = "UPDATE categories SET " . implode(', ', $fields) . " WHERE id = :id";
        return $this->pdo->prepare($sql)->execute($params) ? ['success' => true] : ['success' => false];
    }

    public function delete($id) {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM tickets WHERE category_id = :id");
        $stmt->execute(['id' => $id]);
        if ($stmt->fetchColumn() > 0) {
            return ['success' => false, 'error' => 'Impossibile eliminare: ci sono ticket collegati'];
        }

        return $this->pdo->prepare("DELETE FROM categories WHERE id = :id")->execute(['id' => $id])
            ? ['success' => true] : ['success' => false];
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("
            SELECT c.*, d.name as department_name
            FROM categories c
            LEFT JOIN departments d ON c.department_id = d.id
            WHERE c.id = :id
        ");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function getAll($activeOnly = false, $departmentId = null) {
        $where = [];
        $params = [];

        if ($activeOnly) {
            $where[] = "c.is_active = 1";
        }

        if ($departmentId) {
            $where[] = "c.department_id = :department_id";
            $params['department_id'] = $departmentId;
        }

        $whereClause = !empty($where) ? "WHERE " . implode(' AND ', $where) : '';

        $stmt = $this->pdo->prepare("
            SELECT c.*, d.name as department_name
            FROM categories c
            LEFT JOIN departments d ON c.department_id = d.id
            $whereClause
            ORDER BY c.sort_order, c.name
        ");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getByDepartment($departmentId) {
        return $this->getAll(true, $departmentId);
    }
}
