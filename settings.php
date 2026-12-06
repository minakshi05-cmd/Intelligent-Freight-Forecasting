<?php
/**
 * FreightPro — User Settings & Preferences
 * Allows users to set interface language (English / Hindi),
 * default cargo type, and default contract duration preferences.
 * Settings are persisted across sessions via cookies and session storage.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/data.php';
require_login();

$user = current_user();
$errors = [];

// Quick toggle via GET parameter
if (isset($_GET['set_lang']) && in_array($_GET['set_lang'], ['en', 'hi'], true)) {
    set_lang($_GET['set_lang']);
    set_flash('success', __('set_success', 'Your settings were saved successfully.'));
    $return = $_GET['return'] ?? 'settings.php';
    if (!preg_match('/^[a-zA-Z0-9_\-]+\.php(\?[a-zA-Z0-9_\-=&]*)?$/', $return)) {
        $return = 'settings.php';
    }
    redirect($return);
}

// Read current preferences
$currLang     = current_lang();
$currCargo    = $_SESSION['default_cargo'] ?? ($_COOKIE['fp_default_cargo'] ?? 'Coal');
$currContract = $_SESSION['default_contract'] ?? ($_COOKIE['fp_default_contract'] ?? 'Spot');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please submit the form again.';
    } else {
        $selectedLang     = trim((string) ($_POST['language'] ?? 'en'));
        $selectedCargo    = trim((string) ($_POST['default_cargo'] ?? 'Coal'));
        $selectedContract = trim((string) ($_POST['default_contract'] ?? 'Spot'));

        if (!in_array($selectedLang, ['en', 'hi'], true)) {
            $errors[] = 'Please choose a supported language (English or Hindi).';
        }

        if (!in_array($selectedCargo, CARGO_TYPES, true)) {
            $errors[] = 'Please select a valid cargo type.';
        }

        if (!in_array($selectedContract, CONTRACT_TYPES, true)) {
            $errors[] = 'Please select a valid contract type.';
        }

        if (!$errors) {
            // Persist language
            set_lang($selectedLang);

            // Persist cargo preference
            $_SESSION['default_cargo'] = $selectedCargo;
            setcookie('fp_default_cargo', $selectedCargo, [
                'expires'  => time() + 86400 * 90,
                'path'     => '/',
                'httponly' => false,
                'samesite' => 'Lax',
            ]);

            // Persist contract preference
            $_SESSION['default_contract'] = $selectedContract;
            setcookie('fp_default_contract', $selectedContract, [
                'expires'  => time() + 86400 * 90,
                'path'     => '/',
                'httponly' => false,
                'samesite' => 'Lax',
            ]);

            set_flash('success', __('set_success', 'Your settings were saved successfully.'));
            redirect('settings.php');
        }
    }
}

$pageTitle  = __('hdr_settings', 'Settings');
$activePage = 'settings';
require __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h2 class="h5 mb-0"><?= h(__('hdr_settings', 'Settings')) ?></h2>
        <small class="text-muted">Manage your interface language, procurement defaults, and session preferences.</small>
    </div>
    <div class="text-end">
        <span class="badge bg-light text-secondary border px-2 py-1">
            <i class="bi bi-translate me-1"></i><?= $currLang === 'hi' ? 'हिन्दी सक्रिय' : 'English Active' ?>
        </span>
    </div>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-8">
        <form method="post" action="settings.php" novalidate>
            <?= csrf_field() ?>

            <!-- ── Language Preference Card ────────────────────────────────────── -->
            <div class="fp-card mb-3">
                <div class="fp-card-header">
                    <span><i class="bi bi-translate"></i><?= h(__('set_language', 'Interface Language')) ?></span>
                    <span class="badge bg-primary-subtle text-primary border">Active: <?= $currLang === 'hi' ? 'हिन्दी' : 'English' ?></span>
                </div>
                <div class="fp-card-body">
                    <p class="text-muted small mb-3"><?= h(__('set_language_desc', 'Select your preferred language. Navigation, headings, forms, buttons, and status indicators will adapt accordingly.')) ?></p>
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="p-3 border rounded w-100 d-flex align-items-center justify-content-between cursor-pointer <?= $currLang === 'en' ? 'border-primary bg-primary-subtle' : 'bg-white' ?>" style="cursor:pointer">
                                <div class="d-flex align-items-center gap-3">
                                    <input class="form-check-input mt-0" type="radio" name="language" id="lang_en" value="en" <?= $currLang === 'en' ? 'checked' : '' ?>>
                                    <div>
                                        <div class="fw-semibold">English (Default)</div>
                                        <small class="text-muted">Standard maritime &amp; procurement terminology</small>
                                    </div>
                                </div>
                                <span class="badge bg-secondary-subtle text-secondary">EN</span>
                            </label>
                        </div>
                        <div class="col-md-6">
                            <label class="p-3 border rounded w-100 d-flex align-items-center justify-content-between cursor-pointer <?= $currLang === 'hi' ? 'border-primary bg-primary-subtle' : 'bg-white' ?>" style="cursor:pointer">
                                <div class="d-flex align-items-center gap-3">
                                    <input class="form-check-input mt-0" type="radio" name="language" id="lang_hi" value="hi" <?= $currLang === 'hi' ? 'checked' : '' ?>>
                                    <div>
                                        <div class="fw-semibold">हिन्दी (Hindi)</div>
                                        <small class="text-muted">नेविगेशन, फ़ॉर्म और चार्टर अनुरोध हिन्दी में</small>
                                    </div>
                                </div>
                                <span class="badge bg-secondary-subtle text-secondary">HI</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Procurement Defaults Card ───────────────────────────────────── -->
            <div class="fp-card mb-3">
                <div class="fp-card-header">
                    <span><i class="bi bi-sliders"></i>Procurement &amp; Analysis Defaults</span>
                </div>
                <div class="fp-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="default_cargo"><?= h(__('set_default_cargo', 'Default Cargo Type')) ?></label>
                            <select class="form-select" id="default_cargo" name="default_cargo">
                                <?php foreach (CARGO_TYPES as $c): ?>
                                    <option value="<?= h($c) ?>" <?= $currCargo === $c ? 'selected' : '' ?>><?= h($c) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted"><?= h(__('set_default_cargo_desc', 'Pre-selected cargo in New Analysis and Charter Request forms.')) ?></small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="default_contract"><?= h(__('set_default_contract', 'Default Contract Structure')) ?></label>
                            <select class="form-select" id="default_contract" name="default_contract">
                                <?php foreach (CONTRACT_TYPES as $ct): ?>
                                    <option value="<?= h($ct) ?>" <?= $currContract === $ct ? 'selected' : '' ?>><?= h($ct) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted"><?= h(__('set_default_contract_desc', 'Pre-selected contract type (Spot / Short Term / Medium Term).')) ?></small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-fp">
                    <i class="bi bi-check2-circle me-1"></i><?= h(__('btn_save_settings', 'Save Settings')) ?>
                </button>
                <a href="index.php" class="btn btn-outline-secondary">
                    <?= h(__('nav_dashboard', 'Dashboard')) ?>
                </a>
            </div>
        </form>
    </div>

    <div class="col-lg-4">
        <!-- ── Current User Profile (Read-Only) ────────────────────────────── -->
        <div class="fp-card mb-3">
            <div class="fp-card-header">
                <span><i class="bi bi-person-badge"></i><?= h(__('hdr_user_profile', 'Active User Profile')) ?></span>
                <span class="badge bg-light text-dark border text-capitalize"><?= h($user['role'] ?? 'User') ?></span>
            </div>
            <div class="fp-card-body">
                <table class="table table-sm mb-0">
                    <tr>
                        <th class="text-muted fw-normal">Name</th>
                        <td class="fw-semibold"><?= h($user['name'] ?? '') ?></td>
                    </tr>
                    <tr>
                        <th class="text-muted fw-normal">Email</th>
                        <td><?= h($user['email'] ?? '') ?></td>
                    </tr>
                    <tr>
                        <th class="text-muted fw-normal">Role</th>
                        <td class="text-capitalize"><?= h($user['role'] ?? '') ?></td>
                    </tr>
                    <tr>
                        <th class="text-muted fw-normal">Session</th>
                        <td><span class="badge bg-success-subtle text-success">Authenticated</span></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="fp-note">
            <i class="bi bi-shield-check me-1"></i>
            <strong>Data Governance.</strong> Settings are maintained for your active session and remembered across browser visits. Access to submitted charter requests remains strictly isolated to your authenticated account.
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
