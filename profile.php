<?php
/**
 * Help Desk Aziendale - Profilo Utente
 */

require_once __DIR__ . '/config/config.php';
require_once BASE_PATH . '/classes/User.php';

requireLogin();

$pageTitle = 'Il Mio Profilo';

$userModel = new User();
$userData = $userModel->getById($_SESSION['user_id']);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'first_name' => sanitize($_POST['first_name'] ?? ''),
        'last_name' => sanitize($_POST['last_name'] ?? ''),
        'email' => sanitize($_POST['email'] ?? ''),
        'phone' => sanitize($_POST['phone'] ?? ''),
        'email_notifications' => isset($_POST['email_notifications']) ? 1 : 0
    ];

    // Validazione
    if (empty($formData['first_name']) || empty($formData['last_name']) || empty($formData['email'])) {
        $error = 'Compila tutti i campi obbligatori';
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Inserisci un indirizzo email valido';
    } else {
        // Gestione cambio password
        if (!empty($_POST['current_password'])) {
            // Verifica password corrente
            if (!password_verify($_POST['current_password'], $userData['password'])) {
                $error = 'La password attuale non è corretta';
            } elseif (empty($_POST['new_password'])) {
                $error = 'Inserisci la nuova password';
            } elseif (strlen($_POST['new_password']) < 6) {
                $error = 'La nuova password deve essere di almeno 6 caratteri';
            } elseif ($_POST['new_password'] !== $_POST['confirm_password']) {
                $error = 'Le password non coincidono';
            } else {
                $formData['password'] = $_POST['new_password'];
            }
        }

        if (empty($error)) {
            $result = $userModel->update($_SESSION['user_id'], $formData);

            if ($result['success']) {
                // Aggiorna sessione
                $_SESSION['user_name'] = $formData['first_name'] . ' ' . $formData['last_name'];
                $_SESSION['user_email'] = $formData['email'];

                setFlash('success', 'Profilo aggiornato con successo');
                redirect('profile.php');
            } else {
                $error = $result['error'];
            }
        }
    }
}

include BASE_PATH . '/templates/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-user me-2"></i>Il Mio Profilo</h5>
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
                                   value="<?= sanitize($userData['first_name']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Cognome *</label>
                            <input type="text" name="last_name" class="form-control" required
                                   value="<?= sanitize($userData['last_name']) ?>">
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" value="<?= sanitize($userData['username']) ?>" readonly disabled>
                            <div class="form-text">Lo username non può essere modificato</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" class="form-control" required
                                   value="<?= sanitize($userData['email']) ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Telefono</label>
                        <input type="tel" name="phone" class="form-control"
                               value="<?= sanitize($userData['phone'] ?? '') ?>">
                    </div>

                    <div class="mb-4">
                        <div class="form-check">
                            <input type="checkbox" name="email_notifications" class="form-check-input" id="email_notifications" value="1"
                                   <?= $userData['email_notifications'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="email_notifications">
                                Ricevi notifiche via email
                            </label>
                        </div>
                    </div>

                    <hr class="my-4">

                    <h6 class="mb-3"><i class="fas fa-key me-2"></i>Cambia Password</h6>
                    <p class="text-muted small mb-3">Lascia i campi vuoti se non vuoi cambiare la password</p>

                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Password Attuale</label>
                            <input type="password" name="current_password" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nuova Password</label>
                            <input type="password" name="new_password" class="form-control" minlength="6">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Conferma Password</label>
                            <input type="password" name="confirm_password" class="form-control">
                        </div>
                    </div>

                    <hr class="my-4">

                    <div class="d-flex justify-content-between align-items-center">
                        <div class="text-muted">
                            <small>
                                <strong>Ruolo:</strong>
                                <?php
                                $roleLabels = ['admin' => 'Amministratore', 'operator' => 'Operatore', 'user' => 'Utente'];
                                echo $roleLabels[$userData['role']];
                                ?>
                                <br>
                                <strong>Registrato il:</strong> <?= date('d/m/Y', strtotime($userData['created_at'])) ?>
                            </small>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Salva Modifiche
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include BASE_PATH . '/templates/footer.php'; ?>
