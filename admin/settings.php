<?php
/**
 * Help Desk Aziendale - Impostazioni
 */

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/classes/Settings.php';
require_once BASE_PATH . '/classes/Priority.php';
require_once BASE_PATH . '/classes/Status.php';

requireAdmin();

$pageTitle = 'Impostazioni';

$settingsModel = new Settings();
$priorityModel = new Priority();
$statusModel = new Status();

$priorities = $priorityModel->getAll(true);
$statuses = $statusModel->getAll(true);

// Salva impostazioni
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newSettings = [];

    foreach ($_POST as $key => $value) {
        if (strpos($key, 'setting_') === 0) {
            $settingKey = substr($key, 8);
            $newSettings[$settingKey] = $value;
        }
    }

    // Gestione checkbox (se non selezionati non vengono inviati)
    $booleanSettings = ['allow_registration', 'auto_assign', 'email_notifications', 'notify_new_ticket', 'notify_ticket_reply', 'notify_status_change'];
    foreach ($booleanSettings as $setting) {
        if (!isset($newSettings[$setting])) {
            $newSettings[$setting] = '0';
        }
    }

    $result = $settingsModel->updateBulk($newSettings);

    if ($result['success']) {
        setFlash('success', 'Impostazioni salvate con successo');
        redirect('admin/settings.php');
    } else {
        setFlash('error', 'Errore durante il salvataggio');
    }
}

// Carica impostazioni raggruppate
$settings = $settingsModel->getAll();
$groupedSettings = [];
foreach ($settings as $s) {
    $groupedSettings[$s['setting_group']][] = $s;
}

$groupLabels = [
    'general' => 'Generali',
    'tickets' => 'Ticket',
    'notifications' => 'Notifiche',
    'appearance' => 'Aspetto',
    'uploads' => 'Upload File'
];

include BASE_PATH . '/templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Impostazioni</h1>
</div>

<form method="POST">
    <div class="row">
        <div class="col-lg-3 mb-4">
            <!-- Navigation -->
            <div class="card">
                <div class="card-body p-0">
                    <div class="list-group list-group-flush" id="settings-tabs">
                        <?php $first = true; foreach ($groupedSettings as $group => $items): ?>
                        <a class="list-group-item list-group-item-action <?= $first ? 'active' : '' ?>"
                           href="#group-<?= $group ?>" data-bs-toggle="list">
                            <i class="fas fa-<?= $group === 'general' ? 'cog' : ($group === 'tickets' ? 'ticket-alt' : ($group === 'notifications' ? 'bell' : ($group === 'appearance' ? 'palette' : 'upload'))) ?> me-2"></i>
                            <?= $groupLabels[$group] ?? ucfirst($group) ?>
                        </a>
                        <?php $first = false; endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-9">
            <div class="tab-content">
                <?php $first = true; foreach ($groupedSettings as $group => $items): ?>
                <div class="tab-pane fade <?= $first ? 'show active' : '' ?>" id="group-<?= $group ?>">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><?= $groupLabels[$group] ?? ucfirst($group) ?></h5>
                        </div>
                        <div class="card-body">
                            <?php foreach ($items as $setting): ?>
                            <div class="mb-4">
                                <label class="form-label fw-semibold">
                                    <?= sanitize($setting['setting_label'] ?? $setting['setting_key']) ?>
                                </label>

                                <?php if ($setting['setting_type'] === 'boolean'): ?>
                                <div class="form-check form-switch">
                                    <input type="checkbox" class="form-check-input"
                                           name="setting_<?= $setting['setting_key'] ?>" value="1"
                                           <?= $setting['setting_value'] ? 'checked' : '' ?>>
                                </div>

                                <?php elseif ($setting['setting_type'] === 'color'): ?>
                                <div class="color-picker-wrapper">
                                    <input type="color" name="setting_<?= $setting['setting_key'] ?>"
                                           value="<?= sanitize($setting['setting_value']) ?>">
                                    <input type="text" class="form-control" value="<?= sanitize($setting['setting_value']) ?>" readonly>
                                </div>

                                <?php elseif ($setting['setting_type'] === 'textarea'): ?>
                                <textarea name="setting_<?= $setting['setting_key'] ?>" class="form-control" rows="3"><?= sanitize($setting['setting_value']) ?></textarea>

                                <?php elseif ($setting['setting_type'] === 'number'): ?>
                                <input type="number" name="setting_<?= $setting['setting_key'] ?>" class="form-control"
                                       value="<?= sanitize($setting['setting_value']) ?>" style="max-width: 200px;">

                                <?php elseif ($setting['setting_type'] === 'select'): ?>
                                    <?php if ($setting['setting_key'] === 'default_priority'): ?>
                                    <select name="setting_<?= $setting['setting_key'] ?>" class="form-select" style="max-width: 300px;">
                                        <?php foreach ($priorities as $p): ?>
                                        <option value="<?= $p['id'] ?>" <?= $setting['setting_value'] == $p['id'] ? 'selected' : '' ?>>
                                            <?= sanitize($p['name']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php elseif ($setting['setting_key'] === 'default_status'): ?>
                                    <select name="setting_<?= $setting['setting_key'] ?>" class="form-select" style="max-width: 300px;">
                                        <?php foreach ($statuses as $s): ?>
                                        <option value="<?= $s['id'] ?>" <?= $setting['setting_value'] == $s['id'] ? 'selected' : '' ?>>
                                            <?= sanitize($s['name']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php endif; ?>

                                <?php else: ?>
                                <input type="<?= $setting['setting_type'] === 'email' ? 'email' : 'text' ?>"
                                       name="setting_<?= $setting['setting_key'] ?>" class="form-control"
                                       value="<?= sanitize($setting['setting_value']) ?>">
                                <?php endif; ?>

                                <?php if (!empty($setting['setting_description'])): ?>
                                <div class="form-text"><?= sanitize($setting['setting_description']) ?></div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php $first = false; endforeach; ?>
            </div>

            <div class="text-end mt-3">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-save me-2"></i>Salva Impostazioni
                </button>
            </div>
        </div>
    </div>
</form>

<?php include BASE_PATH . '/templates/footer.php'; ?>
