<?php
/**
 * Help Desk Aziendale - Registrazione
 */

require_once __DIR__ . '/config/config.php';
require_once BASE_PATH . '/classes/User.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

// Verifica se la registrazione è abilitata
if (!getSetting('allow_registration', 1)) {
    setFlash('error', 'La registrazione è disabilitata.');
    redirect('login.php');
}

$error = '';
$formData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'username' => sanitize($_POST['username'] ?? ''),
        'email' => sanitize($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'password_confirm' => $_POST['password_confirm'] ?? '',
        'first_name' => sanitize($_POST['first_name'] ?? ''),
        'last_name' => sanitize($_POST['last_name'] ?? ''),
        'phone' => sanitize($_POST['phone'] ?? '')
    ];

    // Validazione
    if (empty($formData['username']) || empty($formData['email']) || empty($formData['password']) ||
        empty($formData['first_name']) || empty($formData['last_name'])) {
        $error = 'Compila tutti i campi obbligatori';
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Inserisci un indirizzo email valido';
    } elseif (strlen($formData['password']) < 6) {
        $error = 'La password deve essere di almeno 6 caratteri';
    } elseif ($formData['password'] !== $formData['password_confirm']) {
        $error = 'Le password non coincidono';
    } else {
        $user = new User();
        $result = $user->register($formData);

        if ($result['success']) {
            setFlash('success', 'Registrazione completata! Ora puoi effettuare il login.');
            redirect('login.php');
        } else {
            $error = $result['error'];
        }
    }
}

$siteName = getSetting('site_name', 'Help Desk');
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrazione - <?= sanitize($siteName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card fade-in" style="max-width: 500px;">
            <div class="logo">
                <i class="fas fa-headset"></i>
            </div>
            <h2>Registrazione</h2>

            <?php if ($error): ?>
            <div class="alert alert-danger"><?= sanitize($error) ?></div>
            <?php endif; ?>

            <form method="POST" class="needs-validation" novalidate>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="first_name" class="form-label">Nome *</label>
                        <input type="text" class="form-control" id="first_name" name="first_name"
                               value="<?= $formData['first_name'] ?? '' ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="last_name" class="form-label">Cognome *</label>
                        <input type="text" class="form-control" id="last_name" name="last_name"
                               value="<?= $formData['last_name'] ?? '' ?>" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="username" class="form-label">Username *</label>
                    <input type="text" class="form-control" id="username" name="username"
                           value="<?= $formData['username'] ?? '' ?>" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email *</label>
                    <input type="email" class="form-control" id="email" name="email"
                           value="<?= $formData['email'] ?? '' ?>" required>
                </div>

                <div class="mb-3">
                    <label for="phone" class="form-label">Telefono</label>
                    <input type="tel" class="form-control" id="phone" name="phone"
                           value="<?= $formData['phone'] ?? '' ?>">
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="password" class="form-label">Password *</label>
                        <input type="password" class="form-control" id="password" name="password" required minlength="6">
                        <div class="form-text">Minimo 6 caratteri</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="password_confirm" class="form-label">Conferma Password *</label>
                        <input type="password" class="form-control" id="password_confirm" name="password_confirm" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 mb-3">
                    <i class="fas fa-user-plus me-2"></i>Registrati
                </button>

                <p class="text-center mb-0">
                    Hai già un account? <a href="login.php">Accedi</a>
                </p>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
