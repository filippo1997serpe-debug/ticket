<?php
if (!defined('BASE_PATH')) {
    require_once __DIR__ . '/../config/config.php';
}

$siteName = getSetting('site_name', 'Help Desk');
$primaryColor = getSetting('primary_color', '#007bff');
$sidebarColor = getSetting('sidebar_color', '#343a40');

// Notifiche non lette
$unreadNotifications = 0;
if (isLoggedIn()) {
    require_once BASE_PATH . '/classes/Notification.php';
    $notification = new Notification();
    $unreadNotifications = $notification->countUnread($_SESSION['user_id']);
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' - ' : '' ?><?= sanitize($siteName) ?></title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= BASE_URL ?>assets/css/style.css" rel="stylesheet">

    <style>
        :root {
            --primary-color: <?= $primaryColor ?>;
            --sidebar-color: <?= $sidebarColor ?>;
        }
    </style>
</head>
<body>
<?php if (isLoggedIn()): ?>
    <!-- Sidebar -->
    <nav id="sidebar" class="sidebar">
        <div class="sidebar-header">
            <h3><?= sanitize($siteName) ?></h3>
        </div>

        <ul class="sidebar-menu">
            <li>
                <a href="<?= BASE_URL ?>dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>tickets.php" class="<?= basename($_SERVER['PHP_SELF']) == 'tickets.php' ? 'active' : '' ?>">
                    <i class="fas fa-ticket-alt"></i>
                    <span>I Miei Ticket</span>
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>ticket-new.php" class="<?= basename($_SERVER['PHP_SELF']) == 'ticket-new.php' ? 'active' : '' ?>">
                    <i class="fas fa-plus-circle"></i>
                    <span>Nuovo Ticket</span>
                </a>
            </li>

            <?php if (isOperator()): ?>
            <li class="menu-header">Gestione</li>
            <li>
                <a href="<?= BASE_URL ?>tickets-manage.php" class="<?= basename($_SERVER['PHP_SELF']) == 'tickets-manage.php' ? 'active' : '' ?>">
                    <i class="fas fa-tasks"></i>
                    <span>Tutti i Ticket</span>
                </a>
            </li>
            <?php endif; ?>

            <?php if (isAdmin()): ?>
            <li class="menu-header">Amministrazione</li>
            <li>
                <a href="<?= BASE_URL ?>admin/users.php" class="<?= strpos($_SERVER['PHP_SELF'], 'admin/users') !== false ? 'active' : '' ?>">
                    <i class="fas fa-users"></i>
                    <span>Utenti</span>
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>admin/departments.php" class="<?= strpos($_SERVER['PHP_SELF'], 'admin/departments') !== false ? 'active' : '' ?>">
                    <i class="fas fa-building"></i>
                    <span>Dipartimenti</span>
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>admin/categories.php" class="<?= strpos($_SERVER['PHP_SELF'], 'admin/categories') !== false ? 'active' : '' ?>">
                    <i class="fas fa-tags"></i>
                    <span>Categorie</span>
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>admin/priorities.php" class="<?= strpos($_SERVER['PHP_SELF'], 'admin/priorities') !== false ? 'active' : '' ?>">
                    <i class="fas fa-flag"></i>
                    <span>Priorità</span>
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>admin/statuses.php" class="<?= strpos($_SERVER['PHP_SELF'], 'admin/statuses') !== false ? 'active' : '' ?>">
                    <i class="fas fa-toggle-on"></i>
                    <span>Stati</span>
                </a>
            </li>
            <li>
                <a href="<?= BASE_URL ?>admin/settings.php" class="<?= strpos($_SERVER['PHP_SELF'], 'admin/settings') !== false ? 'active' : '' ?>">
                    <i class="fas fa-cog"></i>
                    <span>Impostazioni</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </nav>

    <!-- Main Content -->
    <div id="content">
        <!-- Top Navbar -->
        <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
            <div class="container-fluid">
                <button type="button" id="sidebarToggle" class="btn">
                    <i class="fas fa-bars"></i>
                </button>

                <div class="navbar-nav ms-auto">
                    <!-- Notifications -->
                    <div class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle position-relative" href="#" data-bs-toggle="dropdown">
                            <i class="fas fa-bell"></i>
                            <?php if ($unreadNotifications > 0): ?>
                            <span class="badge bg-danger position-absolute top-0 start-100 translate-middle rounded-pill">
                                <?= $unreadNotifications ?>
                            </span>
                            <?php endif; ?>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end notifications-dropdown">
                            <h6 class="dropdown-header">Notifiche</h6>
                            <div id="notifications-list">
                                <div class="dropdown-item text-center text-muted">Caricamento...</div>
                            </div>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item text-center" href="<?= BASE_URL ?>notifications.php">
                                Vedi tutte
                            </a>
                        </div>
                    </div>

                    <!-- User Menu -->
                    <div class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i>
                            <?= sanitize($_SESSION['user_name'] ?? 'Utente') ?>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end">
                            <a class="dropdown-item" href="<?= BASE_URL ?>profile.php">
                                <i class="fas fa-user me-2"></i>Profilo
                            </a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="<?= BASE_URL ?>logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Esci
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Page Content -->
        <div class="container-fluid py-4">
            <?php
            $flash = getFlash();
            if ($flash):
            ?>
            <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : $flash['type'] ?> alert-dismissible fade show">
                <?= sanitize($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
<?php else: ?>
    <div class="container">
<?php endif; ?>
