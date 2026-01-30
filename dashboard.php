<?php
/**
 * Help Desk Aziendale - Dashboard
 */

require_once __DIR__ . '/config/config.php';
require_once BASE_PATH . '/classes/Ticket.php';
require_once BASE_PATH . '/classes/User.php';

requireLogin();

$pageTitle = 'Dashboard';

$ticket = new Ticket();

// Filtri basati sul ruolo
$filters = [];
if (!isOperator()) {
    $filters['user_id'] = $_SESSION['user_id'];
} elseif (!isAdmin()) {
    $filters['assigned_to'] = $_SESSION['user_id'];
}

// Statistiche
$stats = $ticket->getStats($filters);

// Ticket recenti
$recentTickets = $ticket->getRecent(5, isOperator() ? null : $_SESSION['user_id']);

// Per operatori: ticket assegnati a loro
$myAssignedTickets = [];
if (isOperator()) {
    $result = $ticket->getAll(['assigned_to' => $_SESSION['user_id'], 'is_open' => true, 'show_all' => true], 1, 5);
    $myAssignedTickets = $result['data'];
}

include BASE_PATH . '/templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Dashboard</h1>
    <a href="ticket-new.php" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Nuovo Ticket
    </a>
</div>

<!-- Stats Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="stats-card primary">
            <div class="icon"><i class="fas fa-ticket-alt"></i></div>
            <div class="number"><?= $stats['totals']['total'] ?></div>
            <div class="label">Ticket Totali</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stats-card warning">
            <div class="icon"><i class="fas fa-clock"></i></div>
            <div class="number"><?= $stats['totals']['open'] ?></div>
            <div class="label">Ticket Aperti</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stats-card success">
            <div class="icon"><i class="fas fa-check-circle"></i></div>
            <div class="number"><?= $stats['totals']['closed'] ?></div>
            <div class="label">Ticket Chiusi</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stats-card danger">
            <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
            <div class="number"><?= $stats['totals']['overdue'] ?></div>
            <div class="label">In Ritardo</div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Chart: Ticket per Stato -->
    <div class="col-lg-6 mb-4">
        <div class="card h-100">
            <div class="card-header">
                <i class="fas fa-chart-pie me-2"></i>Ticket per Stato
            </div>
            <div class="card-body">
                <canvas id="statusChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Chart: Ticket per Priorità -->
    <div class="col-lg-6 mb-4">
        <div class="card h-100">
            <div class="card-header">
                <i class="fas fa-chart-bar me-2"></i>Ticket per Priorità
            </div>
            <div class="card-body">
                <canvas id="priorityChart"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Ticket Recenti -->
    <div class="col-lg-<?= isOperator() ? '6' : '12' ?> mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-list me-2"></i>Ticket Recenti</span>
                <a href="tickets.php" class="btn btn-sm btn-outline-primary">Vedi tutti</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentTickets)): ?>
                <p class="text-muted text-center py-4 mb-0">Nessun ticket</p>
                <?php else: ?>
                <div class="ticket-list">
                    <?php foreach ($recentTickets as $t): ?>
                    <div class="ticket-item d-flex justify-content-between align-items-center">
                        <div>
                            <a href="ticket-view.php?id=<?= $t['id'] ?>" class="ticket-subject">
                                <span class="ticket-number">#<?= sanitize($t['ticket_number']) ?></span>
                                <?= sanitize($t['subject']) ?>
                            </a>
                            <div class="ticket-meta mt-1">
                                <?= date('d/m/Y H:i', strtotime($t['created_at'])) ?>
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="badge" style="background-color: <?= $t['status_color'] ?>">
                                <?= sanitize($t['status_name']) ?>
                            </span>
                            <br>
                            <span class="badge mt-1" style="background-color: <?= $t['priority_color'] ?>">
                                <?= sanitize($t['priority_name']) ?>
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if (isOperator() && !empty($myAssignedTickets)): ?>
    <!-- Ticket Assegnati a Me -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-user-check me-2"></i>Assegnati a Me</span>
                <a href="tickets-manage.php?assigned_to=<?= $_SESSION['user_id'] ?>" class="btn btn-sm btn-outline-primary">Vedi tutti</a>
            </div>
            <div class="card-body p-0">
                <div class="ticket-list">
                    <?php foreach ($myAssignedTickets as $t): ?>
                    <div class="ticket-item d-flex justify-content-between align-items-center">
                        <div>
                            <a href="ticket-view.php?id=<?= $t['id'] ?>" class="ticket-subject">
                                <span class="ticket-number">#<?= sanitize($t['ticket_number']) ?></span>
                                <?= sanitize($t['subject']) ?>
                            </a>
                            <div class="ticket-meta mt-1">
                                <?= sanitize($t['user_first_name'] . ' ' . $t['user_last_name']) ?>
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="badge" style="background-color: <?= $t['priority_color'] ?>">
                                <?= sanitize($t['priority_name']) ?>
                            </span>
                            <?php if ($t['due_date'] && strtotime($t['due_date']) < time()): ?>
                            <br><span class="badge bg-danger mt-1">In Ritardo</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php
$pageScripts = "
<script>
// Chart: Ticket per Stato
const statusCtx = document.getElementById('statusChart').getContext('2d');
new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: [" . implode(',', array_map(function($s) { return "'" . addslashes($s['name']) . "'"; }, $stats['by_status'])) . "],
        datasets: [{
            data: [" . implode(',', array_column($stats['by_status'], 'count')) . "],
            backgroundColor: [" . implode(',', array_map(function($s) { return "'" . $s['color'] . "'"; }, $stats['by_status'])) . "]
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Chart: Ticket per Priorità
const priorityCtx = document.getElementById('priorityChart').getContext('2d');
new Chart(priorityCtx, {
    type: 'bar',
    data: {
        labels: [" . implode(',', array_map(function($p) { return "'" . addslashes($p['name']) . "'"; }, $stats['by_priority'])) . "],
        datasets: [{
            label: 'Ticket',
            data: [" . implode(',', array_column($stats['by_priority'], 'count')) . "],
            backgroundColor: [" . implode(',', array_map(function($p) { return "'" . $p['color'] . "'"; }, $stats['by_priority'])) . "]
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
});
</script>
";

include BASE_PATH . '/templates/footer.php';
?>
