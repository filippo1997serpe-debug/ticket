<?php
/**
 * Classe User
 * Gestione utenti
 */

class User {
    private $pdo;

    public function __construct() {
        $this->pdo = getDbConnection();
    }

    /**
     * Login utente
     */
    public function login($username, $password) {
        $stmt = $this->pdo->prepare("
            SELECT * FROM users
            WHERE (username = :username OR email = :username) AND is_active = 1
        ");
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Aggiorna ultimo login
            $this->updateLastLogin($user['id']);
            return $user;
        }

        return false;
    }

    /**
     * Registrazione utente
     */
    public function register($data) {
        // Verifica se username o email esistono già
        if ($this->usernameExists($data['username'])) {
            return ['success' => false, 'error' => 'Username già in uso'];
        }
        if ($this->emailExists($data['email'])) {
            return ['success' => false, 'error' => 'Email già registrata'];
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO users (username, email, password, first_name, last_name, phone, role)
            VALUES (:username, :email, :password, :first_name, :last_name, :phone, 'user')
        ");

        $result = $stmt->execute([
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => password_hash($data['password'], PASSWORD_DEFAULT),
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'phone' => $data['phone'] ?? null
        ]);

        if ($result) {
            return ['success' => true, 'id' => $this->pdo->lastInsertId()];
        }

        return ['success' => false, 'error' => 'Errore durante la registrazione'];
    }

    /**
     * Crea nuovo utente (admin)
     */
    public function create($data) {
        if ($this->usernameExists($data['username'])) {
            return ['success' => false, 'error' => 'Username già in uso'];
        }
        if ($this->emailExists($data['email'])) {
            return ['success' => false, 'error' => 'Email già registrata'];
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO users (username, email, password, first_name, last_name, phone, role, department_id, is_active)
            VALUES (:username, :email, :password, :first_name, :last_name, :phone, :role, :department_id, :is_active)
        ");

        $result = $stmt->execute([
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => password_hash($data['password'], PASSWORD_DEFAULT),
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'phone' => $data['phone'] ?? null,
            'role' => $data['role'] ?? 'user',
            'department_id' => $data['department_id'] ?? null,
            'is_active' => $data['is_active'] ?? 1
        ]);

        if ($result) {
            return ['success' => true, 'id' => $this->pdo->lastInsertId()];
        }

        return ['success' => false, 'error' => 'Errore durante la creazione'];
    }

    /**
     * Aggiorna utente
     */
    public function update($id, $data) {
        $fields = [];
        $params = ['id' => $id];

        $allowedFields = ['first_name', 'last_name', 'phone', 'role', 'department_id', 'is_active', 'email_notifications'];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = :$field";
                $params[$field] = $data[$field];
            }
        }

        // Gestione email (verifica unicità)
        if (isset($data['email']) && $data['email'] !== $this->getById($id)['email']) {
            if ($this->emailExists($data['email'])) {
                return ['success' => false, 'error' => 'Email già in uso'];
            }
            $fields[] = "email = :email";
            $params['email'] = $data['email'];
        }

        // Gestione password
        if (!empty($data['password'])) {
            $fields[] = "password = :password";
            $params['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        if (empty($fields)) {
            return ['success' => false, 'error' => 'Nessun campo da aggiornare'];
        }

        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);

        if ($stmt->execute($params)) {
            return ['success' => true];
        }

        return ['success' => false, 'error' => 'Errore durante l\'aggiornamento'];
    }

    /**
     * Elimina utente
     */
    public function delete($id) {
        // Non permettere di eliminare l'ultimo admin
        $user = $this->getById($id);
        if ($user['role'] === 'admin') {
            $adminCount = $this->countByRole('admin');
            if ($adminCount <= 1) {
                return ['success' => false, 'error' => 'Impossibile eliminare l\'ultimo amministratore'];
            }
        }

        $stmt = $this->pdo->prepare("DELETE FROM users WHERE id = :id");

        if ($stmt->execute(['id' => $id])) {
            return ['success' => true];
        }

        return ['success' => false, 'error' => 'Errore durante l\'eliminazione'];
    }

    /**
     * Ottieni utente per ID
     */
    public function getById($id) {
        $stmt = $this->pdo->prepare("
            SELECT u.*, d.name as department_name
            FROM users u
            LEFT JOIN departments d ON u.department_id = d.id
            WHERE u.id = :id
        ");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Ottieni tutti gli utenti
     */
    public function getAll($filters = [], $page = 1, $perPage = 10) {
        $where = [];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = "(username LIKE :search OR email LIKE :search OR first_name LIKE :search OR last_name LIKE :search)";
            $params['search'] = '%' . $filters['search'] . '%';
        }

        if (!empty($filters['role'])) {
            $where[] = "role = :role";
            $params['role'] = $filters['role'];
        }

        if (isset($filters['is_active'])) {
            $where[] = "is_active = :is_active";
            $params['is_active'] = $filters['is_active'];
        }

        if (!empty($filters['department_id'])) {
            $where[] = "department_id = :department_id";
            $params['department_id'] = $filters['department_id'];
        }

        $whereClause = !empty($where) ? "WHERE " . implode(' AND ', $where) : '';

        // Count totale
        $countSql = "SELECT COUNT(*) FROM users $whereClause";
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = $countStmt->fetchColumn();

        // Query paginata
        $offset = ($page - 1) * $perPage;
        $sql = "
            SELECT u.*, d.name as department_name
            FROM users u
            LEFT JOIN departments d ON u.department_id = d.id
            $whereClause
            ORDER BY u.created_at DESC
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
     * Ottieni operatori
     */
    public function getOperators($departmentId = null) {
        $sql = "SELECT * FROM users WHERE role IN ('admin', 'operator') AND is_active = 1";
        $params = [];

        if ($departmentId) {
            $sql .= " AND (department_id = :department_id OR department_id IS NULL)";
            $params['department_id'] = $departmentId;
        }

        $sql .= " ORDER BY first_name, last_name";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Conta utenti per ruolo
     */
    public function countByRole($role) {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM users WHERE role = :role");
        $stmt->execute(['role' => $role]);
        return $stmt->fetchColumn();
    }

    /**
     * Verifica esistenza username
     */
    public function usernameExists($username, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM users WHERE username = :username";
        $params = ['username' => $username];

        if ($excludeId) {
            $sql .= " AND id != :id";
            $params['id'] = $excludeId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Verifica esistenza email
     */
    public function emailExists($email, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM users WHERE email = :email";
        $params = ['email' => $email];

        if ($excludeId) {
            $sql .= " AND id != :id";
            $params['id'] = $excludeId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Aggiorna ultimo login
     */
    private function updateLastLogin($id) {
        $stmt = $this->pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = :id");
        $stmt->execute(['id' => $id]);
    }

    /**
     * Ottieni nome completo
     */
    public function getFullName($user) {
        return $user['first_name'] . ' ' . $user['last_name'];
    }
}
