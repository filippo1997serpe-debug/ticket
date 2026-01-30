<?php
/**
 * Help Desk Aziendale - Gestione Priorità
 */

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/classes/Priority.php';

requireAdmin();

$pageTitle = 'Gestione Priorità';

$model = new Priority();

// Gestione azioni
$action = $_GET['action'] ?? 'list';
$itemId = intval($_GET['id'] ?? 0);
$error = '';

// Elimina
if ($action === 'delete' && $itemId) {
    $result = $model->delete($itemId);
    setFlash($result['success'] ? 'success' : 'error', $result['success'] ? 'Priorità eliminata' : $result['error']);
    redirect('admin/priorities.php');
}

// Salva
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'name' => sanitize($_POST['name'] ?? ''),
        'description' => sanitize($_POST['description'] ?? ''),
        'color' => sanitize($_POST['color'] ?? '#ffc107'),
        'icon' => sanitize($_POST['icon'] ?? 'fa-flag'),
        'level' => intval($_POST['level'] ?? 1),
        'sla_hours' => intval($_POST['sla_hours'] ?? 24),
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
        'sort_order' => intval($_POST['sort_order'] ?? 0)
    ];

    if (empty($formData['name'])) {
        $error = 'Il nome è obbligatorio';
    } else {
        $result = $itemId ? $model->update($itemId, $formData) : $model->create($formData);
        if ($result['success']) {
            setFlash('success', $itemId ? 'Priorità aggiornata' : 'Priorità creata');
            redirect('admin/priorities.php');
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
        setFlash('error', 'Priorità non trovata');
        redirect('admin/priorities.php');
    }
}

// Lista
$items = $model->getAll();

include BASE_PATH . '/templates/header.php';
?>

<?php if ($action === 'list'): ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Gestione Priorità</h1>
    <a href="?action=new" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Nuova Priorità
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
                        <th>Livello</th>
                        <th>SLA (ore)</th>
                        <th>Descrizione</th>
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
                        <td><?= $item['level'] ?></td>
                        <td><?= $item['sla_hours'] ?>h</td>
                        <td><small class="text-muted"><?= sanitize($item['description'] ?? '-') ?></small></td>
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
                               data-confirm="Sei sicuro di voler eliminare questa priorità?">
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
                    <i class="fas fa-flag me-2"></i>
                    <?= $itemData ? 'Modifica Priorità' : 'Nuova Priorità' ?>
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

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Livello</label>
                            <input type="number" name="level" class="form-control" min="1"
                                   value="<?= $itemData['level'] ?? 1 ?>">
                            <div class="form-text">Più alto = più urgente</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">SLA (ore)</label>
                            <input type="number" name="sla_hours" class="form-control" min="1"
                                   value="<?= $itemData['sla_hours'] ?? 24 ?>">
                            <div class="form-text">Tempo massimo per la risoluzione</div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Colore</label>
                            <div class="color-picker-wrapper">
                                <input type="color" name="color" value="<?= $itemData['color'] ?? '#ffc107' ?>">
                                <input type="text" class="form-control" value="<?= $itemData['color'] ?? '#ffc107' ?>" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Icona</label>
                            <input type="text" name="icon" class="form-control"
                                   value="<?= sanitize($itemData['icon'] ?? 'fa-flag') ?>">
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
                                <label class="form-check-label" for="is_active">Attiva</label>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="priorities.php" class="btn btn-secondary">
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
