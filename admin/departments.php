<?php
/**
 * Help Desk Aziendale - Gestione Dipartimenti
 */

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/classes/Department.php';

requireAdmin();

$pageTitle = 'Gestione Dipartimenti';

$model = new Department();

// Gestione azioni
$action = $_GET['action'] ?? 'list';
$itemId = intval($_GET['id'] ?? 0);
$error = '';

// Elimina
if ($action === 'delete' && $itemId) {
    $result = $model->delete($itemId);
    setFlash($result['success'] ? 'success' : 'error', $result['success'] ? 'Dipartimento eliminato' : $result['error']);
    redirect('admin/departments.php');
}

// Salva
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'name' => sanitize($_POST['name'] ?? ''),
        'description' => sanitize($_POST['description'] ?? ''),
        'email' => sanitize($_POST['email'] ?? ''),
        'color' => sanitize($_POST['color'] ?? '#007bff'),
        'icon' => sanitize($_POST['icon'] ?? 'fa-building'),
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
        'sort_order' => intval($_POST['sort_order'] ?? 0)
    ];

    if (empty($formData['name'])) {
        $error = 'Il nome è obbligatorio';
    } else {
        $result = $itemId ? $model->update($itemId, $formData) : $model->create($formData);
        if ($result['success']) {
            setFlash('success', $itemId ? 'Dipartimento aggiornato' : 'Dipartimento creato');
            redirect('admin/departments.php');
        } else {
            $error = 'Errore durante il salvataggio';
        }
    }
}

// Carica dati per edit
$itemData = null;
if ($action === 'edit' && $itemId) {
    $itemData = $model->getById($itemId);
    if (!$itemData) {
        setFlash('error', 'Dipartimento non trovato');
        redirect('admin/departments.php');
    }
}

// Lista
$items = $model->getWithStats();

include BASE_PATH . '/templates/header.php';
?>

<?php if ($action === 'list'): ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Gestione Dipartimenti</h1>
    <a href="?action=new" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Nuovo Dipartimento
    </a>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th width="50">Ordine</th>
                        <th>Nome</th>
                        <th>Descrizione</th>
                        <th>Email</th>
                        <th>Ticket</th>
                        <th>Stato</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= $item['sort_order'] ?></td>
                        <td>
                            <span class="badge me-2" style="background-color: <?= $item['color'] ?>">
                                <i class="fas <?= $item['icon'] ?>"></i>
                            </span>
                            <?= sanitize($item['name']) ?>
                        </td>
                        <td><small class="text-muted"><?= sanitize($item['description'] ?? '-') ?></small></td>
                        <td><small><?= sanitize($item['email'] ?? '-') ?></small></td>
                        <td>
                            <span class="badge bg-primary"><?= $item['ticket_count'] ?></span>
                            <?php if ($item['open_tickets'] > 0): ?>
                            <span class="badge bg-warning"><?= $item['open_tickets'] ?> aperti</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-<?= $item['is_active'] ? 'success' : 'secondary' ?>">
                                <?= $item['is_active'] ? 'Attivo' : 'Inattivo' ?>
                            </span>
                        </td>
                        <td>
                            <a href="?action=edit&id=<?= $item['id'] ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="?action=delete&id=<?= $item['id'] ?>" class="btn btn-sm btn-outline-danger"
                               data-confirm="Sei sicuro di voler eliminare questo dipartimento?">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php else: ?>
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-building me-2"></i>
                    <?= $itemData ? 'Modifica Dipartimento' : 'Nuovo Dipartimento' ?>
                </h5>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Nome *</label>
                        <input type="text" name="name" class="form-control" required
                               value="<?= sanitize($itemData['name'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Descrizione</label>
                        <textarea name="description" class="form-control" rows="2"><?= sanitize($itemData['description'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control"
                               value="<?= sanitize($itemData['email'] ?? '') ?>">
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Colore</label>
                            <div class="color-picker-wrapper">
                                <input type="color" name="color" value="<?= $itemData['color'] ?? '#007bff' ?>">
                                <input type="text" class="form-control" value="<?= $itemData['color'] ?? '#007bff' ?>" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Icona</label>
                            <input type="text" name="icon" class="form-control"
                                   value="<?= sanitize($itemData['icon'] ?? 'fa-building') ?>"
                                   placeholder="fa-building">
                            <div class="form-text">Usa classi Font Awesome (es: fa-building)</div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Ordine</label>
                            <input type="number" name="sort_order" class="form-control"
                                   value="<?= $itemData['sort_order'] ?? 0 ?>">
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check">
                                <input type="checkbox" name="is_active" class="form-check-input" id="is_active" value="1"
                                       <?= ($itemData['is_active'] ?? 1) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="is_active">Attivo</label>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="departments.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Annulla
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Salva
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include BASE_PATH . '/templates/footer.php'; ?>
