<?php
/**
 * Configurazione Generale
 * Help Desk Aziendale
 */

// Avvio sessione
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Percorsi
define('BASE_PATH', dirname(__DIR__));
define('BASE_URL', '/');

// Timezone
date_default_timezone_set('Europe/Rome');

// Impostazioni error reporting (disabilitare in produzione)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include database
require_once BASE_PATH . '/config/database.php';

// Carica impostazioni dal database
function loadSettings() {
    static $settings = null;

    if ($settings === null) {
        $settings = [];
        try {
            $pdo = getDbConnection();
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
            while ($row = $stmt->fetch()) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Exception $e) {
            // Impostazioni di default se non esiste la tabella
            $settings = [
                'site_name' => 'Help Desk Aziendale',
                'site_email' => 'support@example.com',
                'tickets_per_page' => '10',
                'allow_registration' => '1',
                'default_priority' => '2',
                'default_status' => '1',
                'email_notifications' => '1',
                'primary_color' => '#007bff',
                'secondary_color' => '#6c757d'
            ];
        }
    }

    return $settings;
}

// Funzione helper per ottenere un'impostazione
function getSetting($key, $default = '') {
    $settings = loadSettings();
    return isset($settings[$key]) ? $settings[$key] : $default;
}

// Funzioni helper di sicurezza
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function generateToken() {
    return bin2hex(random_bytes(32));
}

function verifyToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Funzione per redirect
function redirect($url) {
    header("Location: " . BASE_URL . $url);
    exit;
}

// Funzione per messaggi flash
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Verifica se l'utente è loggato
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Verifica se l'utente è admin
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Verifica se l'utente è operatore
function isOperator() {
    return isset($_SESSION['user_role']) && in_array($_SESSION['user_role'], ['admin', 'operator']);
}

// Require login
function requireLogin() {
    if (!isLoggedIn()) {
        setFlash('error', 'Devi effettuare il login per accedere a questa pagina.');
        redirect('login.php');
    }
}

// Require admin
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        setFlash('error', 'Non hai i permessi per accedere a questa pagina.');
        redirect('dashboard.php');
    }
}

// Require operator
function requireOperator() {
    requireLogin();
    if (!isOperator()) {
        setFlash('error', 'Non hai i permessi per accedere a questa pagina.');
        redirect('dashboard.php');
    }
}
