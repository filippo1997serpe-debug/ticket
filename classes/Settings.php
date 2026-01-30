<?php
/**
 * Classe Settings
 * Gestione impostazioni (personalizzabile)
 */

class Settings {
    private $pdo;

    public function __construct() {
        $this->pdo = getDbConnection();
    }

    /**
     * Ottieni tutte le impostazioni
     */
    public function getAll() {
        return $this->pdo->query("SELECT * FROM settings ORDER BY setting_group, sort_order")->fetchAll();
    }

    /**
     * Ottieni impostazioni per gruppo
     */
    public function getByGroup($group) {
        $stmt = $this->pdo->prepare("SELECT * FROM settings WHERE setting_group = :group ORDER BY sort_order");
        $stmt->execute(['group' => $group]);
        return $stmt->fetchAll();
    }

    /**
     * Ottieni una singola impostazione
     */
    public function get($key, $default = null) {
        $stmt = $this->pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = :key");
        $stmt->execute(['key' => $key]);
        $result = $stmt->fetch();
        return $result ? $result['setting_value'] : $default;
    }

    /**
     * Imposta un valore
     */
    public function set($key, $value) {
        $stmt = $this->pdo->prepare("UPDATE settings SET setting_value = :value WHERE setting_key = :key");
        return $stmt->execute(['key' => $key, 'value' => $value]);
    }

    /**
     * Aggiorna multiple impostazioni
     */
    public function updateBulk($settings) {
        $this->pdo->beginTransaction();
        try {
            foreach ($settings as $key => $value) {
                $this->set($key, $value);
            }
            $this->pdo->commit();
            return ['success' => true];
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Crea nuova impostazione
     */
    public function create($data) {
        $stmt = $this->pdo->prepare("
            INSERT INTO settings (setting_key, setting_value, setting_type, setting_group, setting_label, setting_description, sort_order)
            VALUES (:setting_key, :setting_value, :setting_type, :setting_group, :setting_label, :setting_description, :sort_order)
        ");

        return $stmt->execute([
            'setting_key' => $data['setting_key'],
            'setting_value' => $data['setting_value'] ?? '',
            'setting_type' => $data['setting_type'] ?? 'text',
            'setting_group' => $data['setting_group'] ?? 'general',
            'setting_label' => $data['setting_label'] ?? $data['setting_key'],
            'setting_description' => $data['setting_description'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0
        ]) ? ['success' => true, 'id' => $this->pdo->lastInsertId()] : ['success' => false];
    }

    /**
     * Elimina impostazione
     */
    public function delete($key) {
        $stmt = $this->pdo->prepare("DELETE FROM settings WHERE setting_key = :key");
        return $stmt->execute(['key' => $key]) ? ['success' => true] : ['success' => false];
    }

    /**
     * Ottieni gruppi disponibili
     */
    public function getGroups() {
        return $this->pdo->query("SELECT DISTINCT setting_group FROM settings ORDER BY setting_group")->fetchAll(PDO::FETCH_COLUMN);
    }
}
