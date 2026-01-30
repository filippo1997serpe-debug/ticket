<?php
/**
 * Help Desk Aziendale - Nuovo Ticket
 */

require_once __DIR__ . '/config/config.php';
require_once BASE_PATH . '/classes/Ticket.php';
require_once BASE_PATH . '/classes/Department.php';
require_once BASE_PATH . '/classes/Category.php';
require_once BASE_PATH . '/classes/Priority.php';
require_once BASE_PATH . '/classes/Notification.php';
require_once BASE_PATH . '/classes/User.php';

requireLogin();

$pageTitle = 'Nuovo Ticket';

$department = new Department();
$category = new Category();
$priority = new Priority();

$departments = $department->getAll(true);
$categories = $category->getAll(true);
$priorities = $priority->getAll(true);

$error = '';
$formData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'user_id' => $_SESSION['user_id'],
        'department_id' => !empty($_POST['department_id']) ? intval($_POST['department_id']) : null,
        'category_id' => !empty($_POST['category_id']) ? intval($_POST['category_id']) : null,
        'priority_id' => intval($_POST['priority_id'] ?? getSetting('default_priority', 2)),
        'subject' => sanitize($_POST['subject'] ?? ''),
        'description' => sanitize($_POST['description'] ?? '')
    ];

    // Validazione
    if (empty($formData['subject'])) {
        $error = 'Inserisci un oggetto per il ticket';
    } elseif (empty($formData['description'])) {
        $error = 'Inserisci una descrizione';
    } else {
        $ticket = new Ticket();
        $result = $ticket->create($formData);

        if ($result['success']) {
            // Notifica agli operatori
            $user = new User();
            $operators = $user->getOperators($formData['department_id']);
            if (!empty($operators)) {
                $ticketData = $ticket->getById($result['id']);
                $notification = new Notification();
                $notification->notifyNewTicket($ticketData, $operators);
            }

            setFlash('success', 'Ticket #' . $result['ticket_number'] . ' creato con successo!');
            redirect('ticket-view.php?id=' . $result['id']);
        } else {
            $error = $result['error'];
        }
    }
}

include BASE_PATH . '/templates/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Nuovo Ticket</h5>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>

                <form method="POST" class="needs-validation" novalidate>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="department_id" class="form-label">Dipartimento</label>
                            <select name="department_id" id="department_id" class="form-select">
                                <option value="">Seleziona dipartimento</option>
                                <?php foreach ($departments as $d): ?>
                                <option value="<?= $d['id'] ?>" <?= ($formData['department_id'] ?? '') == $d['id'] ? 'selected' : '' ?>>
                                    <?= sanitize($d['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="category_id" class="form-label">Categoria</label>
                            <select name="category_id" id="category_id" class="form-select">
                                <option value="">Seleziona categoria</option>
                                <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id'] ?>" data-department="<?= $c['department_id'] ?>"
                                        <?= ($formData['category_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                                    <?= sanitize($c['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="priority_id" class="form-label">Priorità *</label>
                        <select name="priority_id" id="priority_id" class="form-select" required>
                            <?php foreach ($priorities as $p): ?>
                            <option value="<?= $p['id'] ?>"
                                    <?= ($formData['priority_id'] ?? getSetting('default_priority', 2)) == $p['id'] ? 'selected' : '' ?>>
                                <?= sanitize($p['name']) ?> - <?= sanitize($p['description']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="subject" class="form-label">Oggetto *</label>
                        <input type="text" class="form-control" id="subject" name="subject"
                               value="<?= $formData['subject'] ?? '' ?>" required maxlength="255"
                               placeholder="Descrivi brevemente il problema">
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Descrizione *</label>
                        <textarea class="form-control" id="description" name="description" rows="6" required
                                  placeholder="Descrivi in dettaglio il problema o la richiesta"><?= $formData['description'] ?? '' ?></textarea>
                        <div class="form-text">Fornisci tutti i dettagli utili per la risoluzione del problema</div>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="tickets.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Annulla
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane me-2"></i>Invia Ticket
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$pageScripts = "
<script>
// Filtra categorie in base al dipartimento selezionato
document.getElementById('department_id').addEventListener('change', function() {
    const deptId = this.value;
    const categorySelect = document.getElementById('category_id');
    const options = categorySelect.querySelectorAll('option');

    options.forEach(function(opt) {
        if (!opt.value || !deptId) {
            opt.style.display = '';
        } else if (opt.dataset.department === deptId || !opt.dataset.department) {
            opt.style.display = '';
        } else {
            opt.style.display = 'none';
            if (opt.selected) {
                categorySelect.value = '';
            }
        }
    });
});
</script>
";

include BASE_PATH . '/templates/footer.php';
?>
