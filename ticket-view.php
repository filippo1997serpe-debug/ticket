<?php
/**
 * Help Desk Aziendale - Visualizza Ticket
 */

require_once __DIR__ . '/config/config.php';
require_once BASE_PATH . '/classes/Ticket.php';
require_once BASE_PATH . '/classes/Status.php';
require_once BASE_PATH . '/classes/Priority.php';
require_once BASE_PATH . '/classes/User.php';
require_once BASE_PATH . '/classes/Notification.php';

requireLogin();

$ticketId = intval($_GET['id'] ?? 0);
if (!$ticketId) {
    setFlash('error', 'Ticket non trovato');
    redirect('tickets.php');
}

$ticketModel = new Ticket();
$ticket = $ticketModel->getById($ticketId);

if (!$ticket) {
    setFlash('error', 'Ticket non trovato');
    redirect('tickets.php');
}

// Verifica permessi: solo il proprietario o operatori possono vedere
if ($ticket['user_id'] != $_SESSION['user_id'] && !isOperator()) {
    setFlash('error', 'Non hai i permessi per visualizzare questo ticket');
    redirect('tickets.php');
}

$pageTitle = 'Ticket #' . $ticket['ticket_number'];

// Gestione risposta
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = sanitize($_POST['message'] ?? '');
    $isInternal = isset($_POST['is_internal']) && isOperator();

    if (empty($message)) {
        $error = 'Inserisci un messaggio';
    } else {
        $result = $ticketModel->addReply($ticketId, $_SESSION['user_id'], $message, $isInternal);

        if ($result['success']) {
            // Notifica
            $notification = new Notification();
            if ($ticket['user_id'] != $_SESSION['user_id'] && !$isInternal) {
                $notification->notifyReply($ticket, $ticket['user_id'], $_SESSION['user_id']);
            }
            if ($ticket['assigned_to'] && $ticket['assigned_to'] != $_SESSION['user_id'] && !$isInternal) {
                $notification->notifyReply($ticket, $ticket['assigned_to'], $_SESSION['user_id']);
            }

            setFlash('success', 'Risposta aggiunta con successo');
            redirect('ticket-view.php?id=' . $ticketId);
        } else {
            $error = $result['error'];
        }
    }
}

// Carica risposte e storico
$replies = $ticketModel->getReplies($ticketId, isOperator());
$history = $ticketModel->getHistory($ticketId);

// Dati per operatori
$statuses = [];
$priorities = [];
$operators = [];
if (isOperator()) {
    $statusModel = new Status();
    $priorityModel = new Priority();
    $userModel = new User();
    $statuses = $statusModel->getAll(true);
    $priorities = $priorityModel->getAll(true);
    $operators = $userModel->getOperators($ticket['department_id']);
}

include BASE_PATH . '/templates/header.php';
?>

<div class="row">
    <!-- Ticket Content -->
    <div class="col-lg-8">
        <!-- Header -->
        <div class="card mb-4">
            <div class="ticket-header">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h2 class="mb-2"><?= sanitize($ticket['subject']) ?></h2>
                        <div class="d-flex gap-3 flex-wrap">
                            <span><i class="fas fa-hashtag me-1"></i><?= sanitize($ticket['ticket_number']) ?></span>
                            <span><i class="fas fa-user me-1"></i><?= sanitize($ticket['user_first_name'] . ' ' . $ticket['user_last_name']) ?></span>
                            <span><i class="fas fa-calendar me-1"></i><?= date('d/m/Y H:i', strtotime($ticket['created_at'])) ?></span>
                        </div>
                    </div>
                    <div class="text-end">
                        <span class="badge fs-6 mb-2" style="background-color: <?= $ticket['status_color'] ?>">
                            <i class="fas <?= $ticket['status_icon'] ?> me-1"></i>
                            <?= sanitize($ticket['status_name']) ?>
                        </span>
                        <br>
                        <span class="badge" style="background-color: <?= $ticket['priority_color'] ?>">
                            <i class="fas <?= $ticket['priority_icon'] ?> me-1"></i>
                            <?= sanitize($ticket['priority_name']) ?>
                        </span>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <?php if ($ticket['department_name']): ?>
                    <span class="badge bg-secondary me-2">
                        <i class="fas fa-building me-1"></i><?= sanitize($ticket['department_name']) ?>
                    </span>
                    <?php endif; ?>
                    <?php if ($ticket['category_name']): ?>
                    <span class="badge" style="background-color: <?= $ticket['category_color'] ?>">
                        <i class="fas fa-tag me-1"></i><?= sanitize($ticket['category_name']) ?>
                    </span>
                    <?php endif; ?>
                </div>
                <div class="ticket-description">
                    <?= nl2br(sanitize($ticket['description'])) ?>
                </div>
            </div>
        </div>

        <!-- Risposte -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-comments me-2"></i>Conversazione (<?= count($replies) ?>)</h5>
            </div>
            <div class="card-body ticket-replies">
                <?php if (empty($replies)): ?>
                <p class="text-muted text-center">Nessuna risposta ancora</p>
                <?php else: ?>
                    <?php foreach ($replies as $reply):
                        $isOperatorReply = in_array($reply['role'], ['admin', 'operator']);
                        $replyClass = $reply['is_internal'] ? 'internal' : ($isOperatorReply ? 'operator' : '');
                        $initials = strtoupper(substr($reply['first_name'], 0, 1) . substr($reply['last_name'], 0, 1));
                    ?>
                    <div class="reply-item <?= $replyClass ?>">
                        <div class="reply-avatar"><?= $initials ?></div>
                        <div class="reply-content">
                            <div class="reply-header">
                                <span class="reply-author">
                                    <?= sanitize($reply['first_name'] . ' ' . $reply['last_name']) ?>
                                    <?php if ($isOperatorReply): ?>
                                    <span class="badge bg-primary ms-1">Staff</span>
                                    <?php endif; ?>
                                    <?php if ($reply['is_internal']): ?>
                                    <span class="badge bg-warning ms-1">Nota Interna</span>
                                    <?php endif; ?>
                                </span>
                                <span class="reply-date"><?= date('d/m/Y H:i', strtotime($reply['created_at'])) ?></span>
                            </div>
                            <div class="reply-message">
                                <?= nl2br(sanitize($reply['message'])) ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Form Risposta -->
        <?php if (!$ticket['is_closed']): ?>
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-reply me-2"></i>Aggiungi Risposta</h5>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <textarea class="form-control" id="message" name="message" rows="4" required
                                  placeholder="Scrivi la tua risposta..."></textarea>
                    </div>

                    <?php if (isOperator()): ?>
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="is_internal" name="is_internal" value="1">
                        <label class="form-check-label" for="is_internal">
                            <i class="fas fa-eye-slash me-1"></i>Nota interna (visibile solo agli operatori)
                        </label>
                    </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane me-2"></i>Invia Risposta
                    </button>
                </form>
            </div>
        </div>
        <?php else: ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>Questo ticket è chiuso. Non è possibile aggiungere risposte.
        </div>
        <?php endif; ?>
    </div>

    <!-- Sidebar -->
    <div class="col-lg-4">
        <!-- Info Ticket -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Dettagli</h6>
            </div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr>
                        <td class="text-muted">Creato da:</td>
                        <td><?= sanitize($ticket['user_first_name'] . ' ' . $ticket['user_last_name']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Email:</td>
                        <td><a href="mailto:<?= sanitize($ticket['user_email']) ?>"><?= sanitize($ticket['user_email']) ?></a></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Assegnato a:</td>
                        <td>
                            <?php if ($ticket['assigned_to']): ?>
                            <?= sanitize($ticket['assigned_first_name'] . ' ' . $ticket['assigned_last_name']) ?>
                            <?php else: ?>
                            <span class="text-muted">Non assegnato</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted">Creato il:</td>
                        <td><?= date('d/m/Y H:i', strtotime($ticket['created_at'])) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Aggiornato:</td>
                        <td><?= date('d/m/Y H:i', strtotime($ticket['updated_at'])) ?></td>
                    </tr>
                    <?php if ($ticket['due_date']): ?>
                    <tr>
                        <td class="text-muted">Scadenza:</td>
                        <td>
                            <?php
                            $isOverdue = strtotime($ticket['due_date']) < time() && !$ticket['is_closed'];
                            ?>
                            <span class="<?= $isOverdue ? 'text-danger fw-bold' : '' ?>">
                                <?= date('d/m/Y H:i', strtotime($ticket['due_date'])) ?>
                                <?php if ($isOverdue): ?>
                                <i class="fas fa-exclamation-circle"></i>
                                <?php endif; ?>
                            </span>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($ticket['closed_at']): ?>
                    <tr>
                        <td class="text-muted">Chiuso il:</td>
                        <td><?= date('d/m/Y H:i', strtotime($ticket['closed_at'])) ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <?php if (isOperator()): ?>
        <!-- Azioni Operatore -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0"><i class="fas fa-cog me-2"></i>Azioni</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="ticket-update.php">
                    <input type="hidden" name="ticket_id" value="<?= $ticketId ?>">

                    <div class="mb-3">
                        <label class="form-label">Stato</label>
                        <select name="status_id" class="form-select form-select-sm">
                            <?php foreach ($statuses as $s): ?>
                            <option value="<?= $s['id'] ?>" <?= $ticket['status_id'] == $s['id'] ? 'selected' : '' ?>>
                                <?= sanitize($s['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Priorità</label>
                        <select name="priority_id" class="form-select form-select-sm">
                            <?php foreach ($priorities as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= $ticket['priority_id'] == $p['id'] ? 'selected' : '' ?>>
                                <?= sanitize($p['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Assegna a</label>
                        <select name="assigned_to" class="form-select form-select-sm">
                            <option value="">Non assegnato</option>
                            <?php foreach ($operators as $op): ?>
                            <option value="<?= $op['id'] ?>" <?= $ticket['assigned_to'] == $op['id'] ? 'selected' : '' ?>>
                                <?= sanitize($op['first_name'] . ' ' . $op['last_name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="fas fa-save me-2"></i>Aggiorna
                    </button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- Storico -->
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0"><i class="fas fa-history me-2"></i>Storico</h6>
            </div>
            <div class="card-body p-0">
                <?php if (empty($history)): ?>
                <p class="text-muted text-center py-3 mb-0">Nessuna attività</p>
                <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach (array_slice($history, 0, 10) as $h): ?>
                    <li class="list-group-item py-2">
                        <small class="text-muted d-block"><?= date('d/m/Y H:i', strtotime($h['created_at'])) ?></small>
                        <small>
                            <strong><?= sanitize($h['first_name'] . ' ' . $h['last_name']) ?></strong>:
                            <?php
                            $actionLabels = [
                                'created' => 'ha creato il ticket',
                                'replied' => 'ha risposto',
                                'internal_note' => 'ha aggiunto una nota interna',
                                'status_changed' => 'ha cambiato lo stato',
                                'priority_changed' => 'ha cambiato la priorità',
                                'assigned' => 'ha assegnato il ticket'
                            ];
                            echo $actionLabels[$h['action']] ?? $h['action'];
                            ?>
                        </small>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include BASE_PATH . '/templates/footer.php'; ?>
