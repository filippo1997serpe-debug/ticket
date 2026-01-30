<?php
/**
 * Help Desk Aziendale - Gestione Utenti
 */

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/classes/User.php';
require_once BASE_PATH . '/classes/Department.php';

requireAdmin();

$pageTitle = 'Gestione Utenti';

$userModel = new User();
$department = new Department();

// Gestione azioni
$action = $_GET['action'] ?? 'list';
$userId = intval($_GET['id'] ?? 0);
$error = '';
$success = '';

// Elimina utente
if ($action === 'delete' && $userId) {
    $result = $userModel->delete($userId);
    if ($result['success']) {
        setFlash('success', 'Utente eliminato con successo');
    } else {
        setFlash('error', $result['error']);
    }
    redirect('admin/users.php');
}

// Salva utente
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'username' => sanitize($_POST['username'] ?? ''),
        'email' => sanitize($_POST['email'] ?? ''),
        'first_name' => sanitize($_POST['first_name'] ?? ''),
        'last_name' => sanitize($_POST['last_name'] ?? ''),
        'phone' => sanitize($_POST['phone'] ?? ''),
        'role' => sanitize($_POST['role'] ?? 'user'),
        'department_id' => !empty($_POST['department_id']) ? intval($_POST['department_id']) : null,
        'is_active' => isset($_POST['is_active']) ? 1 : 0
    ];

    if (!empty($_POST['password'])) {
        $formData['password'] = $_POST['password'];
    }

    if ($userId) {
        // Aggiorna
        $result = $userModel->update($userId, $formData);
    } else {
        // Crea nuovo
        if (empty($formData['password'])) {
            $error = 'La password è obbligatoria per i nuovi utenti';
        } else {
            $result = $userModel->create($formData);
        }
    }

    if (empty($error)) {
        if ($result['success']) {
            setFlash('success', $userId ? 'Utente aggiornato' : 'Utente creato');
            redirect('admin/users.php');
        } else {
            $error = $result['error'];
        }
    }
}

// Carica dati per edit
$userData = null;
if ($action === 'edit' && $userId) {
    $userData = $userModel->getById($userId);
    if (!$userData) {
        setFlash('error', 'Utente non trovato');
        redirect('admin/users.php');
    }
}

// Lista utenti
$page = max(1, intval($_GET['page'] ?? 1));
$filters = [];
if (!empty($_GET['search'])) {
    $filters['search'] = $_GET['search'];
}
if (!empty($_GET['role'])) {
    $filters['role'] = $_GET['role'];
}
$result = $userModel->getAll($filters, $page, 15);
$users = $result['data'];
$totalPages = $result['pages'];

// Dipartimenti
$departments = $department->getAll(true);

include BASE_PATH . '/templates/header.php';
?>

<?php if ($action === 'list'): ?>
<!-- Lista Utenti -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Gestione Utenti</h1>
    <a href="?action=new" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Nuovo Utente
    </a>
</div>

<!-- Filtri -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Cerca..."
                       value="<?= sanitize($_GET['search'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <select name="role" class="form-select">
                    <option value="">Tutti i ruoli</option>
                    <option value="admin" <?= ($_GET['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Amministratori</option>
                    <option value="operator" <?= ($_GET['role'] ?? '') === 'operator' ? 'selected' : '' ?>>Operatori</option>
                    <option value="user" <?= ($_GET['role'] ?? '') === 'user' ? 'selected' : '' ?>>Utenti</option>
                </select>
            </div>
            <div class="col-md-5">
                <button type="submit" class="btn btn-secondary">
                    <i class="fas fa-search me-1"></i>Cerca
                </button>
                <a href="users.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Ruolo</th>
                        <th>Dipartimento</th>
                        <th>Stato</th>
                        <th>Ultimo Login</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= sanitize($u['first_name'] . ' ' . $u['last_name']) ?></td>
                        <td><?= sanitize($u['username']) ?></td>
                        <td><?= sanitize($u['email']) ?></td>
                        <td>
                            <?php
                            $roleLabels = ['admin' => 'Amministratore', 'operator' => 'Operatore', 'user' => 'Utente'];
                            $roleColors = ['admin' => 'danger', 'operator' => 'primary', 'user' => 'secondary'];
                            ?>
                            <span class="badge bg-<?= $roleColors[$u['role']] ?>">
                                <?= $roleLabels[$u['role']] ?>
                            </span>
                        </td>
                        <td><?= sanitize($u['department_name'] ?? '-') ?></td>
                        <td>
                            <?php if ($u['is_active']): ?>
                            <span class="badge bg-success">Attivo</span>
                            <?php else: ?>
                            <span class="badge bg-secondary">Inattivo</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= $u['last_login'] ? date('d/m/Y H:i', strtotime($u['last_login'])) : '-' ?>
                        </td>
                        <td>
                            <a href="?action=edit&id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-edit"></i>
                            </a>
                            <?php if ($u['id'] != $_SESSION['user_id']): ?>
                            <a href="?action=delete&id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-danger"
                               data-confirm="Sei sicuro di voler eliminare questo utente?">
                                <i class="fas fa-trash"></i>
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="card-footer">
        <nav>
            <ul class="pagination justify-content-center mb-0">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<?php else: ?>
<!-- Form Utente -->
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-user me-2"></i>
                    <?= $userData ? 'Modifica Utente' : 'Nuovo Utente' ?>
                </h5>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Nome *</label>
                            <input type="text" name="first_name" class="form-control" required
                                   value="<?= sanitize($userData['first_name'] ?? $_POST['first_name'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Cognome *</label>
                            <input type="text" name="last_name" class="form-control" required
                                   value="<?= sanitize($userData['last_name'] ?? $_POST['last_name'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Username *</label>
                            <input type="text" name="username" class="form-control" required
                                   value="<?= sanitize($userData['username'] ?? $_POST['username'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" class="form-control" required
                                   value="<?= sanitize($userData['email'] ?? $_POST['email'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Password <?= $userData ? '' : '*' ?></label>
                            <input type="password" name="password" class="form-control"
                                   <?= $userData ? '' : 'required' ?>>
                            <?php if ($userData): ?>
                            <div class="form-text">Lascia vuoto per mantenere la password attuale</div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Telefono</label>
                            <input type="tel" name="phone" class="form-control"
                                   value="<?= sanitize($userData['phone'] ?? $_POST['phone'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Ruolo *</label>
                            <select name="role" class="form-select" required>
                                <option value="user" <?= ($userData['role'] ?? '') === 'user' ? 'selected' : '' ?>>Utente</option>
                                <option value="operator" <?= ($userData['role'] ?? '') === 'operator' ? 'selected' : '' ?>>Operatore</option>
                                <option value="admin" <?= ($userData['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Amministratore</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Dipartimento</label>
                            <select name="department_id" class="form-select">
                                <option value="">Nessuno</option>
                                <?php foreach ($departments as $d): ?>
                                <option value="<?= $d['id'] ?>" <?= ($userData['department_id'] ?? '') == $d['id'] ? 'selected' : '' ?>>
                                    <?= sanitize($d['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="form-check">
                            <input type="checkbox" name="is_active" class="form-check-input" id="is_active" value="1"
                                   <?= ($userData['is_active'] ?? 1) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="is_active">Utente attivo</label>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="users.php" class="btn btn-secondary">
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
