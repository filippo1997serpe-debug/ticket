<?php
/**
 * Help Desk Aziendale - Gestione Ticket (Operatori)
 */

require_once __DIR__ . '/config/config.php';
require_once BASE_PATH . '/classes/Ticket.php';
require_once BASE_PATH . '/classes/Status.php';
require_once BASE_PATH . '/classes/Priority.php';
require_once BASE_PATH . '/classes/Department.php';
require_once BASE_PATH . '/classes/User.php';

requireOperator();

$pageTitle = 'Gestione Ticket';

$ticket = new Ticket();
$status = new Status();
$priority = new Priority();
$department = new Department();
$user = new User();

// Filtri
$filters = ['show_all' => true];
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = intval(getSetting('tickets_per_page', 10));

if (!empty($_GET['status_id'])) {
    $filters['status_id'] = intval($_GET['status_id']);
}
if (!empty($_GET['priority_id'])) {
    $filters['priority_id'] = intval($_GET['priority_id']);
}
if (!empty($_GET['department_id'])) {
    $filters['department_id'] = intval($_GET['department_id']);
}
if (!empty($_GET['assigned_to'])) {
    $filters['assigned_to'] = intval($_GET['assigned_to']);
}
if (!empty($_GET['search'])) {
    $filters['search'] = $_GET['search'];
}
if (isset($_GET['is_open']) && $_GET['is_open'] !== '') {
    $filters['is_open'] = $_GET['is_open'] === '1';
}
if (!empty($_GET['date_from'])) {
    $filters['date_from'] = $_GET['date_from'];
}
if (!empty($_GET['date_to'])) {
    $filters['date_to'] = $_GET['date_to'];
}

// Risultati
$result = $ticket->getAll($filters, $page, $perPage);
$tickets = $result['data'];
$totalPages = $result['pages'];
$total = $result['total'];

// Liste per filtri
$statuses = $status->getAll(true);
$priorities = $priority->getAll(true);
$departments = $department->getAll(true);
$operators = $user->getOperators();

include BASE_PATH . '/templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Gestione Ticket</h1>
    <div>
        <span class="text-muted me-3"><?= $total ?> ticket trovati</span>
        <a href="ticket-new.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Nuovo Ticket
        </a>
    </div>
</div>

<!-- Filtri Avanzati -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET">
            <div class="row g-3">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control" placeholder="Cerca..."
                           value="<?= sanitize($_GET['search'] ?? '') ?>">
                </div>
                <div class="col-md-2">
                    <select name="status_id" class="form-select">
                        <option value="">Tutti gli stati</option>
                        <?php foreach ($statuses as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= ($_GET['status_id'] ?? '') == $s['id'] ? 'selected' : '' ?>>
                            <?= sanitize($s['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="priority_id" class="form-select">
                        <option value="">Tutte le priorità</option>
                        <?php foreach ($priorities as $p): ?>
                        <option value="<?= $p['id'] ?>" <?= ($_GET['priority_id'] ?? '') == $p['id'] ? 'selected' : '' ?>>
                            <?= sanitize($p['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="department_id" class="form-select">
                        <option value="">Tutti i dipartimenti</option>
                        <?php foreach ($departments as $d): ?>
                        <option value="<?= $d['id'] ?>" <?= ($_GET['department_id'] ?? '') == $d['id'] ? 'selected' : '' ?>>
                            <?= sanitize($d['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="assigned_to" class="form-select">
                        <option value="">Tutti gli operatori</option>
                        <option value="0" <?= ($_GET['assigned_to'] ?? '') === '0' ? 'selected' : '' ?>>Non assegnati</option>
                        <?php foreach ($operators as $op): ?>
                        <option value="<?= $op['id'] ?>" <?= ($_GET['assigned_to'] ?? '') == $op['id'] ? 'selected' : '' ?>>
                            <?= sanitize($op['first_name'] . ' ' . $op['last_name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-1">
                    <select name="is_open" class="form-select">
                        <option value="">Tutti</option>
                        <option value="1" <?= ($_GET['is_open'] ?? '') === '1' ? 'selected' : '' ?>>Aperti</option>
                        <option value="0" <?= ($_GET['is_open'] ?? '') === '0' ? 'selected' : '' ?>>Chiusi</option>
                    </select>
                </div>
            </div>
            <div class="row g-3 mt-2">
                <div class="col-md-2">
                    <input type="date" name="date_from" class="form-control" placeholder="Da"
                           value="<?= sanitize($_GET['date_from'] ?? '') ?>">
                </div>
                <div class="col-md-2">
                    <input type="date" name="date_to" class="form-control" placeholder="A"
                           value="<?= sanitize($_GET['date_to'] ?? '') ?>">
                </div>
                <div class="col-md-8 text-end">
                    <button type="submit" class="btn btn-secondary">
                        <i class="fas fa-search me-1"></i>Filtra
                    </button>
                    <a href="tickets-manage.php" class="btn btn-outline-secondary">Reset</a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Lista Ticket -->
<div class="card">
    <div class="card-body p-0">
        <?php if (empty($tickets)): ?>
        <p class="text-muted text-center py-5 mb-0">Nessun ticket trovato</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Ticket</th>
                        <th>Oggetto</th>
                        <th>Utente</th>
                        <th>Assegnato</th>
                        <th>Stato</th>
                        <th>Priorità</th>
                        <th>Data</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tickets as $t):
                        $isOverdue = $t['due_date'] && strtotime($t['due_date']) < time() && !$t['is_closed'];
                    ?>
                    <tr class="<?= $isOverdue ? 'table-danger' : '' ?>">
                        <td>
                            <span class="ticket-number">#<?= sanitize($t['ticket_number']) ?></span>
                        </td>
                        <td>
                            <a href="ticket-view.php?id=<?= $t['id'] ?>" class="ticket-subject">
                                <?= sanitize($t['subject']) ?>
                            </a>
                            <?php if ($t['department_name']): ?>
                            <br><small class="text-muted"><?= sanitize($t['department_name']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <small><?= sanitize($t['user_first_name'] . ' ' . $t['user_last_name']) ?></small>
                        </td>
                        <td>
                            <?php if ($t['assigned_to']): ?>
                            <small><?= sanitize($t['assigned_first_name'] . ' ' . $t['assigned_last_name']) ?></small>
                            <?php else: ?>
                            <small class="text-muted">-</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge" style="background-color: <?= $t['status_color'] ?>">
                                <?= sanitize($t['status_name']) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge" style="background-color: <?= $t['priority_color'] ?>">
                                <?= sanitize($t['priority_name']) ?>
                            </span>
                            <?php if ($isOverdue): ?>
                            <br><span class="badge bg-danger mt-1">In Ritardo</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <small><?= date('d/m/Y H:i', strtotime($t['created_at'])) ?></small>
                        </td>
                        <td>
                            <a href="ticket-view.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="card-footer">
        <nav>
            <ul class="pagination justify-content-center mb-0">
                <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                </li>
                <?php endif; ?>

                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                <li class="page-item">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<?php include BASE_PATH . '/templates/footer.php'; ?>
